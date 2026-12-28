<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Services\BadgeService;
use App\Services\CertificateAwardService;
use App\Services\CertificateService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Certificates, what is still missing for the next one, badges, and checking a number. */
class CertificateController extends Controller
{
    private const TABS = ['certificates', 'eligibility', 'badges', 'verify'];

    public function __construct(private CertificateService $certificates, private CertificateAwardService $awards) {}

    public function index(Request $request): Response
    {
        $user = $request->user();
        $tab = $request->query('tab');

        return Inertia::render('Student/Certificates/Index', [
            'tab' => in_array($tab, self::TABS, true) ? $tab : 'certificates',
            'open' => $request->integer('open') ?: null,
            'certificates' => fn () => $this->certificates->ofStudent($user),
            // Counted from many tables, so the page opens first and these two follow side by side.
            'courses' => Inertia::defer(fn () => $this->awards->forStudent($user), 'courses'),
            'badges' => Inertia::defer(fn () => BadgeService::of($user), 'badges'),
        ]);
    }

    public function verify(Request $request): JsonResponse
    {
        $data = $request->validate(['code' => ['required', 'string', 'max:300']], ['code.*' => 'សូមសរសេរលេខវិញ្ញាបនបត្រ។ (Write the certificate number.)']);
        $result = $this->certificates->logVerification($data['code'], $request->ip(), 'student_panel');

        return response()->json(array_diff_key($result, ['certificate' => 1]));
    }
}
