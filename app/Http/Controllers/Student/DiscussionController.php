<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\DiscussionThread;
use App\Models\StudentQuestion;
use App\Models\SupportTicket;
use App\Models\User;
use App\Services\AdminInboxService;
use App\Services\DiscussionDesk;
use App\Services\DiscussionEngagementService;
use App\Services\TeacherInboxService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

/** Messages and discussions: questions to the teacher, course topics, shared answers and support requests. */
class DiscussionController extends Controller
{
    /** Old ?tab= names and addresses => tab. */
    private const TABS = [
        'ask' => 'questions', 'my-questions' => 'questions', 'questions' => 'questions',
        'course-discussions' => 'topics', 'discussions' => 'topics', 'topics' => 'topics',
        'faq' => 'answers', 'answers' => 'answers', 'tickets' => 'support', 'support' => 'support',
    ];

    public function __construct(private DiscussionDesk $desk, private DiscussionEngagementService $engagement)
    {
    }

    public function index(Request $request, string $section = 'questions')
    {
        $user = $request->user();
        $section = (string) $request->query('tab', $section);
        $tab = self::TABS[$section] ?? 'questions';
        $courseIds = $this->desk->courseIdsOf($user);

        return Inertia::render('Student/Discussions/Index', [
            'tab'     => $tab,
            'asking'  => $section === 'ask',
            'open'    => $request->integer('open') ?: null,
            'courses' => fn () => $this->courses($courseIds, $tab === 'questions'),
            'counts'  => fn () => [
                'questions' => StudentQuestion::where('student_id', $user->id)->count(),
                'topics'    => DiscussionThread::where(fn ($q) => $q->whereNull('course_id')->orWhereIn('course_id', $courseIds))->count(),
                'answers'   => $this->shared($courseIds)->count(),
                'support'   => SupportTicket::where('student_id', $user->id)->count(),
            ],
            'rows'    => fn () => match ($tab) {
                'topics'  => $this->desk->topics($courseIds, $user),
                'answers' => $this->answers($courseIds, $user),
                'support' => SupportTicket::where('student_id', $user->id)->with('student:id,name')->latest()->limit(100)->get()
                    ->map(fn ($t) => $this->desk->ticket($t))->all(),
                default   => $this->desk->questions(
                    StudentQuestion::where('student_id', $user->id)
                        ->with(['course:id,title,title_kh', 'lesson:id,title,kh_title', 'student:id,name,name_kh'])
                        ->latest()->limit(100)->get(), $user),
            },
        ]);
    }

    /** Answers a teacher chose to share. Who asked stays private. */
    private function shared(array $courseIds)
    {
        return StudentQuestion::where('is_faq', true)->whereNotNull('final_answer')->where('final_answer', '!=', '')
            ->where(fn ($q) => $q->whereNull('course_id')->orWhereIn('course_id', $courseIds));
    }

    private function answers(array $courseIds, User $user): array
    {
        $rows = $this->shared($courseIds)->with(['course:id,title,title_kh', 'lesson:id,title,kh_title'])
            ->orderByDesc('helpful_votes')->latest('updated_at')->limit(100)->get();

        return array_map(fn ($row) => array_diff_key($row, ['student' => 0, 'student_kh' => 0]), $this->desk->questions($rows, $user));
    }

    /** The student's courses, with their lessons when a question is about to be asked. */
    private function courses(array $ids, bool $withLessons): array
    {
        $lessons = $withLessons && $ids
            ? DB::table('lessons as l')->leftJoin('modules as m', 'm.id', '=', 'l.module_id')
                ->whereIn(DB::raw('COALESCE(l.course_id, m.course_id)'), $ids)
                ->orderBy('m.order')->orderBy('l.order')->orderBy('l.id')
                ->get(['l.id', 'l.title', 'l.kh_title', DB::raw('COALESCE(l.course_id, m.course_id) as course')])->groupBy('course')
            : collect();

        return Course::whereIn('id', $ids)->with('teacher:id,name,name_kh')->orderBy('title')->get(['id', 'title', 'title_kh', 'teacher_id'])
            ->map(fn (Course $c) => [
                'id' => (int) $c->id,
                'title' => $c->title,
                'title_kh' => $c->title_kh ?: $c->title,
                'teacher' => $c->teacher?->name,
                'teacher_kh' => $c->teacher?->name_kh ?: $c->teacher?->name,
                'lessons' => ($lessons[$c->id] ?? collect())->map(fn ($l) => ['id' => (int) $l->id, 'title' => $l->title, 'title_kh' => $l->kh_title ?: $l->title])->values()->all(),
            ])->all();
    }

    private function say(string $km, string $en): string
    {
        return app()->getLocale() === 'en' ? $en : $km;
    }

    // ---------------------------------------------------------------- questions

