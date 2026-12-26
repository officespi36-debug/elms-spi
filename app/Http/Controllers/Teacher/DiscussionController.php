<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use App\Models\Course;
use App\Models\DiscussionThread;
use App\Models\Enrollment;
use App\Models\StudentQuestion;
use App\Services\DashboardAnalyticsService;
use App\Services\DiscussionDesk;
use App\Services\TeacherInboxService;
use App\Support\LocalTime;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

/** The teacher's side of the student discussions page: only rows of the teacher's own courses. */
class DiscussionController extends Controller
{
    public function __construct(private DiscussionDesk $desk)
    {
    }

    public function index(Request $request)
    {
        $teacher = $request->user();
        $tab = in_array($request->query('tab'), ['topics', 'announcements'], true) ? $request->query('tab') : 'questions';
        $courses = Course::where('teacher_id', $teacher->id)->orderBy('title')->get(['id', 'title', 'title_kh']);
        $ids = $courses->pluck('id')->all();

        return Inertia::render('Teacher/Discussions/Index', [
            'tab' => $tab,
            'open' => $request->integer('open') ?: null,
            'courses' => $courses->map(fn ($c) => ['id' => (int) $c->id, 'title' => $c->title, 'title_kh' => $c->title_kh ?: $c->title])->all(),
            'counts' => fn () => [
                'questions' => TeacherInboxService::openQuestions($ids)->count(),
                'topics' => DiscussionThread::whereIn('course_id', $ids)->count(),
                'announcements' => $this->own($teacher->id)->count(),
            ],
            'rows' => fn () => match ($tab) {
                'topics' => $this->desk->topics($ids, $teacher, false),
                'announcements' => $this->announcements($teacher->id),
                // Unanswered first, urgent and oldest on top; then the latest answers.
                default => $this->desk->questions(
                    StudentQuestion::whereIn('course_id', $ids)
                        ->with(['course:id,title,title_kh', 'lesson:id,title,kh_title', 'student:id,name,name_kh'])
                        ->orderByRaw("CASE WHEN final_answer IS NULL OR final_answer = '' THEN 0 ELSE 1 END")
                        ->orderByRaw("CASE WHEN (final_answer IS NULL OR final_answer = '') AND priority IN ('urgent', 'high') THEN 0 ELSE 1 END")
                        ->orderByRaw("CASE WHEN final_answer IS NULL OR final_answer = '' THEN created_at END")
                        ->latest('updated_at')->limit(200)->get(), $teacher),
            },
        ]);
    }

    private function say(string $km, string $en): string
    {
        return app()->getLocale() === 'en' ? $en : $km;
    }

    // ---------------------------------------------------------------- questions

    public function answerQuestion(Request $request, int $id)
    {
        $teacher = $request->user();
        $question = StudentQuestion::findOrFail($id);
        abort_unless($question->course_id && Course::whereKey($question->course_id)->where('teacher_id', $teacher->id)->exists(), 403);
        $data = $request->validate(
            ['answer' => ['required', 'string', 'max:5000'], 'share' => ['nullable', 'boolean']],
            ['answer.required' => $this->say('សូមសរសេរចម្លើយ។', 'Write an answer.')]
        );

        $first = trim((string) $question->final_answer) === '';
        $question->update([
            'final_answer' => trim($data['answer']),
            'answered_by' => $teacher->name,
            'status' => 'answered',
            'is_faq' => !empty($data['share']),
        ]);
        TeacherInboxService::forget((int) $teacher->id);

        if ($first && $question->student_id && $question->student?->exists) {
            $title = trim(strtok((string) $question->question_text, "\r\n"));
            $this->desk->tell($question->student, 'គ្រូបានផ្ញើចម្លើយ', 'Reply from your teacher', $title.' — '.$data['answer'], "/student/discussions/my-questions?open={$question->id}");
        }

        return back()->with('success', $first
            ? $this->say('បានផ្ញើចម្លើយទៅនិស្សិត។', 'Your answer was sent to the student.')
            : $this->say('បានកែចម្លើយ។', 'Answer updated.'));
    }

    // ---------------------------------------------------------------- topics

    private function ownTopic(Request $request, DiscussionThread $thread): DiscussionThread
    {
        abort_unless($thread->course_id && Course::whereKey($thread->course_id)->where('teacher_id', $request->user()->id)->exists(), 403);

        return $thread;
    }

