<?php

namespace App\Http\Controllers;

use App\Models\Certificate;
use App\Services\CertificateService;
use App\Support\AdminAccess;
use App\Support\QrCode;
use Barryvdh\DomPDF\Facade\Pdf;
use Inertia\Inertia;

class CertificateController extends Controller
{
    public function __construct(private CertificateService $certificates) {}

    /** The public page anybody can check a certificate on, for example from its QR code. */
    public function verify(?string $code = null)
    {
        $code = trim((string) ($code ?: request()->query('q') ?: request()->query('code')));
        $result = $code === '' ? ['status' => 'idle'] : $this->certificates->logVerification($code, request()->ip(), request()->query('source') === 'qr' ? 'qr_scan' : 'manual_id');

        return Inertia::render('Certificate/Verify', ['code' => $code, 'result' => array_diff_key($result, ['certificate' => 1])]);
    }

    public function download(Certificate $certificate)
    {
        abort_unless(auth()->id() === (int) $certificate->student_id || AdminAccess::can(auth()->user(), 'Issue Certificate'), 403);
        abort_if($certificate->status === 'revoked', 403, 'This certificate has been revoked and cannot be downloaded.');

        $certificate->load(['student:id,name,name_kh,student_code', 'course:id,title,title_kh,teacher_id', 'course.teacher:id,name']);
        $certificate->increment('downloads_count');

        $sheet = CertificateService::sheet($certificate);

        return Pdf::loadView('pdf.certificate', ['sheet' => $sheet, 'qr' => QrCode::cells($sheet['url'].'?source=qr')])
            ->setPaper('a4', 'landscape')->download("Certificate-{$certificate->certificate_number}.pdf");
    }
}
