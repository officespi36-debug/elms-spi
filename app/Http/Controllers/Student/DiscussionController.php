<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\DiscussionComment;
use App\Models\DiscussionThread;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\StudentQuestion;
use App\Models\SupportTicket;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Inertia;

class DiscussionController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $tab = (string) $request->query('tab', 'ask');
        if ($tab === 'discussions') {
            $tab = 'course-discussions';
        }

        $payload = [
            'activeTab' => $tab,
            'courses'   => $this->enrolledCourseOptions($user),
            'counts'    => $this->buildCounts($user),
        ];

        $payload = array_merge($payload, match ($tab) {
            'my-questions'      => $this->myQuestionsData($request),
            'course-discussions' => $this->courseDiscussionsData($request),
            'faq'               => $this->faqData($request),
            'tickets'           => $this->ticketsData($request),
            default             => [],
        });

        return Inertia::render('Student/Discussions/Index', $payload);
    }

    public function ask(Request $request)
    {
        return Inertia::render('Student/Discussions/AskQuestion', [
            'activeTab' => 'ask',
            'courses'   => $this->enrolledCourseOptions($request->user()),
            'counts'    => $this->buildCounts($request->user()),
        ]);
    }

    public function myQuestions(Request $request)
    {
        return Inertia::render('Student/Discussions/MyQuestions', array_merge(
            ['activeTab' => 'my-questions'],
            $this->myQuestionsData($request),
        ));
    }

    /**
     * @return array{questions:array,summary:array,filters:array,courses:array,counts:array}
     */
    protected function myQuestionsData(Request $request): array
    {
        $user = $request->user();
        $status = (string) $request->query('status', 'all');
        $search = trim((string) $request->query('search', ''));

        $query = StudentQuestion::query()
            ->where(function ($q) use ($user) {
                $q->where('student_id', $user->id);
                $names = array_values(array_filter([trim((string) $user->name), trim((string) $user->name_kh)]));
                if (!empty($names)) {
                    $q->orWhere(function ($inner) use ($names) {
                        $inner->whereNull('student_id')->whereIn('student_name', $names);
                    });
                }
            })
            ->with(['course:id,title,title_kh', 'lesson:id,title'])
            ->latest();

        if (in_array($status, ['pending', 'answered', 'solved'], true)) {
            $query->where('status', $status);
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('question_text', 'like', "%{$search}%")
                    ->orWhere('chapter_name', 'like', "%{$search}%")
                    ->orWhere('course_name', 'like', "%{$search}%");
            });
        }

        $questions = $query->get()->map(fn (StudentQuestion $q) => $this->formatQuestion($q))->values()->all();

        return [
            'questions' => $questions,
            'summary'   => [
                'total'    => count($questions),
                'answered' => collect($questions)->where('is_answered', true)->count(),
                'pending'  => collect($questions)->where('is_answered', false)->count(),
            ],
            'filters'   => ['status' => $status, 'search' => $search],
            'courses'   => $this->enrolledCourseOptions($user),
            'counts'    => $this->buildCounts($user),
        ];
    }

    public function courseDiscussions(Request $request)
    {
        return Inertia::render('Student/Discussions/CourseDiscussions', array_merge(
            ['activeTab' => 'course-discussions'],
            $this->courseDiscussionsData($request),
        ));
    }

    /**
     * @return array{threads:array,summary:array,filters:array,courses:array,currentUser:array,counts:array}
     */
    protected function courseDiscussionsData(Request $request): array
    {
        $user = $request->user();
        $courseId = (string) $request->query('course', 'all');
        $sort = (string) $request->query('sort', 'recent');
        $search = trim((string) $request->query('search', ''));

        $courseIds = $this->enrolledCourseIds($user);

        $query = DiscussionThread::query()
            ->with([
                'comments' => fn ($q) => $q->orderBy('created_at'),
                'course:id,title,title_kh',
                'lesson:id,title',
            ])
            ->where(function ($q) use ($courseIds) {
                $q->whereNull('course_id');
                if (!empty($courseIds)) {
                    $q->orWhereIn('course_id', $courseIds);
                }
            });

        if ($courseId !== 'all' && $courseId !== '') {
            $query->where('course_id', (int) $courseId);
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('course_name', 'like', "%{$search}%");
            });
        }

        match ($sort) {
            'active' => $query->orderByDesc('replies_count')->orderByDesc('last_activity_at'),
            'solved' => $query->where(function ($q) {
                $q->where('is_solved', true)->orWhere('status', 'solved');
            })->orderByDesc('last_activity_at'),
            default => $query->orderByDesc('is_pinned')->orderByDesc('last_activity_at')->orderByDesc('id'),
        };

        $threads = $query->limit(60)->get()->map(fn (DiscussionThread $t) => $this->formatThread($t))->values()->all();

        return [
            'threads'   => $threads,
            'summary'   => [
                'total'   => count($threads),
                'solved'  => collect($threads)->where('is_solved', true)->count(),
                'replies' => collect($threads)->sum('replies_count'),
            ],
            'filters'   => ['course' => $courseId, 'sort' => $sort, 'search' => $search],
            'courses'   => $this->enrolledCourseOptions($user),
            'currentUser' => ['id' => $user->id, 'name' => $user->name, 'role' => $user->role],
            'counts'    => $this->buildCounts($user),
        ];
    }

    public function faq(Request $request)
    {
        return Inertia::render('Student/Discussions/CourseFaq', array_merge(
            ['activeTab' => 'faq'],
            $this->faqData($request),
        ));
    }

    /**
     * @return array{faqs:array,courses:array,filters:array,counts:array}
     */
    protected function faqData(Request $request): array
    {
        $user = $request->user();
        $search = trim((string) $request->query('search', ''));
        $courseId = (string) $request->query('course', 'all');

        $query = StudentQuestion::query()
            ->where(function ($q) {
                $q->where('is_faq', true)
                    ->orWhere(function ($inner) {
                        $inner->where('status', 'answered')->whereNotNull('final_answer')->where('final_answer', '!=', '');
                    });
            })
            ->when($courseId !== 'all' && $courseId !== '', fn ($q) => $q->where('course_id', (int) $courseId))
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($inner) use ($search) {
                    $inner->where('question_text', 'like', "%{$search}%")
                        ->orWhere('final_answer', 'like', "%{$search}%")
                        ->orWhere('chapter_name', 'like', "%{$search}%");
                });
            })
            ->orderByDesc('helpful_votes')
            ->orderByDesc('views_count')
            ->limit(80);

        $items = $query->get()->map(fn (StudentQuestion $q) => [
            'id'            => (int) $q->id,
            'code'          => $q->question_code,
            'question'      => $q->question_text,
            'answer'        => $q->final_answer,
            'course'        => $q->course_name,
            'chapter'       => $q->chapter_name,
            'answered_by'   => $q->answered_by,
            'helpful_votes' => (int) $q->helpful_votes,
            'views'         => (int) $q->views_count,
            'asked_by'      => $q->student_name,
            'updated_at'    => optional($q->updated_at)->toIso8601String(),
        ])->values()->all();

        return [
            'faqs'        => $items,
            'courses'     => $this->enrolledCourseOptions($user),
            'filters'     => ['search' => $search, 'course' => $courseId],
            'counts'      => $this->buildCounts($user),
        ];
    }

    public function tickets(Request $request)
    {
        return Inertia::render('Student/Discussions/SupportTicket', array_merge(
            ['activeTab' => 'tickets'],
            $this->ticketsData($request),
        ));
    }

    /**
     * @return array{tickets:array,summary:array,filters:array,counts:array}
     */
    protected function ticketsData(Request $request): array
    {
        $user = $request->user();
        $status = (string) $request->query('status', 'all');

        $query = SupportTicket::query()
            ->where(function ($q) use ($user) {
                $q->where('student_id', $user->id)
                    ->orWhere(function ($inner) use ($user) {
                        $inner->whereNull('student_id')->where('student_email', $user->email);
                    });
            })
            ->latest();

        if (in_array($status, ['new', 'open', 'waiting', 'resolved', 'closed'], true)) {
            $query->where('status', $status);
        }

        $tickets = $query->get()->map(fn (SupportTicket $t) => [
            'id'            => (int) $t->id,
            'code'          => $t->ticket_code,
            'subject'       => $t->subject,
            'category'      => $t->category,
            'priority'      => $t->priority,
            'status'        => $t->status,
            'assigned_to'   => $t->assigned_to,
            'sla_time_left' => $t->sla_time_left,
            'is_overdue'    => (bool) $t->is_overdue,
            'message'       => $t->message,
            'evidence_url'  => $t->evidence_url,
            'timeline'      => is_array($t->timeline) ? $t->timeline : [],
            'created_at'    => optional($t->created_at)->toIso8601String(),
            'created_label' => optional($t->created_at)->format('d M Y · h:i A') ?? '—',
        ])->values()->all();

        return [
            'tickets'   => $tickets,
            'summary'   => [
                'total'    => count($tickets),
                'open'     => collect($tickets)->whereIn('status', ['new', 'open', 'waiting'])->count(),
                'resolved' => collect($tickets)->whereIn('status', ['resolved', 'closed'])->count(),
            ],
            'filters'   => ['status' => $status],
            'counts'    => $this->buildCounts($user),
        ];
    }

    /**
     * POST /student/discussions/questions
     * Create a targeted lesson/course question for the authenticated student.
     */
    public function storeQuestion(Request $request)
    {
        $user = $request->user();

        $data = $request->validate([
            'title'    => 'required|string|max:200',
            'detail'   => 'required|string|max:5000',
            'course_id' => 'nullable|integer|exists:courses,id',
            'lesson_id' => 'nullable|integer|exists:lessons,id',
            'chapter'  => 'nullable|string|max:200',
            'target_type' => 'nullable|string|max:30',
            'language' => 'nullable|string|max:20',
            'priority' => 'nullable|string|max:20',
        ]);

        $course = $data['course_id'] ? Course::find($data['course_id']) : null;
        $lesson = $data['lesson_id'] ? Lesson::with('module')->find($data['lesson_id']) : null;

        if ($course && !in_array((int) $course->id, $this->enrolledCourseIds($user), true)) {
            abort(403, 'You are not enrolled in this course.');
        }

        $chapterName = trim((string) ($data['chapter'] ?? ''));
        if ($chapterName === '') {
            $chapterName = $lesson?->module?->title ?: ($lesson?->title ?: 'General');
        }
        if ($chapterName === 'General' && $lesson && isset($lesson->chapter_id)) {
            $chapterTable = DB::table('chapters')->where('id', $lesson->chapter_id)->first();
            if ($chapterTable) {
                $chapterName = $chapterTable->title;
            }
        }

        $courseName = $course?->title
            ?? ($lesson?->course_id ? (Course::find($lesson->course_id)?->title ?? 'General') : 'General');

        StudentQuestion::create([
            'student_id'    => $user->id,
            'course_id'     => $course?->id,
            'lesson_id'     => $lesson?->id,
            'question_code' => $this->nextQuestionCode(),
            // Title lives on the first line so thread rendering can split it cleanly.
            'question_text' => trim($data['title']) . "\n\n" . trim($data['detail']),
            'course_name'   => $courseName,
            'chapter_name'  => $chapterName,
            'student_name'  => $user->name,
            'student_year'  => $user->academic_year ?: 'Year 1',
            'status'        => 'pending',
            'priority'      => $this->normalizePriority($data['priority'] ?? null),
            'sla_overdue'   => false,
            'ai_confidence' => 0,
        ]);

        return back()->with('success', 'Question submitted. Your teacher will be notified.');
    }

    /**
     * POST /student/discussions/threads
     */
    public function storeThread(Request $request)
    {
        $user = $request->user();

        $data = $request->validate([
            'title'     => 'required|string|max:200',
            'content'   => 'required|string|max:5000',
            'course_id' => 'nullable|integer|exists:courses,id',
        ]);

        $course = $data['course_id'] ? Course::find($data['course_id']) : null;
        if ($course && !in_array((int) $course->id, $this->enrolledCourseIds($user), true)) {
            abort(403, 'You are not enrolled in this course.');
        }

        $thread = DiscussionThread::create([
            'user_id'          => $user->id,
            'course_id'        => $course?->id,
            'title'            => trim($data['title']),
            'course_name'      => $course?->title ?? 'General',
            'module_name'      => 'General',
            'author_name'      => $user->name,
            'author_role'      => $user->role,
            'replies_count'    => 0,
            'likes_count'      => 0,
            'views_count'      => 0,
            'status'           => 'open',
            'is_pinned'        => false,
            'is_locked'        => false,
            'is_solved'        => false,
            'is_hot'           => false,
            'toxic_score'      => 0,
            'tags'             => [],
            'last_activity_at' => Carbon::now(),
        ]);

        DiscussionComment::create([
            'thread_id'         => $thread->id,
            'user_id'           => $user->id,
            'author_name'       => $user->name,
            'author_role'       => $user->role,
            'content'           => trim($data['content']),
            'likes_count'       => 0,
            'is_best_answer'    => false,
            'is_teacher_answer' => false,
            'toxic_score'       => 0,
        ]);

        $thread->update(['replies_count' => 1]);

        return back()->with('success', 'Discussion topic created.');
    }

    /**
     * POST /student/discussions/threads/{thread}/comments
     */
    public function storeComment(Request $request, DiscussionThread $thread)
    {
        $user = $request->user();

        $data = $request->validate([
            'content' => 'required|string|max:3000',
        ]);

        if ($thread->is_locked) {
            abort(403, 'This thread is locked.');
        }

        DiscussionComment::create([
            'thread_id'         => $thread->id,
            'user_id'           => $user->id,
            'author_name'       => $user->name,
            'author_role'       => $user->role,
            'content'           => trim($data['content']),
            'likes_count'       => 0,
            'is_best_answer'    => false,
            'is_teacher_answer' => $user->role === 'teacher',
            'toxic_score'       => 0,
        ]);

        $thread->increment('replies_count');
        $thread->update(['last_activity_at' => Carbon::now()]);

        if ($request->wantsJson() && !$request->header('X-Inertia')) {
            return response()->json(['success' => true, 'replies_count' => $thread->replies_count]);
        }

        return back()->with('success', 'Reply posted.');
    }

    /**
     * POST /student/discussions/threads/{thread}/like
     */
    public function likeThread(Request $request, DiscussionThread $thread)
    {
        $thread->increment('likes_count');

        if ($request->wantsJson() && !$request->header('X-Inertia')) {
            return response()->json(['success' => true, 'likes_count' => $thread->likes_count]);
        }

        return back();
    }

    /**
     * POST /student/discussions/questions/{question}/helpful
     * Toggle a helpful vote once per student (session-backed).
     */
    public function voteHelpful(Request $request, StudentQuestion $question)
    {
        $voted = $request->session()->get('helpful_questions', []);
        $key = (string) $question->id;

        if (isset($voted[$key])) {
            unset($voted[$key]);
            $question->decrement('helpful_votes');
        } else {
            $voted[$key] = true;
            $question->increment('helpful_votes');
        }

        $request->session()->put('helpful_questions', $voted);

        if ($request->wantsJson() && !$request->header('X-Inertia')) {
            return response()->json([
                'success'       => true,
                'helpful'       => isset($voted[$key]),
                'helpful_votes' => $question->helpful_votes,
            ]);
        }

        return back();
    }

    /**
     * POST /student/discussions/tickets
     */
    public function storeTicket(Request $request)
    {
        $user = $request->user();

        $data = $request->validate([
            'subject'  => 'required|string|max:200',
            'category' => 'nullable|string|max:40',
            'priority' => 'nullable|string|max:20',
            'message'  => 'required|string|max:5000',
        ]);

        $ticket = SupportTicket::create([
            'student_id'    => $user->id,
            'ticket_code'   => $this->nextTicketCode(),
            'student_name'  => $user->name,
            'student_email' => $user->email,
            'subject'       => trim($data['subject']),
            'category'      => $data['category'] ?: 'General',
            'priority'      => $this->normalizePriority($data['priority'] ?? null),
            'assigned_to'   => 'Support Desk',
            'sla_time_left' => '24h left',
            'is_overdue'    => false,
            'status'        => 'new',
            'message'       => trim($data['message']),
            'timeline'      => [
                ['time' => Carbon::now()->format('h:i A'), 'event' => '🎫 Ticket created by ' . $user->name],
            ],
        ]);

        return back()->with('success', "Ticket {$ticket->ticket_code} created. Our team will reply shortly.");
    }

    /**
     * POST /student/discussions/tickets/{ticket}/reply
     */
    public function replyTicket(Request $request, SupportTicket $ticket)
    {
        $user = $request->user();

        if ((int) $ticket->student_id !== (int) $user->id && $ticket->student_email !== $user->email) {
            abort(403, 'You cannot reply to this ticket.');
        }

        $data = $request->validate([
            'message' => 'required|string|max:2000',
        ]);

        $timeline = is_array($ticket->timeline) ? $ticket->timeline : [];
        $timeline[] = [
            'time'  => Carbon::now()->format('h:i A'),
            'event' => '💬 ' . $user->name . ': ' . trim($data['message']),
        ];

        $ticket->update([
            'timeline' => $timeline,
            'status'   => $ticket->status === 'resolved' ? 'open' : $ticket->status,
        ]);

        return back()->with('success', 'Reply added to ticket.');
    }

    // ─── Helpers ─────────────────────────────────────────────────────────────

    /**
     * @return array<int, array{id:int,title:string,title_kh:?string,code:?string}>
     */
    protected function enrolledCourseOptions(User $user): array
    {
        return Enrollment::where('student_id', $user->id)
            ->whereIn('status', ['active', 'completed'])
            ->whereHas('course')
            ->with('course:id,title,title_kh,code')
            ->get()
            ->map(fn ($e) => $e->course)
            ->filter()
            ->unique('id')
            ->values()
            ->map(fn (Course $c) => [
                'id'       => (int) $c->id,
                'title'    => $c->title,
                'title_kh' => $c->title_kh ?: $c->title,
                'code'     => $c->code,
            ])
            ->all();
    }

    /**
     * @return array<int, int>
     */
    protected function enrolledCourseIds(User $user): array
    {
        return Enrollment::where('student_id', $user->id)
            ->whereIn('status', ['active', 'completed'])
            ->pluck('course_id')
            ->unique()
            ->filter()
            ->map(fn ($id) => (int) $id)
            ->values()
            ->all();
    }

    protected function buildCounts(User $user): array
    {
        $myQuestions = StudentQuestion::where('student_id', $user->id)->count();
        $pendingQuestions = StudentQuestion::where('student_id', $user->id)
            ->whereIn('status', ['pending', 'open'])
            ->count();
        $openTickets = SupportTicket::where('student_id', $user->id)
            ->whereIn('status', ['new', 'open', 'waiting'])
            ->count();
        $threads = DiscussionThread::count();

        return [
            'my_questions' => $myQuestions,
            'pending'      => $pendingQuestions,
            'open_tickets' => $openTickets,
            'threads'      => $threads,
        ];
    }

    protected function formatQuestion(StudentQuestion $q): array
    {
        $lines = preg_split("/\r\n|\n|\r/", (string) $q->question_text, 2);
        $title = trim((string) ($lines[0] ?? ''));
        $detail = trim((string) ($lines[1] ?? ''));
        if ($detail === '') {
            $detail = $title;
        }

        $isAnswered = in_array((string) $q->status, ['answered', 'solved'], true) && !empty($q->final_answer);

        return [
            'id'            => (int) $q->id,
            'code'          => $q->question_code,
            'title'         => $title,
            'detail'        => $detail,
            'course'        => $q->course?->title ?? $q->course_name,
            'chapter'       => $q->chapter_name,
            'status'        => $q->status,
            'is_answered'   => $isAnswered,
            'priority'      => $q->priority,
            'answer'        => $isAnswered ? $q->final_answer : null,
            'answered_by'   => $q->answered_by,
            'helpful_votes' => (int) $q->helpful_votes,
            'views'         => (int) $q->views_count,
            'asked_at'      => optional($q->created_at)->toIso8601String(),
            'asked_label'   => $this->relativeTime($q->created_at),
            'answered_at'   => $isAnswered ? optional($q->updated_at)->toIso8601String() : null,
            'answered_label' => $isAnswered ? $this->relativeTime($q->updated_at) : null,
            'lesson_id'     => $q->lesson_id,
            'course_id'     => $q->course_id,
        ];
    }

    protected function formatThread(DiscussionThread $t): array
    {
        $messages = $t->comments
            ->map(fn (DiscussionComment $c) => [
                'id'           => (int) $c->id,
                'sender'       => $this->senderLabel($c->author_name, $c->author_role),
                'role'         => $c->author_role,
                'text'         => $c->content,
                'time'         => optional($c->created_at)->format('M j · h:i A') ?? '',
                'is_teacher'   => (bool) $c->is_teacher_answer || $c->author_role === 'teacher',
                'is_best'      => (bool) $c->is_best_answer,
                'likes'        => (int) $c->likes_count,
            ])
            ->values()
            ->all();

        $lastActivity = $t->last_activity_at ?? $t->updated_at ?? $t->created_at;

        return [
            'id'           => (int) $t->id,
            'title'        => $t->title,
            'course'       => $t->course?->title ?? $t->course_name,
            'course_id'    => $t->course_id,
            'module'       => $t->module_name,
            'author'       => $t->author_name,
            'author_role'  => $t->author_role,
            'replies_count' => (int) $t->replies_count,
            'likes_count'  => (int) $t->likes_count,
            'views_count'  => (int) $t->views_count,
            'is_solved'    => (bool) ($t->is_solved || $t->status === 'solved'),
            'is_locked'    => (bool) $t->is_locked,
            'is_pinned'    => (bool) $t->is_pinned,
            'is_hot'       => (bool) $t->is_hot,
            'tags'         => is_array($t->tags) ? $t->tags : [],
            'last_active'  => $this->relativeTime($lastActivity),
            'messages'     => $messages,
        ];
    }

    protected function senderLabel(string $name, ?string $role): string
    {
        $icon = match ($role) {
            'teacher' => '👨‍🏫 ',
            'admin'   => '🛡️ ',
            default   => '👤 ',
        };

        return $icon . $name;
    }

    protected function normalizePriority(?string $value): string
    {
        $value = strtolower(trim((string) $value));

        return in_array($value, ['low', 'medium', 'high', 'urgent'], true) ? $value : 'medium';
    }

    protected function nextQuestionCode(): string
    {
        $prefix = 'Q-' . Carbon::now()->format('Y') . '-';
        $last = StudentQuestion::where('question_code', 'like', $prefix . '%')
            ->orderByDesc('id')
            ->value('question_code');
        $next = $last ? ((int) Str::afterLast($last, '-')) + 1 : 1;

        return $prefix . str_pad((string) $next, 4, '0', STR_PAD_LEFT);
    }

    protected function nextTicketCode(): string
    {
        $prefix = 'TK-' . Carbon::now()->format('Ymd') . '-';
        $last = SupportTicket::where('ticket_code', 'like', $prefix . '%')
            ->orderByDesc('id')
            ->value('ticket_code');
        $next = $last ? ((int) Str::afterLast($last, '-')) + 1 : 1;

        return $prefix . str_pad((string) $next, 3, '0', STR_PAD_LEFT);
    }

    protected function relativeTime($timestamp): string
    {
        if (!$timestamp) {
            return '—';
        }

        return Carbon::parse($timestamp)->diffForHumans();
    }
}
