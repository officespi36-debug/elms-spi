<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ChatMessage;
use App\Services\AdminInboxService;
use App\Services\DiscussionDesk;
use App\Services\MessageService;
use App\Models\DiscussionThread;
use App\Models\StudentQuestion;
use App\Models\SupportTicket;
use App\Models\ReportedContent;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class DiscussionController extends Controller
{
    public function __construct(private DiscussionDesk $desk) {}

    /** What students and teachers discuss in the courses. */
    public function discussions(Request $request)
    {
        return Inertia::render('Admin/DiscussionModule/Discussions', [
            'open' => $request->integer('open') ?: null,
            'topics' => $this->desk->topics(null, $request->user()),
        ]);
    }

    /** Pin a topic or close it for new replies. */
    public function updateTopic(Request $request, DiscussionThread $thread)
    {
        $data = $request->validate(['pinned' => ['sometimes', 'boolean'], 'locked' => ['sometimes', 'boolean']]);
        $thread->update(array_combine(array_map(fn ($name) => "is_{$name}", array_keys($data)), array_map('boolval', array_values($data))));

        return back();
    }

    public function destroyTopic(DiscussionThread $thread)
    {
        $this->desk->deleteTopic($thread);

        return redirect('/admin/discussions/board')->with('success', 'បានលុបប្រធានបទ។ (The topic was deleted.)');
    }

    /** Questions to teachers, the longest waiting first. */
    public function questions(Request $request)
    {
        $rows = StudentQuestion::with(['course:id,title,title_kh,teacher_id', 'course.teacher:id,name,name_kh', 'lesson:id,title,kh_title', 'student:id,name,name_kh'])
            ->orderByRaw("CASE WHEN final_answer IS NULL OR final_answer = '' THEN 0 ELSE 1 END")
            ->orderByRaw("CASE WHEN final_answer IS NULL OR final_answer = '' THEN created_at END")
            ->latest('updated_at')->limit(300)->get();

        return Inertia::render('Admin/DiscussionModule/StudentQuestions', [
            'questions' => $rows->map(fn ($row) => $this->desk->question($row) + [
                'teacher' => $row->course?->teacher ? ['km' => $row->course->teacher->name_kh ?: $row->course->teacher->name, 'en' => $row->course->teacher->name] : null,
            ])->all(),
        ]);
    }

    /** Support requests of students, oldest waiting first. */
    public function tickets(Request $request, DiscussionDesk $desk)
    {
        // Opening a request tells its student that the office is reading it.
        if ($request->integer('open') && SupportTicket::whereKey($request->integer('open'))->where('status', 'new')->update(['status' => 'open'])) {
            AdminInboxService::forget();
        }

        return Inertia::render('Admin/DiscussionModule/SupportTickets', [
            'open' => $request->integer('open') ?: null,
            'faqs' => fn () => \App\Services\HelpService::rows(true),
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