    public function storeTopic(Request $request)
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'content' => ['required', 'string', 'max:5000'],
            'course_id' => ['required', 'integer', Rule::exists('courses', 'id')->where('teacher_id', $request->user()->id)],
        ]);
        $thread = $this->desk->openTopic($request->user(), Course::findOrFail($data['course_id']), trim($data['title']), trim($data['content']));

        return redirect("/teacher/discussions?tab=topics&open={$thread->id}")->with('success', $this->say('បានបង្ហោះប្រធានបទ។', 'Topic posted.'));
    }

    public function replyTopic(Request $request, DiscussionThread $thread)
    {
        $data = $request->validate(['content' => ['required', 'string', 'max:3000']]);
        $this->desk->reply($this->ownTopic($request, $thread), $request->user(), trim($data['content']));

        return back();
    }

    /** Pin, close or mark as solved. */
    public function updateTopic(Request $request, DiscussionThread $thread)
    {
        $data = $request->validate(['pinned' => ['sometimes', 'boolean'], 'locked' => ['sometimes', 'boolean'], 'solved' => ['sometimes', 'boolean']]);
        $changes = [];
        foreach (['pinned' => 'is_pinned', 'locked' => 'is_locked', 'solved' => 'is_solved'] as $name => $column) {
            if (array_key_exists($name, $data)) {
                $changes[$column] = (bool) $data[$name];
            }
        }
        if (isset($data['solved'])) {
            $changes['status'] = $data['solved'] ? 'solved' : 'open';
        }
        $this->ownTopic($request, $thread)->update($changes);

        return back();
    }

    public function destroyTopic(Request $request, DiscussionThread $thread)
    {
        $this->desk->deleteTopic($this->ownTopic($request, $thread));

        return redirect('/teacher/discussions?tab=topics')->with('success', $this->say('បានលុបប្រធានបទ។', 'Topic deleted.'));
    }

    // ---------------------------------------------------------------- announcements

    private function own(int $teacherId)
    {
        return Announcement::where('audience_filters->teacher_id', $teacherId);
    }

    private function announcements(int $teacherId): array
    {
        $rows = $this->own($teacherId)->orderByDesc('is_pinned')->latest('id')->limit(100)->get();
        $reads = DB::table('notification_reads')->whereIn('notification_key', $rows->map(fn ($a) => "announcement:{$a->id}"))
            ->selectRaw('notification_key, count(distinct user_id) as n')->groupBy('notification_key')->pluck('n', 'notification_key');

        return $rows->map(fn (Announcement $a) => [
            'id' => (int) $a->id,
            'title' => $a->title_kh,
            'title_en' => $a->title_en,
            'body' => $a->body_kh,
            'body_en' => $a->body_en,
            'course_id' => (int) ($a->audience_filters['course_id'] ?? 0),
            'urgent' => $a->priority === 'high',
            'pinned' => (bool) $a->is_pinned,
            'later' => $a->scheduled_at && $a->scheduled_at->isFuture(),
            'at' => $a->shownAt()?->toIso8601String(),
            'reads' => (int) ($reads["announcement:{$a->id}"] ?? 0),
            'students' => (int) $a->sent_count,
        ])->all();
    }

    private function announcementData(Request $request): array
    {
        $teacher = $request->user();
        $data = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'body' => ['required', 'string', 'max:5000'],
            'title_en' => ['nullable', 'string', 'max:200'],
            'body_en' => ['nullable', 'string', 'max:5000'],
            'course_id' => ['required', 'integer', Rule::exists('courses', 'id')->where('teacher_id', $teacher->id)],
            'urgent' => ['nullable', 'boolean'],
            'pinned' => ['nullable', 'boolean'],
            'date' => ['nullable', 'date_format:Y-m-d', 'required_with:time'],
            'time' => ['nullable', 'date_format:H:i', 'required_with:date'],
        ], [
            'title.required' => $this->say('សូមសរសេរចំណងជើង។', 'Write a title.'),
            'body.required' => $this->say('សូមសរសេរខ្លឹមសារ។', 'Write the text.'),
            'course_id.*' => $this->say('សូមជ្រើសវគ្គ។', 'Choose a course.'),
        ]);
        $course = Course::findOrFail($data['course_id']);

        return [
            'title_kh' => trim($data['title']),
            'title_en' => trim((string) ($data['title_en'] ?? '')) ?: null,
            'body_kh' => trim($data['body']),
            'body_en' => trim((string) ($data['body_en'] ?? '')) ?: null,
            'audience_type' => 'course_students',
            'audience_filters' => [
                'course_id' => (int) $course->id, 'course_name' => $course->title,
                'teacher_id' => (int) $teacher->id, 'teacher_name' => $teacher->name, 'category' => 'Course Updates',
            ],
            'priority' => !empty($data['urgent']) ? 'high' : 'normal',
            'is_pinned' => !empty($data['pinned']),
            'scheduled_at' => !empty($data['date']) ? LocalTime::toUtc($data['date'], $data['time']) : null,
            'sent_count' => Enrollment::where('course_id', $course->id)->whereIn('status', ['active', 'completed'])->distinct()->count('student_id'),
        ];
    }

    /** Students see a new or changed notice at once, not after their bell's cache runs out. */
    private function refreshBells(int ...$courseIds): void
    {
        Enrollment::whereIn('course_id', $courseIds)->whereIn('status', ['active', 'completed'])->distinct()->pluck('student_id')
            ->each(function ($id) {
                Cache::forget("student_notif_payload_{$id}");
                Cache::forget("student.{$id}.notifications");
                Cache::put(DashboardAnalyticsService::dashboardGenerationKey((int) $id), bin2hex(random_bytes(6)), 2 * 86400);
            });
    }

    public function storeAnnouncement(Request $request)
    {
        $data = $this->announcementData($request);
        $row = Announcement::create($data + ['status' => $data['scheduled_at'] ? 'scheduled' : 'sent']);
        $this->refreshBells($data['audience_filters']['course_id']);

        return back()->with('success', $row->scheduled_at?->isFuture()
            ? $this->say('បានកំណត់ពេលផ្សាយ។', 'Announcement scheduled.')
            : $this->say("បានផ្សាយទៅនិស្សិត {$row->sent_count} នាក់។", "Published to {$row->sent_count} students."));
    }

    public function updateAnnouncement(Request $request, int $id)
    {
        $row = $this->own($request->user()->id)->findOrFail($id);
        $before = (int) ($row->audience_filters['course_id'] ?? 0);
        $data = $this->announcementData($request);
        $row->update($data + ['status' => $data['scheduled_at'] ? 'scheduled' : 'sent']);
        $this->refreshBells($before, $data['audience_filters']['course_id']);

        return back()->with('success', $this->say('បានរក្សាទុក។', 'Saved.'));
    }

    public function destroyAnnouncement(Request $request, int $id)
    {
        $row = $this->own($request->user()->id)->findOrFail($id);
        $row->delete();
        $this->refreshBells((int) ($row->audience_filters['course_id'] ?? 0));

        return back()->with('success', $this->say('បានលុប។', 'Deleted.'));
    }
}
