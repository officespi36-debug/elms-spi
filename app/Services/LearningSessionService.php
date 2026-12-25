<?php

namespace App\Services;

use App\Models\Enrollment;
use App\Models\LearningActivity;
use App\Models\LearningSession;
use App\Models\Lesson;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

class LearningSessionService
{
    private const ACTIVE_TIMEOUT_SECONDS = 45;
    private const MAX_HEARTBEAT_SECONDS = 30;

    public function start(User $user, array $input): array
    {
        $courseId = isset($input['course_id']) ? (int) $input['course_id'] : null;
        $lessonId = isset($input['lesson_id']) ? (int) $input['lesson_id'] : null;
        [$courseId, $lessonId] = $this->resolveAndAuthorizeContext($user, $courseId, $lessonId);
        $now = Carbon::now('UTC');

        try {
            $session = DB::transaction(function () use ($user, $input, $courseId, $lessonId, $now) {
                $byKey = LearningSession::query()
                    ->where('session_key', $input['session_key'])
                    ->lockForUpdate()
                    ->first();

                if ($byKey) {
                    if ((int) $byKey->user_id !== (int) $user->id || !hash_equals((string) $byKey->tab_key, (string) $input['tab_key'])) {
                        abort(409, 'This learning session belongs to another browser tab.');
                    }
                    if (in_array($byKey->status, ['stopped', 'timed_out'], true)) {
                        abort(409, 'This learning session has ended. Start a new session.');
                    }
                    if ($byKey->status === 'active' && $byKey->last_heartbeat_at->getTimestamp() >= $now->getTimestamp() - self::ACTIVE_TIMEOUT_SECONDS) {
                        return $byKey;
                    }
                    if ($byKey->status === 'active') {
                        $byKey->forceFill([
                            'status' => 'timed_out',
                            'active_user_id' => null,
                            'ended_at' => $byKey->last_heartbeat_at,
                        ])->save();
                    }
                }

                $active = LearningSession::query()
                    ->where('active_user_id', $user->id)
                    ->lockForUpdate()
                    ->first();
                if ($active) {
                    if ($active->last_heartbeat_at->getTimestamp() < $now->getTimestamp() - self::ACTIVE_TIMEOUT_SECONDS) {
                        $active->forceFill([
                            'status' => 'timed_out',
                            'active_user_id' => null,
                            'ended_at' => $active->last_heartbeat_at,
                        ])->save();
                    } else {
                        abort(409, 'Another learning tab is already active.');
                    }
                }

                if ($byKey && $byKey->status === 'paused') {
                    $byKey->forceFill([
                        'status' => 'active',
                        'active_user_id' => $user->id,
                        'last_heartbeat_at' => $now,
                        'ended_at' => null,
                    ])->save();
                    return $byKey->refresh();
                }

                return LearningSession::create([
                    'session_key' => $input['session_key'],
                    'tab_key' => $input['tab_key'],
                    'user_id' => $user->id,
                    'course_id' => $courseId,
                    'lesson_id' => $lessonId,
                    'activity_type' => $input['activity_type'],
                    'status' => 'active',
                    'active_user_id' => $user->id,
                    'started_at' => $now,
                    'last_heartbeat_at' => $now,
                ]);
            });
        } catch (QueryException $exception) {
            // The unique nullable active_user_id index is the final race-safe tab lock.
            abort(409, 'Another learning tab is already active.');
        }

        return ['session_key' => $session->session_key, 'status' => $session->status, 'server_time' => $now->toIso8601String()];
    }

