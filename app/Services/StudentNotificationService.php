<?php

namespace App\Services;

use App\Http\Middleware\HandleInertiaRequests;
use App\Models\Announcement;
use App\Models\AssignmentSubmission;
use App\Models\AttendanceRequest;
use App\Models\Course;
use App\Models\CourseMaterial;
use App\Models\LabSubmission;
use App\Models\PortfolioProject;
use App\Support\LabTools;
use App\Models\Deadline;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\LessonProgress;
use App\Models\Notification;
use App\Models\NotificationRead;
use App\Models\Payment;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\User;
use App\Support\LocalTime;
use App\Support\TeacherNames;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class StudentNotificationService
{
    /** How long before the due time a student is reminded. */
    private const REMIND_HOURS = 48;

    /** How many the bell lists, and the Notifications page. */
    private const BELL = 15;

    private const ALL = 150;

    /**
     * What the bell shows on every page: the newest, without the long texts.
     *
     * @return array{items: array, unread_count: int}
     */
    public static function getForUser(User $user): array
    {
        $all = self::all($user);
        $long = ['body_km' => 1, 'body_en' => 1, 'files' => 1];

        return [
            'items' => array_map(fn ($item) => array_diff_key($item, $long), array_slice($all['items'], 0, self::BELL)),
            'unread_count' => $all['unread_count'],
        ];
    }

    /**
     * Everything, with read states persisted in `notification_reads`. Rows with `body_*` have no page of
     * their own; the Notifications page opens them.
     *
     * @return array{items: array, unread_count: int}
     */
    public static function all(User $user): array
    {
        $cacheKey = "student_notif_payload_{$user->id}";

        // Both show the last known copy at once and are read again after the page was sent.
        $keep = HandleInertiaRequests::KEEP_SECONDS;
        $payload = Cache::flexible($cacheKey, [30, $keep], fn () => self::buildNotificationsPayload($user));
        $readKeyMap = Cache::flexible("student.{$user->id}.notifications", [15, $keep], fn () => self::getReadKeyMap($user));
        // Kinds the student switched off in Settings are left out, and not counted as unread.
        $off = AccountService::silenced($user);
        $items = array_values(array_filter($payload['items'] ?? [], fn ($item) => !in_array($item['type'] ?? '', $off, true)));

        $unreadCount = 0;
        foreach ($items as &$item) {
            $notifKey = $item['key'] ?? self::normalizeKey($item['id'] ?? '');
            $isRead = $notifKey !== null && isset($readKeyMap[$notifKey]);
            $item['read'] = $isRead;
            if (!$isRead) {
                $unreadCount++;
            }
        }
        unset($item);

        return [
            'items'        => $items,
            'unread_count' => $unreadCount,
        ];
    }

    /**
     * Return associative map [notification_key => true] from MySQL `notification_reads`.
     *
     * @param User $user
     * @return array<string, bool>
     */
    public static function getReadKeyMap(User $user): array
    {
        try {
            $keys = NotificationRead::where('user_id', $user->id)
                ->pluck('notification_key')
                ->all();

            return array_fill_keys($keys, true);
        } catch (\Throwable $e) {
            return [];
        }
    }

    /**
     * Normalize either a string key (e.g. "announcement:12") or a numeric composite ID
     * into a collision-free string `notification_key` (max 100 chars).
     */
    public static function normalizeKey(int|string|null $idOrKey): ?string
    {
        if ($idOrKey === null || $idOrKey === '') {
            return null;
        }

        if (is_string($idOrKey) && str_contains($idOrKey, ':')) {
            $trimmed = trim($idOrKey);
            return $trimmed !== '' ? substr($trimmed, 0, 100) : null;
        }

        if (!is_numeric($idOrKey)) {
            $trimmed = trim((string) $idOrKey);
            return $trimmed !== '' ? substr($trimmed, 0, 100) : null;
        }

        $num = (int) $idOrKey;
        if ($num <= 0) {
            return null;
        }

        // 1,000,000-bucket collision-free numeric IDs
        if ($num >= 10000000) {
            return 'quiz_mark:' . ($num - 10000000);
        }
        if ($num >= 9000000) {
            return 'deadline:' . ($num - 9000000);
        }
        if ($num >= 8000000) {
            return 'payment:' . ($num - 8000000);
        }
        if ($num >= 7000000) {
            return 'comment:' . ($num - 7000000);
        }
        if ($num >= 6000000) {
            return 'submission:' . ($num - 6000000);
        }
        if ($num >= 5000000) {
            return 'ai_rec:' . ($num - 5000000);
        }
        if ($num >= 4000000) {
            return 'quiz:' . ($num - 4000000);
        }
        if ($num >= 3000000) {
            return 'lesson:' . ($num - 3000000);
        }
        if ($num >= 2000000) {
            return 'notification:' . ($num - 2000000);
        }
        if ($num >= 1000000) {
            return 'announcement:' . ($num - 1000000);
        }

        // Legacy 1,000-bucket support
        if ($num >= 5000) {
            return 'ai_rec:' . ($num - 5000);
        }
        if ($num >= 4000) {
            return 'quiz:' . ($num - 4000);
        }
        if ($num >= 3000) {
            return 'lesson:' . ($num - 3000);
        }
        if ($num >= 2000) {
            return 'notification:' . ($num - 2000);
        }
        if ($num >= 1000) {
            return 'announcement:' . ($num - 1000);
        }

        return 'item:' . $num;
    }

    /**
     * Build notifications payload from real MySQL tables.
     */
    protected static function buildNotificationsPayload(User $user): array
    {
        $items = [];
        $userCreatedAt = $user->created_at ? Carbon::parse($user->created_at) : null;

        // 1. Announcements Table (strictly published/sent & scheduled_at <= now())
        try {
            // Announcements from before the account existed are not news to its owner.
            $announcements = Announcement::visibleTo($user)
                ->filter(fn ($a) => !$userCreatedAt || !$a->shownAt() || $a->shownAt()->greaterThanOrEqualTo($userCreatedAt))
                ->take(50);

            foreach ($announcements as $a) {
                $rawTs = $a->shownAt() ?? $a->updated_at;
                $parsedTs = $rawTs ? Carbon::parse($rawTs) : null;

                $items[] = [
                    'id'          => 1000000 + (int) $a->id,
                    'key'         => 'announcement:' . (int) $a->id,
                    'label_km'    => 'សេចក្តីប្រកាស',
                    'label_en'    => 'Notice',
                    'title_km'    => $a->title_kh ?: ($a->title_en ?: 'សេចក្តីប្រកាសព័ត៌មាន'),
                    'title_en'    => $a->title_en ?: ($a->title_kh ?: 'Official Announcement'),
                    'desc_km'     => Str::limit(strip_tags((string) ($a->body_kh ?: $a->body_en ?: '')), 90),
                    'desc_en'     => Str::limit(strip_tags((string) ($a->body_en ?: $a->body_kh ?: '')), 90),
                    'time_km'     => $parsedTs ? self::formatKhmerRelativeTime($parsedTs) : '—',
                    'time_en'     => $parsedTs ? self::formatEnglishRelativeTime($parsedTs) : '—',
                    'type'        => 'announcement',
                    'defaultRead' => false,
                    'read'        => false,
                    'link'        => '/student/notifications?open=announcement:' . (int) $a->id,
                    'created_at'  => $parsedTs ? $parsedTs->toIso8601String() : '',
                    'body_km'     => (string) ($a->body_kh ?: $a->body_en),
                    'body_en'     => (string) ($a->body_en ?: $a->body_kh),
                    'from'        => implode(' · ', array_filter([$a->audience_filters['teacher_name'] ?? null, $a->audience_filters['course_name'] ?? null])) ?: null,
                    'files'       => array_values($a->attachments ?: []),
                    'pinned'      => (bool) $a->is_pinned,
                ];
            }
        } catch (\Throwable $e) {
            Log::warning('Student bell: ' . $e->getMessage(), ['user_id' => $user->id]);
        }

        // 2. Notifications Table (System, AI alerts, Discussion/Feedback alerts)
        try {
            $dbNotifs = Notification::where(function ($q) use ($user, $userCreatedAt) {
                $q->where('target', "user:{$user->id}")
                  ->orWhere(function ($sub) use ($userCreatedAt) {
                      $sub->whereIn('target', ['all', 'students']);
                      if ($userCreatedAt) {
                          $sub->where(function ($t) use ($userCreatedAt) {
                              $t->whereNull('created_at')
                                ->orWhere('created_at', '>=', $userCreatedAt);
                          });
                      }
                  });
            })
                ->latest()
                ->take(100)
                ->get();

            foreach ($dbNotifs as $n) {
                $rawTs = $n->created_at ?? $n->updated_at;
                $parsedTs = $rawTs ? Carbon::parse($rawTs) : null;

                $lowerTitle = strtolower((string) $n->title);
                $isAi = preg_match('/\bai\b/u', $lowerTitle) === 1;
                $isDiscussion = Str::contains($lowerTitle, ['សំណួរ', 'ចម្លើយ', 'មតិយោបល់', 'question', 'reply', 'discussion', 'feedback', 'graded']);

                $messageText = (string) $n->message;
                $link = null;
                $titleEn = $n->title;
                if (preg_match('/\s*\[en:([^\]]*)\]\s*$/', $messageText, $matches)) {
                    $titleEn = $matches[1];
                    $messageText = str_replace($matches[0], '', $messageText);
                }

                if (preg_match('/\[url:(.*?)\]/', $messageText, $matches)) {
                    $link = $matches[1];
                    $messageText = trim((string) preg_replace('/\[url:.*?\]/', '', $messageText));
                }
                [$type, $labelKm, $labelEn] = match (true) {
                    $link === '/student/certificates/my-certificates?tab=badges' => ['badge', 'មេដាយ', 'Badge'],
                    str_starts_with((string) $link, '/student/certificates') => ['certificate', 'សមិទ្ធផល', 'Achievement'],
                    str_starts_with((string) $link, '/student/discussions/tickets') => ['info', 'ការិយាល័យជំនួយ', 'Support office'],
                    str_starts_with((string) $link, '/student/profile') => ['info', 'គណនី', 'Account'],
                    $isAi => ['ai', 'ការណែនាំពី AI', 'AI suggestion'],
                    $isDiscussion => ['discussion', 'ការពិភាក្សា', 'Discussion'],
                    str_starts_with((string) $n->target, 'user:') => ['info', 'ព័ត៌មាន', 'Information'],
                    default => ['announcement', 'សេចក្តីប្រកាស', 'Notice'],
                };

                $items[] = [
                    'id'          => 2000000 + (int) $n->id,
                    'key'         => 'notification:' . (int) $n->id,
                    'label_km'    => $labelKm,
                    'label_en'    => $labelEn,
                    'title_km'    => $n->title,
                    'title_en'    => $titleEn,
                    'desc_km'     => Str::limit($messageText, 90),
                    'desc_en'     => Str::limit($messageText, 90),
                    'time_km'     => $parsedTs ? self::formatKhmerRelativeTime($parsedTs) : '—',
                    'time_en'     => $parsedTs ? self::formatEnglishRelativeTime($parsedTs) : '—',
                    'type'        => $type,
                    'defaultRead' => false,
                    'read'        => false,
                    'link'        => $link ?? '/student/notifications?open=notification:' . (int) $n->id,
                    'created_at'  => $parsedTs ? $parsedTs->toIso8601String() : '',
                ] + ($link === null ? ['body_km' => $messageText, 'body_en' => $messageText] : []);
            }
        } catch (\Throwable $e) {
            Log::warning('Student bell: ' . $e->getMessage(), ['user_id' => $user->id]);
        }

        // 3. Enrolled Courses: Recent Lessons & Published Quizzes
        try {
            // A lesson or task is news only when it was added after the student joined the course.
            $joinedAt = Enrollment::where('student_id', $user->id)
                ->whereIn('status', ['active', 'completed'])
                ->get(['course_id', 'enrolled_at', 'created_at'])
                ->mapWithKeys(fn ($e) => [(int) $e->course_id => Carbon::parse($e->enrolled_at ?? $e->created_at ?? $user->created_at)]);
            $enrolledCourseIds = $joinedAt->keys();
            $isNews = fn ($courseId, $row) => $row->created_at && $joinedAt->has((int) $courseId)
                && $row->created_at->greaterThanOrEqualTo($joinedAt[(int) $courseId]);

            if ($enrolledCourseIds->isNotEmpty()) {
                // News of a course says which teacher it came from.
                $courses = Course::whereIn('id', $enrolledCourseIds)->get(['id', 'title', 'title_kh', 'teacher_id'])->keyBy('id');
                TeacherNames::on($courses);
                $from = function ($courseId) use ($courses): array {
                    $course = $courses->get((int) $courseId);
                    $teacher = $course?->teacher;

                    return [
                        implode(' · ', array_filter([$teacher?->name_kh ?: $teacher?->name, $course?->title_kh ?: $course?->title])),
                        implode(' · ', array_filter([$teacher?->name, $course?->title])),
                    ];
                };
                $recentLessons = Lesson::where(function ($q) use ($enrolledCourseIds) {
                    $q->whereIn('course_id', $enrolledCourseIds)
                      ->orWhereHas('module', function ($mq) use ($enrolledCourseIds) {
                          $mq->whereIn('course_id', $enrolledCourseIds);
                      });
                })
                    ->with('module:id,course_id')
                    ->latest()
                    ->take(30)
                    ->get()
                    ->filter(fn ($l) => $isNews($l->course_id ?? $l->module?->course_id, $l));
                // A lesson the student has already opened is not new to them.
                $opened = LessonProgress::where('user_id', $user->id)->whereIn('lesson_id', $recentLessons->pluck('id'))->pluck('lesson_id')->flip();
                $recentLessons = $recentLessons->reject(fn ($l) => $opened->has($l->id))->take(10);

                foreach ($recentLessons as $l) {
                    $rawTs = $l->created_at ?? $l->updated_at;
                    $parsedTs = $rawTs ? Carbon::parse($rawTs) : null;
                    $courseId = $l->course_id ?? $l->module?->course_id;
                    [$fromKm, $fromEn] = $from($courseId);
                    $lessonTitleKm = $l->kh_title ?: $l->title;

                    $items[] = [
                        'id'          => 3000000 + (int) $l->id,
                        'key'         => 'lesson:' . (int) $l->id,
                        'label_km'    => 'មេរៀនថ្មី',
                        'label_en'    => 'New lesson',
                        'title_km'    => $lessonTitleKm,
                        'title_en'    => $l->title,
                        'desc_km'     => $fromKm,
                        'desc_en'     => $fromEn,
                        'time_km'     => $parsedTs ? self::formatKhmerRelativeTime($parsedTs) : '—',
                        'time_en'     => $parsedTs ? self::formatEnglishRelativeTime($parsedTs) : '—',
                        'type'        => 'lesson',
                        'defaultRead' => false,
                        'read'        => false,
                        'link'        => $courseId ? "/student/courses/{$courseId}/lessons/{$l->id}" : '/student/my-courses/enrolled',
                        'created_at'  => $parsedTs ? $parsedTs->toIso8601String() : '',
                    ];
                }

                // Files a teacher added: one line for a lesson, and none while the lesson itself is still listed as new.
                $files = CourseMaterial::whereIn('course_id', $enrolledCourseIds)->with('lesson:id,title,kh_title')->latest('id')->take(40)->get()
                    ->filter(fn ($file) => $isNews($file->course_id, $file) && ! $recentLessons->contains('id', $file->lesson_id) && app(CourseContentService::class)->isAvailable($file))
                    ->groupBy(fn ($file) => "{$file->course_id}:{$file->lesson_id}")->take(10);
                foreach ($files as $group) {
                    $file = $group->first();
                    [$fromKm, $fromEn] = $from($file->course_id);
                    $name = $file->file_name ?: $file->title;
                    $more = $group->count() - 1;
                    $items[] = [
                        'id'          => 17000000 + (int) $file->id,
                        'key'         => 'material:' . (int) $file->id,
                        'label_km'    => 'ឯកសារថ្មី',
                        'label_en'    => 'New file',
                        'title_km'    => $more ? "{$name} និង {$more} ទៀត" : $name,
                        'title_en'    => $more ? "{$name} and {$more} more" : $name,
                        'desc_km'     => implode(' · ', array_filter([$fromKm, $file->lesson?->kh_title ?: $file->lesson?->title])),
                        'desc_en'     => implode(' · ', array_filter([$fromEn, $file->lesson?->title])),
                        'time_km'     => self::formatKhmerRelativeTime($file->created_at),
                        'time_en'     => self::formatEnglishRelativeTime($file->created_at),
                        'type'        => 'lesson',
                        'defaultRead' => false,
                        'read'        => false,
                        'link'        => $file->lesson_id ? "/student/courses/{$file->course_id}/lessons/{$file->lesson_id}" : '/student/content',
                        'created_at'  => $file->created_at->toIso8601String(),
                    ];
                }

                // Work the student can still do: quizzes that have questions, assignments of their own major.
                $tasks = Quiz::whereIn('course_id', $enrolledCourseIds)
                    ->where('status', 'published')
                    ->with('course:id,title,title_kh,major_id')
                    ->withCount('questions')
                    ->latest()
                    ->get()
                    ->filter(fn ($q) => $q->type === 'assignment'
                        ? \App\Support\Programs::opens((int) $user->major_id, (int) $q->course?->major_id)
                        : $q->questions_count > 0);
                $done = AssignmentSubmission::where('user_id', $user->id)->whereIn('quiz_id', $tasks->pluck('id'))
                    ->whereNotIn('status', ['draft', 'returned'])->pluck('quiz_id')
                    ->concat(QuizAttempt::where('user_id', $user->id)->whereIn('quiz_id', $tasks->pluck('id'))
                        ->whereNotNull('submitted_at')->pluck('quiz_id'))
                    ->flip();
                $tasks = $tasks->reject(fn ($q) => $done->has($q->id))->keyBy('id');
                $taskItem = fn ($q) => [
                    'title_km'    => $q->title,
                    'title_en'    => $q->title,
                    'type'        => $q->type === 'assignment' ? 'assignment' : 'quiz',
                    'defaultRead' => false,
                    'read'        => false,
                    'link'        => $q->type === 'assignment' ? "/student/assignments/{$q->id}" : "/student/quiz/{$q->id}",
                ];

                // Work that is due within two days; it is not listed a second time as new.
                $soon = Deadline::where('linked_type', 'quiz')->whereIn('linked_id', $tasks->keys())
                    ->whereBetween('due_at', [now(), now()->addHours(self::REMIND_HOURS)])
                    ->where(fn ($q) => $q->whereNull('status')->orWhereIn('status', ['active', 'extended']))
                    ->orderBy('due_at')->get()->unique('linked_id');
                foreach ($soon as $d) {
                    $dueAt = LocalTime::fromUtc($d->due_at);
                    $remindedAt = $dueAt->copy()->subHours(self::REMIND_HOURS);
                    $hours = max(1, (int) floor(now()->diffInMinutes($d->due_at) / 60));
                    $items[] = $taskItem($tasks[$d->linked_id]) + [
                        'id'         => 9000000 + (int) $d->id,
                        // A new due time is a new reminder.
                        'key'        => "deadline:{$d->id}:{$dueAt->timestamp}",
                        'label_km'   => 'ជិតផុតកំណត់',
                        'label_en'   => 'Due soon',
                        'desc_km'    => 'ផុតកំណត់ថ្ងៃទី ' . $dueAt->format('d/m') . ' ម៉ោង ' . $dueAt->format('H:i'),
                        'desc_en'    => 'Due ' . $dueAt->format('j M') . ' at ' . $dueAt->format('H:i'),
                        'time_km'    => "នៅសល់ {$hours} ម៉ោង",
                        'time_en'    => "{$hours} h left",
                        'created_at' => $remindedAt->copy()->utc()->toIso8601String(),
                    ];
                }

                foreach ($tasks->except($soon->pluck('linked_id')->all())->filter(fn ($q) => $isNews($q->course_id, $q))->take(20) as $q) {
                    $isTask = $q->type === 'assignment';
                    $opens = LocalTime::fromUtc($q->opens_at);
                    $later = $opens?->isFuture();
                    $items[] = $taskItem($q) + [
                        'id'         => 4000000 + (int) $q->id,
                        'key'        => 'quiz:' . (int) $q->id,
                        'label_km'   => $isTask ? 'កិច្ចការថ្មី' : ($later ? 'Quiz ខាងមុខ' : 'Quiz ថ្មី'),
                        'label_en'   => $isTask ? 'New assignment' : ($later ? 'Coming quiz' : 'New quiz'),
                        'desc_km'    => $later ? 'បើកថ្ងៃទី ' . $opens->format('d/m') . ' ម៉ោង ' . $opens->format('H:i') : $from($q->course_id)[0],
                        'desc_en'    => $later ? 'Opens ' . $opens->format('j M') . ' at ' . $opens->format('H:i') : $from($q->course_id)[1],
                        'time_km'    => self::formatKhmerRelativeTime($q->created_at),
                        'time_en'    => self::formatEnglishRelativeTime($q->created_at),
                        'created_at' => $q->created_at->toIso8601String(),
                    ];
                }
            }
        } catch (\Throwable $e) {
            Log::warning('Student bell: ' . $e->getMessage(), ['user_id' => $user->id]);
        }

        // 3b. Quizzes whose written answers the teacher has marked
        try {
            QuizSittingService::ready();
            foreach (QuizAttempt::where('user_id', $user->id)->whereNotNull('graded_at')->whereNotNull('score')
                ->with(['quiz:id,title,course_id', 'quiz.course:id,title,title_kh'])->latest('graded_at')->take(20)->get() as $a) {
                $score = (int) round((float) $a->score);
                $items[] = [
                    'id'          => 10000000 + (int) $a->id,
                    'key'         => 'quiz_mark:' . (int) $a->id,
                    'label_km'    => "ពិន្ទុ {$score}%",
                    'label_en'    => "Marked {$score}%",
                    'title_km'    => $a->quiz?->title,
                    'title_en'    => $a->quiz?->title,
                    'desc_km'     => Str::limit((string) ($a->feedback ?: ($a->quiz?->course?->title_kh ?: $a->quiz?->course?->title)), 90),
                    'desc_en'     => Str::limit((string) ($a->feedback ?: $a->quiz?->course?->title), 90),
                    'time_km'     => self::formatKhmerRelativeTime($a->graded_at),
                    'time_en'     => self::formatEnglishRelativeTime($a->graded_at),
                    'type'        => 'feedback',
                    'defaultRead' => false,
                    'read'        => false,
                    'link'        => "/student/quizzes/scores?open=quiz-{$a->id}",
                    'created_at'  => $a->graded_at->toIso8601String(),
                ];
            }
        } catch (\Throwable $e) {
            Log::warning('Student bell: ' . $e->getMessage(), ['user_id' => $user->id]);
        }

        // 4. AI Recommendations Table (non-dismissed)
        try {
            $aiRecs = DB::table('ai_recommendations')
                ->where('user_id', $user->id)
                ->where('is_dismissed', 0)
                ->latest()
                ->take(10)
                ->get();

            foreach ($aiRecs as $r) {
                $rawTs = $r->created_at ?? $r->updated_at;
                $parsedTs = $rawTs ? Carbon::parse($rawTs) : null;

                $items[] = [
                    'id'          => 5000000 + (int) $r->id,
                    'key'         => 'ai_rec:' . (int) $r->id,
                    'label_km'    => 'ការណែនាំពី AI',
                    'label_en'    => 'AI suggestion',
                    'title_km'    => 'មេរៀនដែលគួរពង្រឹង',
                    'title_en'    => 'A lesson to strengthen',
                    'desc_km'     => Str::limit((string) $r->reason, 90),
                    'desc_en'     => Str::limit((string) $r->reason, 90),
                    'time_km'     => $parsedTs ? self::formatKhmerRelativeTime($parsedTs) : '—',
                    'time_en'     => $parsedTs ? self::formatEnglishRelativeTime($parsedTs) : '—',
                    'type'        => 'ai',
                    'defaultRead' => false,
                    'read'        => false,
                    'link'        => '/student/ai-path/recommended',
                    'created_at'  => $parsedTs ? $parsedTs->toIso8601String() : '',
                ];
            }
        } catch (\Throwable $e) {
            Log::warning('Student bell: ' . $e->getMessage(), ['user_id' => $user->id]);
        }

        // 5. Graded Assignment Submissions (Teacher Feedback)
        try {
            $gradedSubmissions = AssignmentSubmission::where('user_id', $user->id)
                ->whereIn('status', ['graded', 'returned'])
                ->with(['quiz:id,title', 'course:id,title,title_kh'])
                ->latest('graded_at')
                ->latest('updated_at')
                ->take(20)
                ->get();

            foreach ($gradedSubmissions as $sub) {
                $rawTs = $sub->graded_at ?? $sub->updated_at ?? $sub->created_at;
                $parsedTs = $rawTs ? Carbon::parse($rawTs) : null;
                $titleLabel = $sub->title ?: ($sub->quiz?->title ?: 'Assignment');

                $items[] = [
                    'id'          => 6000000 + (int) $sub->id,
                    'key'         => 'submission:' . (int) $sub->id,
                    'label_km'    => $sub->status === 'returned' ? 'ត្រូវកែ' : ($sub->score !== null ? 'ពិន្ទុ ' . (int) round((float) $sub->score) . '%' : 'មតិពីគ្រូ'),
                    'label_en'    => $sub->status === 'returned' ? 'Needs changes' : ($sub->score !== null ? 'Marked ' . (int) round((float) $sub->score) . '%' : 'Teacher feedback'),
                    'title_km'    => $titleLabel,
                    'title_en'    => $titleLabel,
                    'desc_km'     => Str::limit((string) ($sub->feedback ?: ($sub->course?->title_kh ?: $sub->course?->title)), 90),
                    'desc_en'     => Str::limit((string) ($sub->feedback ?: $sub->course?->title), 90),
                    'time_km'     => $parsedTs ? self::formatKhmerRelativeTime($parsedTs) : '—',
                    'time_en'     => $parsedTs ? self::formatEnglishRelativeTime($parsedTs) : '—',
                    'type'        => 'feedback',
                    'defaultRead' => false,
                    'read'        => false,
                    'link'        => $sub->quiz_id ? "/student/assignments/{$sub->quiz_id}" : '/student/quizzes/scores',
                    'created_at'  => $parsedTs ? $parsedTs->toIso8601String() : '',
                ];
            }
        } catch (\Throwable $e) {
            Log::warning('Student bell: ' . $e->getMessage(), ['user_id' => $user->id]);
        }

        // 6. Payment Status Updates
        try {
            $payments = Payment::where('student_id', $user->id)
                ->with('course:id,title,title_kh')
                ->latest()
                ->take(10)
                ->get();

            foreach ($payments as $p) {
                $rawTs = $p->verified_at ?? $p->updated_at ?? $p->created_at;
                $parsedTs = $rawTs ? Carbon::parse($rawTs) : null;
                $courseNameEn = $p->course?->title ?? 'Course';
                $courseNameKm = $p->course?->title_kh ?: $courseNameEn;
                $isConfirmed = in_array(strtolower((string) $p->status), ['verified', 'completed', 'paid', 'approved'], true);

                $items[] = [
                    'id'          => 8000000 + (int) $p->id,
                    'key'         => 'payment:' . (int) $p->id,
                    'label_km'    => 'ការបង់ប្រាក់',
                    'label_en'    => 'Payment',
                    'title_km'    => $isConfirmed ? 'ការបង់ប្រាក់ត្រូវបានបញ្ជាក់' : 'ការបង់ប្រាក់កំពុងរង់ចាំផ្ទៀងផ្ទាត់',
                    'title_en'    => $isConfirmed ? 'Payment Confirmed' : 'Payment Pending Verification',
                    'desc_km'     => $courseNameKm . ' • $' . number_format((float) $p->amount, 2),
                    'desc_en'     => $courseNameEn . ' • $' . number_format((float) $p->amount, 2),
                    'time_km'     => $parsedTs ? self::formatKhmerRelativeTime($parsedTs) : '—',
                    'time_en'     => $parsedTs ? self::formatEnglishRelativeTime($parsedTs) : '—',
                    'type'        => 'payment',
                    'defaultRead' => false,
                    'read'        => false,
                    'link'        => '/student/payments',
                    'created_at'  => $parsedTs ? $parsedTs->toIso8601String() : '',
                ];
            }
        } catch (\Throwable $e) {
            Log::warning('Student bell: ' . $e->getMessage(), ['user_id' => $user->id]);
        }

        // New classes on the timetable of the student's courses: one line, however many classes.
        try {
            $classes = TimetableService::published()->where('published_at', '>=', now()->subDays(14))
                ->whereIn('course_id', Enrollment::where('student_id', $user->id)->where('status', 'active')->select('course_id'))
                ->latest('published_at')->get(['id', 'title', 'published_at', 'created_by', 'created_at'])
                // Classes from before publishing existed were marked published in one go and are not news.
                ->filter(fn ($class) => $class->created_by || $class->created_at?->diffInMinutes($class->published_at, true) < 5)->values();
            if ($classes->isNotEmpty()) {
                $at = $classes->first()->published_at;
                $items[] = [
                    'id' => 11000000 + (int) $classes->first()->id,
                    'key' => 'timetable:' . $at->timestamp,
                    'label_km' => 'កាលវិភាគ',
                    'label_en' => 'Timetable',
                    'title_km' => 'មានម៉ោងរៀនថ្មីក្នុងកាលវិភាគ',
                    'title_en' => 'New classes on your timetable',
                    'desc_km' => Str::limit($classes->pluck('title')->unique()->implode(', '), 90),
                    'desc_en' => Str::limit($classes->pluck('title')->unique()->implode(', '), 90),
                    'time_km' => self::formatKhmerRelativeTime($at),
                    'time_en' => self::formatEnglishRelativeTime($at),
                    'type' => 'calendar',
                    'defaultRead' => false,
                    'read' => false,
                    'link' => '/student/calendar',
                    'created_at' => $at->toIso8601String(),
                ];
            }
        } catch (\Throwable $e) {
            Log::warning('Student bell: ' . $e->getMessage(), ['user_id' => $user->id]);
        }

        // A teacher reminded those who have not handed in yet. It goes away once the work is in.
        try {
            foreach (TeacherCalendarService::remindersFor($user) as $deadline) {
                $assignment = $deadline->quiz_type === 'assignment';
                $due = LocalTime::fromUtc($deadline->due_at);
                $items[] = [
                    'id' => 12000000 + (int) $deadline->id,
                    'key' => "remind:{$deadline->id}:{$deadline->reminded_at->timestamp}",
                    'label_km' => 'ការរំលឹក',
                    'label_en' => 'Reminder',
                    'title_km' => 'សាស្ត្រាចារ្យរំលឹក៖ អ្នកមិនទាន់ប្រគល់',
                    'title_en' => 'Your teacher reminds you: not handed in yet',
                    'desc_km' => Str::limit($deadline->title, 70).' · ផុតកំណត់ '.$due->format('d/m/Y H:i'),
                    'desc_en' => Str::limit($deadline->title, 70).' · due '.$due->format('d/m/Y H:i'),
                    'time_km' => self::formatKhmerRelativeTime($deadline->reminded_at),
                    'time_en' => self::formatEnglishRelativeTime($deadline->reminded_at),
                    'type' => $assignment ? 'assignment' : 'quiz',
                    'defaultRead' => false,
                    'read' => false,
                    'link' => $assignment ? "/student/assignments/{$deadline->linked_id}" : "/student/quiz/{$deadline->linked_id}",
                    'created_at' => $deadline->reminded_at->toIso8601String(),
                ];
            }
        } catch (\Throwable $e) {
            Log::warning('Student bell: ' . $e->getMessage(), ['user_id' => $user->id]);
        }

        // What teachers answered about lab work and portfolio projects.
        try {
            PracticeWorkService::ready();
            foreach (LabSubmission::where('user_id', $user->id)->where('status', '!=', LabSubmission::SUBMITTED)->where('graded_at', '>=', now()->subDays(30))
                ->latest('graded_at')->take(10)->get(['id', 'lab_project_id', 'title', 'tool', 'language', 'status', 'score', 'feedback', 'graded_at']) as $r) {
                $graded = $r->status === LabSubmission::GRADED;
                $points = rtrim(rtrim(number_format((float) $r->score, 2, '.', ''), '0'), '.');
                $items[] = [
                    'id' => 14000000 + (int) $r->id,
                    'key' => 'lab:' . (int) $r->id . '-' . $r->graded_at->timestamp,
                    'label_km' => 'បន្ទប់អនុវត្ត',
                    'label_en' => 'Practice lab',
                    'title_km' => $graded ? "ការងារអនុវត្តបានពិន្ទុ {$points}/100" : 'គ្រូសុំឲ្យកែការងារអនុវត្ត',
                    'title_en' => $graded ? "Your lab work got {$points}/100" : 'Your teacher asked for changes to your lab work',
                    'desc_km' => Str::limit($r->title, 90),
                    'desc_en' => Str::limit($r->title, 90),
                    'time_km' => self::formatKhmerRelativeTime($r->graded_at),
                    'time_en' => self::formatEnglishRelativeTime($r->graded_at),
                    'type' => 'assignment',
                    'defaultRead' => false,
                    'read' => false,
                    'link' => $r->lab_project_id ? LabTools::workHref($r->tool, $r->language, $r->lab_project_id) : '/student/practice-lab?tab=sent',
                    'created_at' => $r->graded_at->toIso8601String(),
                ];
            }
            foreach (PortfolioProject::where('user_id', $user->id)->whereIn('status', [PortfolioProject::CHANGES, PortfolioProject::APPROVED])
                ->where('reviewed_at', '>=', now()->subDays(30))->latest('reviewed_at')->take(10)->get(['id', 'title', 'status', 'reviewed_at']) as $r) {
                $yes = $r->status === PortfolioProject::APPROVED;
                $items[] = [
                    'id' => 15000000 + (int) $r->id,
                    'key' => 'portfolio:' . (int) $r->id . '-' . $r->reviewed_at->timestamp,
                    'label_km' => 'សំណុំស្នាដៃ',
                    'label_en' => 'Portfolio',
                    'title_km' => $yes ? 'គម្រោងរបស់អ្នកត្រូវបានអនុម័ត' : 'គ្រូសុំឲ្យកែគម្រោងរបស់អ្នក',
                    'title_en' => $yes ? 'Your project was approved' : 'Your teacher asked for changes to your project',
                    'desc_km' => Str::limit($r->title, 90),
                    'desc_en' => Str::limit($r->title, 90),
                    'time_km' => self::formatKhmerRelativeTime($r->reviewed_at),
                    'time_en' => self::formatEnglishRelativeTime($r->reviewed_at),
                    'type' => 'assignment',
                    'defaultRead' => false,
                    'read' => false,
                    'link' => "/student/portfolio/{$r->id}",
                    'created_at' => $r->reviewed_at->toIso8601String(),
                ];
            }
        } catch (\Throwable $e) {
            Log::warning('Student bell: ' . $e->getMessage(), ['user_id' => $user->id]);
        }

        // What was decided about the student's requests to correct the attendance.
        try {
            AttendanceService::ready();
            foreach (AttendanceRequest::where('student_id', $user->id)->where('reviewed_at', '>=', now()->subDays(30))
                ->with('course:id,title,title_kh')->latest('reviewed_at')->take(10)->get() as $r) {
                $yes = $r->status === AttendanceRequest::APPROVED;
                $items[] = [
                    'id' => 13000000 + (int) $r->id,
                    'key' => 'attendance:' . (int) $r->id,
                    'label_km' => 'វត្តមាន',
                    'label_en' => 'Attendance',
                    'title_km' => $yes ? 'វត្តមានរបស់អ្នកត្រូវបានកែ' : 'សំណើកែវត្តមានមិនត្រូវបានអនុម័ត',
                    'title_en' => $yes ? 'Your attendance was corrected' : 'Your attendance was not changed',
                    'desc_km' => Str::limit($r->answer ?: ($r->course?->title_kh ?: (string) $r->course?->title), 90),
                    'desc_en' => Str::limit($r->answer ?: (string) $r->course?->title, 90),
                    'time_km' => self::formatKhmerRelativeTime($r->reviewed_at),
                    'time_en' => self::formatEnglishRelativeTime($r->reviewed_at),
                    'type' => 'attendance',
                    'defaultRead' => false,
                    'read' => false,
                    'link' => "/student/attendance?open={$r->record_id}",
                    'created_at' => $r->reviewed_at->toIso8601String(),
                ];
            }
        } catch (\Throwable $e) {
            Log::warning('Student bell: ' . $e->getMessage(), ['user_id' => $user->id]);
        }

        // Conversations with messages the student has not read yet: one line each, however many messages.
        try {
            foreach (app(MessageService::class)->news($user) as $talk) {
                $at = Carbon::parse($talk['last']['at']);
                $class = $talk['kind'] === 'class';
                $text = ($class ? $talk['last']['by'] . ': ' : '') . $talk['last']['text'];
                $more = $talk['unread'] > 1;
                $items[] = [
                    'id' => 16000000 + $talk['id'],
                    'key' => "chat:{$talk['id']}:{$talk['last']['id']}",
                    'label_km' => $more ? "សារថ្មី {$talk['unread']}" : 'សារថ្មី',
                    'label_en' => $more ? "{$talk['unread']} new messages" : 'New message',
                    'title_km' => $talk['title']['km'],
                    'title_en' => $talk['title']['en'],
                    'desc_km' => $text,
                    'desc_en' => $text,
                    'time_km' => self::formatKhmerRelativeTime($at),
                    'time_en' => self::formatEnglishRelativeTime($at),
                    'type' => 'message',
                    'defaultRead' => false,
                    'read' => false,
                    'link' => "/student/messages?c={$talk['id']}",
                    'created_at' => $at->toIso8601String(),
                ];
            }
        } catch (\Throwable $e) {
            Log::warning('Student bell: ' . $e->getMessage(), ['user_id' => $user->id]);
        }

        // Sort descending by real created_at (items with empty created_at go last)
        usort($items, function ($a, $b) {
            return strcmp((string) ($b['created_at'] ?? ''), (string) ($a['created_at'] ?? ''));
        });

        $items = array_slice($items, 0, self::ALL);

        return [
            'items' => $items,
        ];
    }

    /**
     * Mark a single notification key/ID as read in MySQL `notification_reads`.
     */
    public static function markRead(User $user, int|string $idOrKey): void
    {
        $notifKey = self::normalizeKey($idOrKey);
        if ($notifKey === null) {
            return;
        }

        NotificationRead::updateOrCreate(
            [
                'user_id'          => $user->id,
                'notification_key' => $notifKey,
            ],
            [
                'read_at' => Carbon::now(),
            ]
        );

        Cache::forget("student_notif_payload_{$user->id}");
        Cache::forget("student.{$user->id}.notifications");
        app(DashboardAnalyticsService::class)->invalidateUserCache($user->id); // its unread number
    }

    /**
     * Mark a single notification key/ID as unread by removing its row in `notification_reads`.
     */
    public static function markUnread(User $user, int|string $idOrKey): void
    {
        $notifKey = self::normalizeKey($idOrKey);
        if ($notifKey === null) {
            return;
        }

        NotificationRead::where('user_id', $user->id)
            ->where('notification_key', $notifKey)
            ->delete();

        Cache::forget("student_notif_payload_{$user->id}");
        Cache::forget("student.{$user->id}.notifications");
        app(DashboardAnalyticsService::class)->invalidateUserCache($user->id); // its unread number
    }

    /**
     * Mark multiple (or all current) notifications as read in MySQL `notification_reads`.
     */
    public static function markAllRead(User $user, array $itemsOrKeys = []): void
    {
        $normalizedKeys = [];

        foreach ($itemsOrKeys as $entry) {
            $norm = self::normalizeKey($entry);
            if ($norm !== null) {
                $normalizedKeys[$norm] = true;
            }
        }

        if (empty($normalizedKeys)) {
            foreach (self::all($user)['items'] as $item) {
                $normalizedKeys[$item['key']] = true;
            }
        }

        if (empty($normalizedKeys)) {
            return;
        }

        $now = Carbon::now();
        $rows = [];
        foreach (array_keys($normalizedKeys) as $key) {
            $rows[] = [
                'user_id'          => $user->id,
                'notification_key' => $key,
                'read_at'          => $now,
            ];
        }

        NotificationRead::upsert(
            $rows,
            ['user_id', 'notification_key'],
            ['read_at']
        );

        Cache::forget("student_notif_payload_{$user->id}");
        Cache::forget("student.{$user->id}.notifications");
        app(DashboardAnalyticsService::class)->invalidateUserCache($user->id); // its unread number
    }

    /**
     * Relative time in Khmer.
     */
    public static function formatKhmerRelativeTime(Carbon $carbon): string
    {
        $now = Carbon::now();
        if ($carbon->greaterThan($now)) {
            return $carbon->format('d M Y');
        }
        $diffMinutes = (int) $carbon->diffInMinutes($now);
        if ($diffMinutes < 1) {
            return 'ទើបតែឥឡូវនេះ';
        }
        if ($diffMinutes < 60) {
            return $diffMinutes . ' នាទីមុន';
        }
        $diffHours = (int) $carbon->diffInHours($now);
        if ($diffHours < 24) {
            return $diffHours . ' ម៉ោងមុន';
        }
        $diffDays = (int) $carbon->diffInDays($now);
        if ($diffDays < 7) {
            return $diffDays . ' ថ្ងៃមុន';
        }
        if ($diffDays < 30) {
            return (int) ceil($diffDays / 7) . ' សប្តាហ៍មុន';
        }
        return $carbon->format('d M Y');
    }

    /**
     * Relative time in English.
     */
    public static function formatEnglishRelativeTime(Carbon $carbon): string
    {
        $now = Carbon::now();
        if ($carbon->greaterThan($now)) {
            return $carbon->format('d M Y');
        }
        $diffMinutes = (int) $carbon->diffInMinutes($now);
        if ($diffMinutes < 1) {
            return 'Just now';
        }
        if ($diffMinutes < 60) {
            return $diffMinutes . 'm ago';
        }
        $diffHours = (int) $carbon->diffInHours($now);
        if ($diffHours < 24) {
            return $diffHours . ($diffHours === 1 ? ' hour ago' : ' hours ago');
        }
        $diffDays = (int) $carbon->diffInDays($now);
        if ($diffDays < 7) {
            return $diffDays . ($diffDays === 1 ? ' day ago' : ' days ago');
        }
        if ($diffDays < 30) {
            return (int) ceil($diffDays / 7) . ' weeks ago';
        }
        return $carbon->format('d M Y');
    }
}