    public function storeQuestion(Request $request)
    {
        $user = $request->user();
        $data = $request->validate([
            'title'     => ['required', 'string', 'max:200'],
            'detail'    => ['nullable', 'string', 'max:5000'],
            'course_id' => ['required', 'integer', Rule::in($this->desk->courseIdsOf($user))],
            'lesson_id' => ['nullable', 'integer'],
            'urgent'    => ['nullable', 'boolean'],
        ], [
            'title.required'     => $this->say('សូមសរសេរសំណួររបស់អ្នក។', 'Write your question.'),
            'course_id.*'        => $this->say('សូមជ្រើសវគ្គដែលអ្នកកំពុងរៀន។', 'Choose one of your courses.'),
        ]);

        $course = Course::findOrFail($data['course_id']);
        $lesson = empty($data['lesson_id']) ? null : collect($this->courses([$course->id], true)[0]['lessons'])->firstWhere('id', (int) $data['lesson_id']);

        DB::transaction(function () use ($user, $data, $course, $lesson) {
            $question = StudentQuestion::create([
                'student_id'    => $user->id,
                'course_id'     => $course->id,
                'lesson_id'     => $lesson['id'] ?? null,
                'question_code' => 'NEW-'.Str::uuid(),
                'question_text' => preg_replace('/\s+/u', ' ', trim($data['title']))."\n\n".trim((string) ($data['detail'] ?? '')),
                'course_name'   => $course->title,
                'chapter_name'  => $lesson['title'] ?? 'General',
                'student_name'  => $user->name,
                'student_year'  => $user->academic_year ?: null,
                'status'        => 'pending',
                'priority'      => !empty($data['urgent']) ? 'urgent' : 'medium',
            ]);
            $question->update(['question_code' => sprintf('Q-%s-%04d', now()->format('Y'), $question->id)]);
        });

        if ($course->teacher_id) {
            TeacherInboxService::forget((int) $course->teacher_id);
        }

        return redirect('/student/discussions/my-questions')->with('success', $course->teacher_id
            ? $this->say('បានផ្ញើសំណួរទៅគ្រូហើយ។', 'Your question was sent to the teacher.')
            : $this->say('បានរក្សាទុកសំណួរ។ វគ្គនេះមិនទាន់មានគ្រូទេ។', 'Your question is saved. This course has no teacher yet.'));
    }

    /** The student got what they needed, or needs more. */
    public function solveQuestion(Request $request, StudentQuestion $question)
    {
        abort_unless((int) $question->student_id === (int) $request->user()->id && $question->final_answer, 403);
        // The answer keeps its time.
        DB::table('student_questions')->where('id', $question->id)->update(['status' => $question->status === 'solved' ? 'answered' : 'solved']);

        return back();
    }

    /** A question can be taken back until it is answered. */
    public function destroyQuestion(Request $request, StudentQuestion $question)
    {
        abort_unless((int) $question->student_id === (int) $request->user()->id && !$question->final_answer, 403);
        $question->delete();
        if ($teacher = Course::whereKey($question->course_id)->value('teacher_id')) {
            TeacherInboxService::forget((int) $teacher);
        }

        return back()->with('success', $this->say('បានលុបសំណួរ។', 'Question deleted.'));
    }

    public function voteHelpful(Request $request, StudentQuestion $question)
    {
        abort_unless($this->canRead($request->user(), $question), 403);

        return response()->json(['success' => true] + $this->engagement->toggleHelpful((int) $question->id, (int) $request->user()->id));
    }

    /** Counts a reader once; the person who asked is not counted. */
    public function viewQuestion(Request $request, StudentQuestion $question)
    {
        $user = $request->user();
        abort_unless($this->canRead($user, $question), 403);

        return response()->json(['success' => true] + ((int) $question->student_id === (int) $user->id
            ? ['counted' => false, 'views' => (int) $question->views_count]
            : $this->engagement->recordView('question', (int) $question->id, (int) $user->id)));
    }

    private function canRead(User $user, StudentQuestion $question): bool
    {
        return (int) $question->student_id === (int) $user->id
            || $this->shared($this->desk->courseIdsOf($user))->whereKey($question->id)->exists();
    }

    // ---------------------------------------------------------------- topics

    public function storeThread(Request $request)
    {
        $user = $request->user();
        $data = $request->validate([
            'title'     => ['required', 'string', 'max:200'],
            'content'   => ['required', 'string', 'max:5000'],
            'course_id' => ['required', 'integer', Rule::in($this->desk->courseIdsOf($user))],
        ], [
            'title.required'   => $this->say('សូមសរសេរចំណងជើង។', 'Write a title.'),
            'content.required' => $this->say('សូមសរសេរអ្វីដែលអ្នកចង់ពិភាក្សា។', 'Write what you want to discuss.'),
            'course_id.*'      => $this->say('សូមជ្រើសវគ្គដែលអ្នកកំពុងរៀន។', 'Choose one of your courses.'),
        ]);
        $thread = $this->desk->openTopic($user, Course::findOrFail($data['course_id']), trim($data['title']), trim($data['content']));

        return redirect("/student/discussions/course-discussions?open={$thread->id}")->with('success', $this->say('បានបង្ហោះប្រធានបទ។', 'Topic posted.'));
    }