    public function heartbeat(User $user, array $input): array
    {
        $now = Carbon::now('UTC');
        $result = DB::transaction(function () use ($user, $input, $now) {
            $session = $this->ownedSession($user, $input['session_key'], $input['tab_key'], true);
            if ($session->status !== 'active' || (int) $session->active_user_id !== (int) $user->id) {
                abort(409, 'Learning session is paused. Start it again before continuing.');
            }

            $elapsed = max(0, $now->getTimestamp() - $session->last_heartbeat_at->getTimestamp());
            if ($elapsed > self::ACTIVE_TIMEOUT_SECONDS) {
                $session->forceFill([
                    'status' => 'timed_out',
                    'active_user_id' => null,
                    'ended_at' => $session->last_heartbeat_at,
                ])->save();
                return ['expired' => true, 'accepted_seconds' => 0, 'server_time' => $now->toIso8601String()];
            }

            $visible = (bool) $input['visible'];
            $active = (bool) $input['active'];
            $accepted = $visible && $active ? min(self::MAX_HEARTBEAT_SECONDS, $elapsed) : 0;
            if ($accepted > 0) {
                $this->recordVerifiedSeconds($session, $now, $accepted);
            }

            $session->forceFill([
                'status' => $visible && $active ? 'active' : 'paused',
                'active_user_id' => $visible && $active ? $user->id : null,
                'last_heartbeat_at' => $now,
                'ended_at' => null,
            ])->save();

            return ['expired' => false, 'accepted_seconds' => $accepted, 'server_time' => $now->toIso8601String()];
        });

        if (($result['accepted_seconds'] ?? 0) > 0 || !empty($result['expired'])) {
            app(LearningActivityService::class)->invalidateUserCache($user->id);
            app(DashboardAnalyticsService::class)->invalidateStudyTime($user->id);
        }

        return $result;
    }

    public function pause(User $user, array $input): array
    {
        return $this->finish($user, $input, false);
    }

    public function stop(User $user, array $input): array
    {
        return $this->finish($user, $input, true);
    }

    private function finish(User $user, array $input, bool $stop): array
    {
        $now = Carbon::now('UTC');
        $session = DB::transaction(function () use ($user, $input, $stop, $now) {
            $session = $this->ownedSession($user, $input['session_key'], $input['tab_key'], true);
            if (!in_array($session->status, ['stopped', 'timed_out'], true)) {
                $session->forceFill([
                    'status' => $stop ? 'stopped' : 'paused',
                    'active_user_id' => null,
                    'last_heartbeat_at' => $now,
                    'ended_at' => $stop ? $now : null,
                ])->save();
            }
            return $session;
        });

        return ['session_key' => $session->session_key, 'status' => $session->status, 'server_time' => $now->toIso8601String()];
    }

    private function ownedSession(User $user, string $sessionKey, string $tabKey, bool $lock): LearningSession
    {
        $query = LearningSession::query()
            ->where('session_key', $sessionKey)
            ->where('user_id', $user->id)
            ->where('tab_key', $tabKey);
        if ($lock) {
            $query->lockForUpdate();
        }
        $session = $query->first();
        abort_unless($session, 404, 'Learning session not found.');

        return $session;
    }

    private function resolveAndAuthorizeContext(User $user, ?int $courseId, ?int $lessonId): array
    {
        if ($lessonId !== null) {
            $lesson = Lesson::query()->with('module:id,course_id')->findOrFail($lessonId);
            $resolvedCourseId = $lesson->course_id ?: $lesson->module?->course_id;
            abort_unless($resolvedCourseId, 422, 'Lesson has no course.');
            abort_if($courseId !== null && $courseId !== (int) $resolvedCourseId, 422, 'Lesson does not belong to the selected course.');
            $courseId = (int) $resolvedCourseId;
        }

        if ($courseId !== null) {
            $enrolled = Enrollment::query()
                ->where('student_id', $user->id)
                ->where('course_id', $courseId)
                ->whereIn('status', ['active', 'completed'])
                ->exists();
            abort_unless($enrolled, 403, 'Course is not available to this student.');
        }

        return [$courseId, $lessonId];
    }

    private function recordVerifiedSeconds(LearningSession $session, Carbon $now, int $seconds): void
    {
        $cursor = $now->copy()->subSeconds($seconds);
        $remaining = $seconds;
        $tz = LearningActivityService::TIMEZONE;
        while ($remaining > 0) {
            $local = $cursor->copy()->timezone($tz);
            $nextMidnight = $local->copy()->addDay()->startOfDay()->timestamp;
            $piece = min($remaining, max(1, $nextMidnight - $cursor->getTimestamp()));
            $date = $local->toDateString();
            $activity = LearningActivity::query()->firstOrNew([
                'session_id' => $session->id,
                'activity_date' => $date,
            ]);
            $activity->user_id = $session->user_id;
            $activity->course_id = $session->course_id;
            $activity->lesson_id = $session->lesson_id;
            $activity->activity_type = $session->activity_type;
            $activity->duration_seconds = min(86400, (int) ($activity->duration_seconds ?? 0) + $piece);
            $activity->last_recorded_at = $now;
            $activity->save();

            $cursor->addSeconds($piece);
            $remaining -= $piece;
        }
    }
}
