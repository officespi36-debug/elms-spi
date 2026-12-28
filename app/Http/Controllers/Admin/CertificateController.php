<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Certificate;
use App\Models\CertificateNomination;
use App\Models\CertificateTemplate;
use App\Models\CertificateVerificationLog;
use App\Services\CertificateAwardService;
use App\Services\CertificateService;
use App\Services\DiscussionDesk;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/** Nominations to decide, the register of certificates, and what was checked against it. */
class CertificateController extends Controller
{
    private const TABS = ['nominations', 'issued', 'checks'];

    public function __construct(private CertificateService $certificates, private CertificateAwardService $awards) {}

    public function index(Request $request, string $section = 'issued'): Response
    {
        $tab = $request->query('tab', $section);
        CertificateAwardService::ready();
        $name = fn ($person) => $person ? ['km' => $person->name_kh ?: $person->name, 'en' => $person->name] : null;

        return Inertia::render('Admin/CertificateModule/Index', [
            'tab' => in_array($tab, self::TABS, true) ? $tab : 'nominations',
            'open' => $request->integer('open') ?: null,
            'nominations' => fn () => CertificateNomination::query()
                ->with(['student:id,name,name_kh,student_code', 'teacher:id,name,name_kh', 'course:id,title,title_kh'])
                ->orderByRaw("case when status = 'pending' then 0 else 1 end")->latest('nominated_at')->limit(300)->get()
                ->filter(fn ($row) => $row->student && $row->course)
                ->map(fn ($row) => [
                    'id' => $row->id, 'student' => $name($row->student), 'code' => $row->student->student_code, 'teacher' => $name($row->teacher),
                    'course' => ['km' => $row->course->title_kh ?: $row->course->title, 'en' => $row->course->title],
                    'score' => $row->score, 'needs' => $row->facts ?? [], 'note' => $row->note, 'status' => $row->status, 'answer' => $row->answer,
                    'at' => $row->nominated_at?->toIso8601String(), 'reviewed_at' => $row->reviewed_at?->toIso8601String(),
                ])->values(),
            'certificates' => fn () => Certificate::with(['student:id,name,name_kh,student_code', 'course:id,title,title_kh,teacher_id', 'course.teacher:id,name'])
                ->latest('issued_at')->latest('id')->limit(1000)->get()
                ->map(fn ($row) => CertificateService::sheet($row) + ['why' => $row->revocation_reason, 'trail' => $row->audit_trail ?? []]),
            'checks' => fn () => CertificateVerificationLog::latest('id')->limit(100)->get()
                ->map(fn ($row) => ['id' => $row->id, 'number' => $row->certificate_number, 'result' => $row->result, 'source' => $row->source, 'at' => $row->created_at?->toIso8601String()]),
        ]);
    }

    public function decide(Request $request, int $nomination): RedirectResponse
    {
        $data = $request->validate([
            'decision' => ['required', Rule::in(['approve', 'reject'])],
            'answer' => ['nullable', 'required_if:decision,reject', 'string', 'max:500'],
        ], ['answer.required_if' => 'សូមសរសេរមូលហេតុ។ (Write the reason.)']);
        $certificate = $this->awards->decide($request->user(), $nomination, $data['decision'] === 'approve', trim((string) ($data['answer'] ?? '')));

        return back()->with('success', $certificate
            ? "បានចេញវិញ្ញាបនបត្រ {$certificate->certificate_number}។ (Certificate {$certificate->certificate_number} issued.)"
            : 'បានបញ្ជូនសំណើត្រឡប់ទៅគ្រូវិញ។ (Sent back to the teacher.)');
    }

    /** Checks a number without leaving this page. */
    public function quickVerify(Request $request): JsonResponse
    {
        $data = $request->validate(['code' => ['required', 'string', 'max:300']]);

        return response()->json(array_diff_key($this->certificates->logVerification($data['code'], $request->ip(), 'admin_tool'), ['certificate' => 1]));
    }

    public function revoke(Request $request, DiscussionDesk $desk, int $id): RedirectResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:250']], ['reason.*' => 'សូមសរសេរមូលហេតុ។ (Write the reason.)']);
        $certificate = Certificate::with(['student', 'course:id,title'])->where('status', '!=', 'revoked')->findOrFail($id);
        $certificate->update([
            'status' => 'revoked', 'revoked_at' => now(), 'revoked_by' => $request->user()->id, 'revocation_reason' => $data['reason'], 'show_reason_publicly' => true,
            'audit_trail' => [...($certificate->audit_trail ?? []), CertificateService::trace('revoked', $request->user(), $data['reason'])],
        ]);
        $this->tell($desk, $certificate, 'វិញ្ញាបនបត្ររបស់អ្នកត្រូវបានដកហូត', 'Your certificate was revoked', ' — '.$data['reason']);

        return back()->with('success', 'បានដកហូតវិញ្ញាបនបត្រ។ (The certificate was revoked.)');
    }

    public function restore(Request $request, DiscussionDesk $desk, int $id): RedirectResponse
    {
        $certificate = Certificate::with(['student', 'course:id,title'])->where('status', 'revoked')->findOrFail($id);
        $certificate->update([
            'status' => 'valid', 'revoked_at' => null, 'revoked_by' => null, 'revocation_reason' => null, 'revocation_note' => null,
            'audit_trail' => [...($certificate->audit_trail ?? []), CertificateService::trace('restored', $request->user())],
        ]);
        $this->tell($desk, $certificate, 'វិញ្ញាបនបត្ររបស់អ្នកមានសុពលភាពវិញ', 'Your certificate is valid again');

        return back()->with('success', 'វិញ្ញាបនបត្រមានសុពលភាពវិញ។ (The certificate is valid again.)');
    }

    private function tell(DiscussionDesk $desk, Certificate $certificate, string $km, string $en, string $more = ''): void
    {
        if ($certificate->student) {
            $desk->tell($certificate->student, $km, $en, $certificate->course?->title.$more, "/student/certificates/my-certificates?open={$certificate->id}");
            CertificateAwardService::forgetStudent((int) $certificate->student_id);
        }
    }

    // ---- Templates

    public function templates(): Response
    {
        return Inertia::render('Admin/CertificateModule/Templates', ['templates' => CertificateTemplate::latest()->get()]);
    }

    public function storeTemplate(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'assigned_type' => 'required|string',
            'assigned_id' => 'nullable|integer',
            'language' => 'required|string',
            'paper_size' => 'required|string',
            'elements' => 'nullable|array',
            'status' => 'required|string',
        ]);

        CertificateTemplate::create($validated);

        return back()->with('success', 'Certificate template saved successfully.');
    }

    public function updateTemplate(Request $request, $id)
    {
        $template = CertificateTemplate::findOrFail($id);
        $template->update($request->only(['name', 'assigned_type', 'assigned_id', 'language', 'paper_size', 'elements', 'status']));

        return back()->with('success', 'Certificate template updated successfully.');
    }

    public function duplicateTemplate($id)
    {
        $template = CertificateTemplate::findOrFail($id);
        $newTemplate = $template->replicate();
        $newTemplate->name = $template->name . ' (Copy)';
        $newTemplate->save();

        return back()->with('success', 'Template duplicated successfully.');
    }
}
