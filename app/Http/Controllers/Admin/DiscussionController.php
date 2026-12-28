<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ChatMessage;
use App\Services\AdminInboxService;
use App\Services\DiscussionDesk;
use App\Services\MessageService;
use App\Models\DiscussionThread;
use App\Models\DiscussionComment;
use App\Models\StudentQuestion;
use App\Models\SupportTicket;
use App\Models\ReportedContent;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class DiscussionController extends Controller
{
    private function getTopStats()
    {
        return [
            'total_discussions' => 1245,
            'open_discussions' => 860,
            'closed_discussions' => 385,
            'total_questions' => 890,
            'unanswered_questions' => 47,
            'avg_reply_time' => '2h 15m',
            'support_tickets' => 134,
            'high_priority_tickets' => 12,
            'sla_met_pct' => '96.2%',
            'reported_content_pending' => 28,
        ];
    }

    /**
     * 1. 💬 Discussions View (Slack 3-Panel Layout)
     */
    public function discussions(Request $request)
    {
        $threads = DiscussionThread::latest()->get();
        if ($threads->isEmpty()) {
            $threads = collect([
                [
                    'id' => 1,
                    'title' => 'How to solve loop in C?',
                    'course_name' => 'C Programming',
                    'module_name' => 'Module 3',
                    'author_name' => 'Chan Dara',
                    'author_role' => 'student',
                    'replies_count' => 12,
                    'likes_count' => 18,
                    'views_count' => 245,
                    'status' => 'solved',
                    'is_pinned' => true,
                    'is_locked' => false,
                    'is_solved' => true,
                    'is_hot' => true,
                    'toxic_score' => 2,
                    'tags' => ['#C', '#Loops', '#Help'],
                    'last_activity' => '2h ago',
                    'comments' => [
                        [
                            'id' => 101,
                            'author_name' => 'Mr. Sophea',
                            'author_role' => 'teacher',
                            'content' => 'To prevent infinite loops, make sure your counter variable increments inside the loop body, e.g. for(int i=0; i<10; i++).',
                            'likes_count' => 15,
                            'is_best_answer' => true,
                            'is_teacher_answer' => true,
                            'toxic_score' => 0,
                            'created_at' => '1h 45m ago'
                        ],
                        [
                            'id' => 102,
                            'author_name' => 'Bun Rithy',
                            'author_role' => 'student',
                            'content' => 'Thanks Mr. Sophea! That fixed my segmentation fault issue.',
                            'likes_count' => 3,
                            'is_best_answer' => false,
                            'is_teacher_answer' => false,
                            'toxic_score' => 1,
                            'created_at' => '1h 10m ago'
                        ]
                    ]
                ],
                [
                    'id' => 2,
                    'title' => 'Array vs Pointer in memory allocation?',
                    'course_name' => 'Data Structure',
                    'module_name' => 'Module 2',
                    'author_name' => 'Bun Rithy',
                    'author_role' => 'student',
                    'replies_count' => 3,
                    'likes_count' => 5,
                    'views_count' => 110,
                    'status' => 'open',
                    'is_pinned' => false,
                    'is_locked' => false,
                    'is_solved' => false,
                    'is_hot' => false,
                    'toxic_score' => 1,
                    'tags' => ['#Pointers', '#Memory'],
                    'last_activity' => '5h ago',
                    'comments' => []
                ],
                [
                    'id' => 3,
                    'title' => 'Official Rules of Final Exam',
                    'course_name' => 'All Majors',
                    'module_name' => 'General',
                    'author_name' => 'Admin User',
                    'author_role' => 'admin',
                    'replies_count' => 45,
                    'likes_count' => 88,
                    'views_count' => 1250,
                    'status' => 'locked',
                    'is_pinned' => true,
                    'is_locked' => true,
                    'is_solved' => false,
                    'is_hot' => true,
                    'toxic_score' => 0,
                    'tags' => ['#Exam', '#Rules'],
                    'last_activity' => '1d ago',
                    'comments' => []
                ]
            ]);
        }

        return Inertia::render('Admin/DiscussionModule/Discussions', [
            'threads' => $threads,
            'topStats' => $this->getTopStats(),
        ]);
    }

    /**
     * 2. ❓ Student Questions (Q&A) View
     */
    public function questions(Request $request)
    {
        $questions = StudentQuestion::latest()->get();
        if ($questions->isEmpty()) {
            $questions = collect([
                [
                    'question_code' => 'Q-2025-032',
                    'question_text' => 'What is the exact difference between an array name and a pointer variable in C?',
                    'course_name' => 'C Programming',
                    'chapter_name' => 'Chapter 2.2',
                    'student_name' => 'Sok Channa',
                    'student_year' => 'Year 2',
                    'views_count' => 12,
                    'status' => 'pending',
                    'priority' => 'high',
                    'sla_overdue' => true, // > 6h
                    'ai_confidence' => 92,
                    'ai_draft_answer' => 'An array name is a constant pointer to the first element, whereas a pointer variable stores a memory address and can be reassigned to point elsewhere.',
                    'time_ago' => '5h ago',
                ],
                [
                    'question_code' => 'Q-2025-031',
                    'question_text' => 'Can you explain recursive function base cases again?',
                    'course_name' => 'Data Structures',
                    'chapter_name' => 'Chapter 4.1',
                    'student_name' => 'Bun Rithy',
                    'student_year' => 'Year 1',
                    'views_count' => 45,
                    'status' => 'answered',
                    'priority' => 'medium',
                    'sla_overdue' => false,
                    'answered_by' => 'Mr. Sophea',
                    'final_answer' => 'A base case is the condition in a recursive algorithm that stops the recursion from continuing infinitely.',
                    'helpful_votes' => 5,
                    'time_ago' => '1d ago',
                ]
            ]);
        }

        return Inertia::render('Admin/DiscussionModule/StudentQuestions', [
            'questions' => $questions,
            'topStats' => $this->getTopStats(),
        ]);
    }

    /** Support requests of students, oldest waiting first. */
    public function tickets(Request $request, DiscussionDesk $desk)
    {
        return Inertia::render('Admin/DiscussionModule/SupportTickets', [
            'open' => $request->integer('open') ?: null,
            'tickets' => SupportTicket::with('student:id,name')
                ->orderByRaw("CASE WHEN status IN ('resolved', 'closed') THEN 2 WHEN status = 'waiting' THEN 1 ELSE 0 END")
                ->orderByRaw("CASE WHEN status IN ('resolved', 'closed') THEN NULL ELSE created_at END")
                ->latest('id')->limit(300)->get()->map(fn ($t) => $desk->ticket($t))->all(),
        ]);
    }

    /** Answer the student, or change the state of the request. */
    public function updateTicket(Request $request, SupportTicket $ticket, DiscussionDesk $desk)
    {
        $data = $request->validate([
            'message' => ['required_without:status', 'nullable', 'string', 'max:2000'],
            'status' => ['nullable', 'in:open,resolved'],
        ]);
        $desk->updateTicket($ticket, $request->user(), trim((string) ($data['message'] ?? '')) ?: null, $data['status'] ?? null);

        return back();
    }

    /**
     * 4. 🚩 Reported Content View (Moderation Queue)
     */
    public function reports()
    {
        MessageService::ready();

        return Inertia::render('Admin/DiscussionModule/ReportedContent', [
            'reports' => ReportedContent::orderByRaw("case when status = 'pending' then 0 else 1 end")->latest('id')->limit(300)->get()->map(fn ($row) => [
                'id' => $row->id, 'code' => $row->report_code, 'reason' => $row->reason, 'by' => $row->reported_by, 'author' => $row->author_name, 'text' => $row->comment_text,
                'state' => $row->status === 'pending' ? 'waiting' : ($row->decision === 'hide' ? 'removed' : 'kept'), 'answer' => $row->admin_note,
                'at' => $row->created_at?->toIso8601String(), 'message' => $row->chat_message_id !== null,
            ]),
        ]);
    }

    /** Removes the reported message, or keeps it. The person who reported it reads the answer in their history. */
    public function decideReport(Request $request, ReportedContent $report)
    {
        $data = $request->validate(['decision' => ['required', Rule::in(['hide', 'keep'])], 'answer' => ['nullable', 'string', 'max:500']]);
        MessageService::ready();
        if ($data['decision'] === 'hide' && $report->chat_message_id) {
            ChatMessage::whereKey($report->chat_message_id)->whereNull('removed_at')->update(['removed_at' => now(), 'removed_by' => $request->user()->id]);
        }
        // Everybody who reported the same message gets the same answer.
        ReportedContent::where('id', $report->id)->when($report->chat_message_id, fn ($q) => $q->orWhere('chat_message_id', $report->chat_message_id))
            ->update(['status' => 'reviewed', 'decision' => $data['decision'], 'admin_note' => $data['answer'] ?? null]);
        AdminInboxService::forget();

        return back()->with('success', $data['decision'] === 'hide' ? 'បានលុបសារនេះ។ (The message was removed.)' : 'បានរក្សាទុកសារនេះ។ (The message was kept.)');
    }
}