    public function storeComment(Request $request, DiscussionThread $thread)
    {
        $user = $request->user();
        $this->mustSee($user, $thread);
        abort_if($thread->is_locked, 403, $this->say('ប្រធានបទនេះបានបិទ។', 'This topic is closed.'));
        $data = $request->validate(['content' => ['required', 'string', 'max:3000']]);
        $this->desk->reply($thread, $user, trim($data['content']));

        return back();
    }

    public function solveThread(Request $request, DiscussionThread $thread)
    {
        abort_unless((int) $thread->user_id === (int) $request->user()->id, 403);
        $solved = !($thread->is_solved || $thread->status === 'solved');
        $thread->update(['is_solved' => $solved, 'status' => $solved ? 'solved' : 'open']);

        return back();
    }

    public function destroyThread(Request $request, DiscussionThread $thread)
    {
        $id = (int) $request->user()->id;
        abort_unless((int) $thread->user_id === $id && !$thread->comments()->where(fn ($q) => $q->whereNull('user_id')->orWhere('user_id', '!=', $id))->exists(), 403);
        $this->desk->deleteTopic($thread);

        return redirect('/student/discussions/course-discussions')->with('success', $this->say('បានលុបប្រធានបទ។', 'Topic deleted.'));
    }

    public function likeThread(Request $request, DiscussionThread $thread)
    {
        $this->mustSee($request->user(), $thread);

        return response()->json(['success' => true] + $this->engagement->toggleThreadLike((int) $thread->id, (int) $request->user()->id));
    }

    /** Counts a reader once; the author is not counted. */
    public function viewThread(Request $request, DiscussionThread $thread)
    {
        $user = $request->user();
        $this->mustSee($user, $thread);

        return response()->json(['success' => true] + ((int) $thread->user_id === (int) $user->id
            ? ['counted' => false, 'views' => (int) $thread->views_count]
            : $this->engagement->recordView('thread', (int) $thread->id, (int) $user->id)));
    }

    private function mustSee(User $user, DiscussionThread $thread): void
    {
        abort_unless($thread->course_id === null || in_array((int) $thread->course_id, $this->desk->courseIdsOf($user), true), 403);
    }

    // ---------------------------------------------------------------- support

    public function storeTicket(Request $request)
    {
        $user = $request->user();
        $data = $request->validate([
            'subject'  => ['required', 'string', 'max:200'],
            'category' => ['required', Rule::in(DiscussionDesk::TICKET_CATEGORIES)],
            'message'  => ['required', 'string', 'max:5000'],
        ], [
            'subject.required' => $this->say('សូមសរសេរប្រធានបទ។', 'Write a subject.'),
            'message.required' => $this->say('សូមពន្យល់បញ្ហារបស់អ្នក។', 'Describe the problem.'),
        ]);

        $ticket = DB::transaction(function () use ($user, $data) {
            $ticket = SupportTicket::create([
                'student_id'    => $user->id,
                'ticket_code'   => 'NEW-'.Str::uuid(),
                'student_name'  => $user->name,
                'student_email' => $user->email,
                'subject'       => trim($data['subject']),
                'category'      => $data['category'],
                'priority'      => 'medium',
                'status'        => 'new',
                'message'       => trim($data['message']),
                'timeline'      => [],
            ]);
            $ticket->update(['ticket_code' => sprintf('TK-%s-%04d', now()->format('Y'), $ticket->id)]);

            return $ticket;
        });
        AdminInboxService::forget();

        return redirect("/student/discussions/tickets?open={$ticket->id}")
            ->with('success', $this->say("បានផ្ញើសំណើ {$ticket->ticket_code} ទៅការិយាល័យ។", "Request {$ticket->ticket_code} was sent to the office."));
    }

    /** A new message, or the student closes the request. */
    public function replyTicket(Request $request, SupportTicket $ticket)
    {
        abort_unless((int) $ticket->student_id === (int) $request->user()->id, 403);
        $data = $request->validate(['message' => ['required_without:done', 'nullable', 'string', 'max:2000'], 'done' => ['nullable', 'boolean']]);
        $this->desk->updateTicket($ticket, $request->user(), trim((string) ($data['message'] ?? '')) ?: null, !empty($data['done']) ? 'resolved' : null);

        return back();
    }
}
