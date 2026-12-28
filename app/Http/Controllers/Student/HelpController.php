<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\SupportTicket;
use App\Services\AdminInboxService;
use App\Services\DiscussionDesk;
use App\Services\HelpService;
use App\Services\StoredFiles;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

/** Help & Support: common questions, and requests to the support office. */
class HelpController extends Controller
{
    public function __construct(private DiscussionDesk $desk)
    {
    }

    public function index(Request $request)
    {
        $user = $request->user();

        return Inertia::render('Student/Help/Index', [
            'open' => $request->integer('open') ?: null,
            'faqs' => fn () => HelpService::rows(),
            'tickets' => fn () => SupportTicket::where('student_id', $user->id)->with('student:id,name')->latest('id')->limit(100)->get()
                ->map(fn ($t) => $this->desk->ticket($t))->all(),
        ]);
    }

    public function store(Request $request)
    {
        $user = $request->user();
        $data = $request->validate([
            'subject' => ['required', 'string', 'min:3', 'max:200'],
            'category' => ['required', Rule::in(DiscussionDesk::TICKET_CATEGORIES)],
            'message' => ['required', 'string', 'min:10', 'max:5000'],
            'picture' => ['nullable', 'file', 'max:5120'],
        ], [
            'subject.*' => 'សូមសរសេរប្រធានបទ 3 ដល់ 200 តួ។ (Write a subject of 3 to 200 letters.)',
            'category.*' => 'សូមជ្រើសប្រភេទបញ្ហា។ (Choose the kind of problem.)',
            'message.*' => 'សូមពន្យល់បញ្ហា យ៉ាងតិច 10 តួ។ (Describe the problem, at least 10 letters.)',
            'picture.*' => 'រូបភាពត្រូវមានទំហំមិនលើស 5 MB។ (The picture can be at most 5 MB.)',
        ]);
        $picture = $request->file('picture');
        $kind = $picture ? (StoredFiles::imageType($picture) ?? throw ValidationException::withMessages(['picture' => 'សូមជ្រើសរូបភាព JPG, PNG ឬ WebP។ (Choose a JPG, PNG or WebP picture.)'])) : null;
        StoredFiles::ready();

        $ticket = DB::transaction(function () use ($user, $data, $picture, $kind) {
            $ticket = SupportTicket::create([
                'student_id' => $user->id, 'ticket_code' => 'NEW-'.Str::uuid(), 'student_name' => $user->name, 'student_email' => $user->email,
                'subject' => trim($data['subject']), 'category' => $data['category'], 'priority' => 'medium', 'status' => 'new',
                'message' => trim($data['message']), 'timeline' => [],
            ]);
            $ticket->update(['ticket_code' => sprintf('TK-%s-%04d', now()->format('Y'), $ticket->id), 'evidence_url' => $picture ? Str::random(8) : null]);
            if ($picture) {
                StoredFiles::put("ticket:{$ticket->id}", $picture, $kind);
            }

            return $ticket;
        });
        AdminInboxService::forget();

        return redirect("/student/discussions/tickets?open={$ticket->id}")
            ->with('success', "បានផ្ញើសំណើ {$ticket->ticket_code} ទៅការិយាល័យ។ (Request {$ticket->ticket_code} was sent to the office.)");
    }

    /** The student writes again, or says that the problem is solved. */
    public function reply(Request $request, SupportTicket $ticket)
    {
        abort_unless((int) $ticket->student_id === (int) $request->user()->id, 404);
        $data = $request->validate(['message' => ['required_without:done', 'nullable', 'string', 'max:2000'], 'done' => ['nullable', 'boolean']]);
        $text = trim((string) ($data['message'] ?? '')) ?: null;
        if ($text || ! empty($data['done'])) {
            $this->desk->updateTicket($ticket, $request->user(), $text, empty($data['done']) ? null : 'resolved');
        }

        return back()->with('success', empty($data['done']) ? 'បានផ្ញើសាររបស់អ្នក។ (Your message was sent.)' : 'អរគុណ! សំណើនេះបានបញ្ចប់។ (Thank you! This request is finished.)');
    }

    /** The picture sent with a request: only its student and the office. */
    public function picture(Request $request, int $ticket)
    {
        $row = SupportTicket::findOrFail($ticket);
        $user = $request->user();
        abort_unless((int) $row->student_id === (int) $user->id || ($user->role === 'admin' && \App\Support\FeatureAccess::adminMay($user, 'admin/discussions/tickets')), 404);

        return StoredFiles::picture("ticket:{$row->id}");
    }
}
