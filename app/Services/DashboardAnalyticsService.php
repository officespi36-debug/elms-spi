<?php

namespace App\Services;

use App\Models\LearningActivity;
use App\Models\LessonProgress;
use App\Models\QuizAttempt;
use App\Models\StudyDaily;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class DashboardAnalyticsService
{
    public const TIMEZONE = 'Asia/Phnom_Penh';
    public const MAX_DAILY_SECONDS = 86400;
    public const MAX_DELTA_SECONDS = 40;
    public const MIN_PREV_TREND_SECONDS = 1800;

    /**
     * Record a clamped study time delta into study_daily for the user's current date in Asia/Phnom_Penh.
     */
    public function recordDailyDelta(int $userId, string $kind, int $deltaSeconds): void
    {
        if ($deltaSeconds <= 0 || !in_array($kind, ['lesson', 'practice', 'quiz'], true)) {
            return;
        }

        $clampedDelta = min(self::MAX_DELTA_SECONDS, max(0, $deltaSeconds));
        if ($clampedDelta <= 0) {
            return;
        }

        try {
            if (!Schema::hasTable('study_daily')) {
                return;
            }

            $today = Carbon::now(self::TIMEZONE)->toDateString();

            DB::transaction(function () use ($userId, $today, $kind, $clampedDelta) {
                $existingTotalForDay = (int) StudyDaily::where('user_id', $userId)
                    ->whereDate('study_date', $today)
                    ->sum('seconds');

                $remainingDailyCap = max(0, self::MAX_DAILY_SECONDS - $existingTotalForDay);
                $allowedDelta = min($clampedDelta, $remainingDailyCap);
                if ($allowedDelta <= 0) {
                    return;
                }

                $row = StudyDaily::firstOrNew([
                    'user_id' => $userId,
                    'study_date' => $today,
                    'kind' => $kind,
                ]);
                $row->seconds = min(self::MAX_DAILY_SECONDS, (int) ($row->seconds ?? 0) + $allowedDelta);
                $row->save();
            });
        } catch (\Throwable $e) {
            // Non-blocking: never break progress save if study_daily is unavailable
        }
    }

    /**
     * Cache key holding the current "generation" of a student's dashboard data. It changes on
     * every invalidation, so a stored dashboard payload with an older generation is stale.
     */
    public static function dashboardGenerationKey(int $userId): string
    {
        return "student_dashboard_gen_{$userId}";
    }

    /**
     * New study time was recorded (every 15 s while a lesson is open): refresh only the
     * study-time numbers and the dashboard that shows them.
     */
    public function invalidateStudyTime(int $userId): void
    {
        foreach ([7, 30, 90] as $days) {
            Cache::forget("student_analytics_{$userId}_{$days}_v3");
        }
        Cache::put(self::studyTimeKey($userId), bin2hex(random_bytes(6)), 2 * 86400);
    }

    /** Changes with new study time only: the stored dashboard may still be shown while it is rebuilt. */
    public static function studyTimeKey(int $userId): string
    {
        return "student_dashboard_time_{$userId}";
    }

    /**
     * Seconds measured by the study timer (learning_activities), as [date][kind].
     * Documents count as lesson time; assignments and other work count as practice.
     */
    private function trackedSeconds(int $userId, string $from, string $to): array
    {
        $out = [];
        try {
            if (!Schema::hasTable('learning_activities')) {
                return [];
            }
            $rows = LearningActivity::where('user_id', $userId)
                ->whereBetween('activity_date', [$from, $to])
                ->groupBy('activity_date', 'activity_type')
                ->selectRaw('activity_date, activity_type, SUM(duration_seconds) as seconds')
                ->get();
            foreach ($rows as $row) {
                $out[Carbon::parse($row->activity_date)->format('Y-m-d')][$row->activity_type] = (int) $row->seconds;
            }
        } catch (\Throwable $e) {
            return [];
        }

        return $out;
    }

    /**
     * Join the older per-kind totals of one day with the study timer. The same minutes can be in
     * both, so the larger value counts (the Learning Time page uses the same rule).
     */
    private function mergeTracked(array $day, array $tracked): array
    {
        return [
            'lesson' => max((int) ($day['lesson'] ?? 0), $tracked['lesson'] ?? 0) + ($tracked['document'] ?? 0),
            'practice' => max((int) ($day['practice'] ?? 0), $tracked['other'] ?? 0) + ($tracked['assignment'] ?? 0),
            'quiz' => max((int) ($day['quiz'] ?? 0), $tracked['quiz'] ?? 0),
        ];
    }

    /**
     * Invalidate cached dashboard/analytics/enrolled payloads for a user.
     */
    public function invalidateUserCache(int $userId): void
    {
        // A new generation forces a rebuild on the next dashboard visit.
        Cache::put(self::dashboardGenerationKey($userId), bin2hex(random_bytes(6)), 2 * 86400);

        foreach ([7, 30, 90] as $days) {
            Cache::forget("student_analytics_{$userId}_{$days}");
            Cache::forget("student_analytics_{$userId}_{$days}_v3");
        }
        Cache::forget("student_dashboard_payload_{$userId}");
        Cache::forget("student_dashboard_payload_{$userId}_v3");
        Cache::forget("student_dashboard_payload_{$userId}_v4");
        Cache::forget("student_dashboard_payload_{$userId}_v5");
        Cache::forget("student_dashboard_payload_{$userId}_v6");
        Cache::forget("student_dashboard_payload_{$userId}_v7");
        Cache::forget("student_dashboard_payload_{$userId}_v8");
        Cache::forget("student_dashboard_payload_{$userId}_v9");
        Cache::forget("student_dashboard_payload_{$userId}_v10");
        Cache::forget("student_dashboard_payload_{$userId}_v11");
        Cache::forget("student_dashboard_payload_{$userId}_v12");
        Cache::forget("student_dashboard_payload_{$userId}_v13");
        Cache::forget("student_stats_{$userId}");
        Cache::forget("student_enrolled_{$userId}");
        Cache::forget("student_enrolled_{$userId}_v2");
        Cache::forget("student_enrolled_{$userId}_v3");
        Cache::forget("student_enrolled_{$userId}_v4");
        Cache::forget("student_enrolled_{$userId}_v5");
        StudentCalendarService::forget($userId);
        Cache::forget("student_learning_content_{$userId}_v1");
        Cache::forget("student.{$userId}.continue_learning_url");
        try {
            app(LearningActivityService::class)->invalidateUserCache($userId);
        } catch (\Throwable $e) {
            foreach (['7d', '30d', '90d', '6m', '1y', 'this_month', 'all'] as $r) {
                foreach (['daily', 'weekly', 'monthly'] as $g) {
                    Cache::forget("student_learning_activity_{$userId}_{$r}_{$g}_v3");
                    Cache::forget("student_learning_activity_{$userId}_{$r}_{$g}_v2");
                    Cache::forget("student_learning_activity_{$userId}_{$r}_{$g}_v1");
                }
            }
        }
        PathProgressService::invalidateForUser($userId);
        WeakTopicService::invalidateForUser($userId);
    }

    /**
     * Get daily series, breakdown, daily average, and trend for 7, 30, or 90 days from study_daily,
     * lesson_progress, and quiz_attempts.
     */
    public function getWindowAnalytics(User $user, int $days = 7): array
    {
        if (!in_array($days, [7, 30, 90], true)) {
            $days = 7;
        }

        return Cache::remember("student_analytics_{$user->id}_{$days}_v3", 300, function () use ($user, $days) {
            $today = Carbon::now(self::TIMEZONE)->startOfDay();
            $start = $today->copy()->subDays($days - 1);
            $prevStart = $start->copy()->subDays($days);
            $prevEnd = $start->copy()->subDay();
            $startDateStr = $start->toDateString();
            $todayDateStr = $today->toDateString();

            $rows = collect();
            $prevRows = collect();

            try {
                if (Schema::hasTable('study_daily')) {
                    $rows = StudyDaily::where('user_id', $user->id)
                        ->whereBetween('study_date', [$startDateStr, $todayDateStr])
                        ->get(['study_date', 'kind', 'seconds']);

                    $prevRows = StudyDaily::where('user_id', $user->id)
                        ->whereBetween('study_date', [$prevStart->toDateString(), $prevEnd->toDateString()])
                        ->get(['study_date', 'kind', 'seconds']);
                }
            } catch (\Throwable $e) {
                $rows = collect();
                $prevRows = collect();
            }

            $tracked = $this->trackedSeconds($user->id, $prevStart->toDateString(), $todayDateStr);
            $prevByDate = [];
            foreach ($prevRows as $row) {
                $key = Carbon::parse($row->study_date)->format('Y-m-d');
                $kind = in_array($row->kind, ['lesson', 'practice', 'quiz'], true) ? $row->kind : 'lesson';
                $prevByDate[$key][$kind] = ($prevByDate[$key][$kind] ?? 0) + max(0, (int) $row->seconds);
            }
            $prevTotalSeconds = 0;
            for ($i = 0; $i < $days; $i++) {
                $key = $prevStart->copy()->addDays($i)->format('Y-m-d');
                $prevTotalSeconds += min(self::MAX_DAILY_SECONDS, array_sum($this->mergeTracked($prevByDate[$key] ?? [], $tracked[$key] ?? [])));
            }

            $sdByDateAndKind = [];
            foreach ($rows as $row) {
                $dateKey = $row->study_date instanceof Carbon
                    ? $row->study_date->format('Y-m-d')
                    : Carbon::parse($row->study_date)->format('Y-m-d');
                $secs = min(self::MAX_DAILY_SECONDS, max(0, (int) $row->seconds));
                $kind = in_array($row->kind, ['lesson', 'practice', 'quiz'], true) ? $row->kind : 'lesson';
                $sdByDateAndKind[$dateKey][$kind] = ($sdByDateAndKind[$dateKey][$kind] ?? 0) + $secs;
            }

            $lpByDate = [];
            try {
                $lessonProgresses = LessonProgress::where('user_id', $user->id)
                    ->where('seconds_watched', '>', 0)
                    ->get();

                foreach ($lessonProgresses as $lp) {
                    $lpSec = (int) ($lp->seconds_watched ?? 0);
                    if ($lpSec <= 0) continue;
                    $refDate = $lp->updated_at ?? $lp->completed_at ?? $lp->created_at ?? $today;
                    $dateKey = Carbon::parse($refDate)->timezone(self::TIMEZONE)->format('Y-m-d');

                    if ($dateKey >= $startDateStr && $dateKey <= $todayDateStr) {
                        $lpByDate[$dateKey] = ($lpByDate[$dateKey] ?? 0) + $lpSec;
                    }
                }
            } catch (\Throwable $e) {
                $lpByDate = [];
            }

            $qaByDateAndKind = [];
            try {
                $quizAttempts = QuizAttempt::where('user_id', $user->id)
                    ->whereNotNull('submitted_at')
                    ->with('quiz:id,type')
                    ->get();

                foreach ($quizAttempts as $qa) {
                    if (!$qa->started_at || !$qa->submitted_at) continue;
                    $qaSec = max(0, (int) $qa->started_at->diffInSeconds($qa->submitted_at));
                    $kind = str_contains(strtolower((string) ($qa->quiz?->type ?? '')), 'practice') ? 'practice' : 'quiz';
                    $refDate = $qa->submitted_at ?? $qa->updated_at ?? $qa->created_at ?? $today;
                    $dateKey = Carbon::parse($refDate)->timezone(self::TIMEZONE)->format('Y-m-d');

                    if ($dateKey >= $startDateStr && $dateKey <= $todayDateStr) {
                        $qaByDateAndKind[$dateKey][$kind] = ($qaByDateAndKind[$dateKey][$kind] ?? 0) + $qaSec;
                    }
                }
            } catch (\Throwable $e) {
                $qaByDateAndKind = [];
            }

            $byDate = [];
            $byKind = ['lesson' => 0, 'practice' => 0, 'quiz' => 0];
            $series = [];
            $totalSeconds = 0;

            for ($i = 0; $i < $days; $i++) {
                $d = $start->copy()->addDays($i);
                $key = $d->format('Y-m-d');

                $dayLesson = $sdByDateAndKind[$key]['lesson'] ?? $lpByDate[$key] ?? 0;
                $dayPractice = $sdByDateAndKind[$key]['practice'] ?? $qaByDateAndKind[$key]['practice'] ?? 0;
                $dayQuiz = $sdByDateAndKind[$key]['quiz'] ?? $qaByDateAndKind[$key]['quiz'] ?? 0;
                ['lesson' => $dayLesson, 'practice' => $dayPractice, 'quiz' => $dayQuiz] = $this->mergeTracked(
                    ['lesson' => $dayLesson, 'practice' => $dayPractice, 'quiz' => $dayQuiz],
                    $tracked[$key] ?? []
                );

                $secs = min(self::MAX_DAILY_SECONDS, $dayLesson + $dayPractice + $dayQuiz);
                $byDate[$key] = $secs;

                $byKind['lesson'] += $dayLesson;
                $byKind['practice'] += $dayPractice;
                $byKind['quiz'] += $dayQuiz;

                $totalSeconds += $secs;
                $series[] = [
                    'date' => $key,
                    'label' => $days === 7 ? $d->format('D') : $d->format('M j'),
                    'seconds' => $secs,
                    'formatted' => $this->formatDuration($secs),
                ];
            }

            $lessonSec = $byKind['lesson'];
            $practiceSec = $byKind['practice'];
            $quizSec = $byKind['quiz'];
            $kindSum = $lessonSec + $practiceSec + $quizSec;

            // Ensure breakdown sum matches totalSeconds exactly
            if ($kindSum !== $totalSeconds) {
                $lessonSec = max(0, $totalSeconds - $practiceSec - $quizSec);
            }

            if ($totalSeconds <= 0) {
                $lessonsPct = 0;
                $practicePct = 0;
                $quizPct = 0;
            } else {
                $lessonsPct = (int) round(($lessonSec / $totalSeconds) * 100);
                $practicePct = (int) round(($practiceSec / $totalSeconds) * 100);
                $quizPct = max(0, 100 - $lessonsPct - $practicePct);
            }

            $dailyAvgSeconds = (int) round($totalSeconds / $days);
            $avgHours = round($dailyAvgSeconds / 3600, 1);
            $dailyAverage = $dailyAvgSeconds === 0
                ? '0h / day'
                : ($avgHours >= 0.1
                    ? "{$avgHours}h / day"
                    : ($dailyAvgSeconds < 60 ? '<1m / day' : (int) round($dailyAvgSeconds / 60) . 'm / day'));

            // Trend: null if previous period < 1800s (30m)
            $trend = null;
            $trendPct = null;
            if ($prevTotalSeconds >= self::MIN_PREV_TREND_SECONDS) {
                $trendPct = (int) round((($totalSeconds - $prevTotalSeconds) / $prevTotalSeconds) * 100);
                $trend = ($trendPct >= 0 ? "+{$trendPct}%" : "{$trendPct}%") . ' vs last period';
            }

            return [
                'days' => $days,
                'totalSeconds' => $totalSeconds,
                'total' => $this->formatDuration($totalSeconds),
                'dailyAverageSeconds' => $dailyAvgSeconds,
                'dailyAverage' => $dailyAverage,
                'trend' => $trend,
                'trendPct' => $trendPct,
                'series' => $series,
                'breakdown' => [
                    'total' => $this->formatDuration($totalSeconds),
                    'lessons' => $this->formatDuration($lessonSec),
                    'practice' => $this->formatDuration($practiceSec),
                    'quiz' => $this->formatDuration($quizSec),
                    'lessonsSeconds' => $lessonSec,
                    'practiceSeconds' => $practiceSec,
                    'quizSeconds' => $quizSec,
                    'dailyAverage' => $dailyAverage,
                    'lessonsPct' => $lessonsPct,
                    'practicePct' => $practicePct,
                    'quizPct' => $quizPct,
                ],
            ];
        });
    }

    /**
     * Get Quiz Performance from real QuizAttempt records.
     * Returns null metrics when student has zero attempts.
     */
    public function getQuizPerformance(User $user): array
    {
        try {
            // One query; the figures below are worked out from these rows.
            $scores = QuizAttempt::where('user_id', $user->id)->whereNotNull('score')->latest('submitted_at')->pluck('score');
            $attemptsCount = $scores->count();

            if ($attemptsCount === 0) {
                return [
                    'hasData' => false,
                    'attemptsCount' => 0,
                    'averageScore' => null,
                    'averageScoreNum' => null,
                    'correctPct' => null,
                    'incorrectPct' => null,
                    'highestScore' => null,
                    'trend' => null,
                ];
            }

            $avgNum = (int) round((float) $scores->avg());
            $maxScore = (int) round((float) $scores->max());
            $recentTwo = $scores->take(2);

            $trend = null;
            if ($recentTwo->count() >= 2) {
                $diff = (int) round($recentTwo[0] - $recentTwo[1]);
                $trend = ($diff >= 0 ? "+{$diff}%" : "{$diff}%") . ' vs last test';
            }

            return [
                'hasData' => true,
                'attemptsCount' => $attemptsCount,
                'averageScore' => "{$avgNum}%",
                'averageScoreNum' => $avgNum,
                'correctPct' => "{$avgNum}%",
                'incorrectPct' => max(0, 100 - $avgNum) . '%',
                'highestScore' => "{$maxScore}%",
                'trend' => $trend,
            ];
        } catch (\Throwable $e) {
            return [
                'hasData' => false,
                'attemptsCount' => 0,
                'averageScore' => null,
                'averageScoreNum' => null,
                'correctPct' => null,
                'incorrectPct' => null,
                'highestScore' => null,
                'trend' => null,
            ];
        }
    }

    public function formatDuration(int $seconds): string
    {
        $seconds = max(0, $seconds);
        $h = (int) floor($seconds / 3600);
        $m = (int) floor(($seconds % 3600) / 60);
        return "{$h}h {$m}m";
    }
}
