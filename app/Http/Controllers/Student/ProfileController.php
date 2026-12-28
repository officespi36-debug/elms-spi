<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\AcademicRecord;
use App\Models\IdCard;
use App\Models\Major;
use App\Models\ProfileChangeRequest;
use App\Models\User;
use App\Services\AccountService;
use App\Services\AdminInboxService;
use App\Services\IdCardService;
use App\Services\ProfileHistoryService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** My Profile: what the student may change, what only the office may change, the student card and the history. */
class ProfileController extends Controller
{
    private const TABS = ['personal', 'official', 'id-card', 'academic', 'history'];

    public function index(Request $request)
    {
        // Old address: password and devices are in Settings now.
        if ($request->query('tab') === 'security') {
            return redirect('/student/settings');
        }
        AccountService::ready();
        $user = $request->user();
        $user->loadMissing(['major.department.faculty', 'academicYear']);
        $name = fn ($row) => $row ? ['km' => $row->name_kh ?: $row->name, 'en' => $row->name] : null;

        return Inertia::render('Student/Profile/Index', [
            'tab' => in_array($request->query('tab'), self::TABS, true) ? $request->query('tab') : 'personal',
            'student' => [
                'name' => (string) $user->name,
                'name_kh' => (string) $user->name_kh,
                'email' => $user->email,
                'phone' => (string) $user->phone,
                'telegram' => (string) $user->telegram_username,
                'gender' => $user->gender ?: '',
                'dob' => $user->dob ? substr((string) $user->dob, 0, 10) : '',
                'bio' => (string) $user->bio,
                'photo' => $user->avatar_url,
                'code' => $user->student_code,
                'class' => $user->class_name,
                'major' => $name($user->major),
                'department' => $name($user->major?->department),
                'faculty' => $name($user->major?->department?->faculty),
                'year' => $user->academicYear?->name,
                'joined' => $user->created_at?->toIso8601String(),
            ],
            'card' => Inertia::defer(fn () => IdCardService::shown($user), 'card'),
            'record' => Inertia::defer(fn () => AcademicRecord::where('user_id', $user->id)->first(['gpa', 'total_credits', 'degree_level', 'study_type']), 'card'),
            'majors' => Inertia::defer(fn () => Major::orderBy('name')->get(['id', 'name', 'name_kh'])->map(fn ($m) => ['id' => $m->id, 'name' => $name($m)]), 'official'),
            'requests' => Inertia::defer(fn () => ProfileChangeRequest::where('user_id', $user->id)->latest('id')->limit(20)->get()->map(fn ($r) => [
                'id' => $r->id, 'field' => $r->field_name, 'from' => AccountService::shown($r->field_name, $r->old_value), 'to' => AccountService::shown($r->field_name, $r->new_value),
                'reason' => $r->reason, 'state' => $r->status, 'answer' => $r->admin_notes, 'at' => $r->created_at?->toIso8601String(), 'decided_at' => $r->reviewed_at?->toIso8601String(),
            ]), 'official'),
            'history' => Inertia::defer(fn () => ProfileHistoryService::rows($user), 'history'),
        ]);
    }

    /** What the student may change without asking. */
    public function update(Request $request)
    {
        $user = $request->user();
        $request->merge(['telegram' => ltrim(trim((string) $request->input('telegram')), '@')]);
        $data = $request->validate([
            'name_kh' => ['nullable', 'string', 'max:120', 'regex:/^[\p{Khmer}\s.\x{200B}\x{200C}\x{200D}]+$/u'],
            'phone' => ['nullable', 'string', 'regex:/^\+?[0-9][0-9 ()-]{7,18}$/'],
            'telegram' => ['nullable', 'string', 'regex:/^[A-Za-z][A-Za-z0-9_]{4,31}$/'],
            'gender' => ['nullable', 'in:male,female,other'],
            'dob' => ['nullable', 'date_format:Y-m-d', 'after:1930-01-01', 'before:-10 years'],
            'bio' => ['nullable', 'string', 'max:500'],
        ], [
            'name_kh.*' => 'សូមសរសេរឈ្មោះជាអក្សរខ្មែរ។ (Write the name in Khmer letters.)',
            'phone.*' => 'លេខទូរស័ព្ទមិនត្រឹមត្រូវ។ ឧទាហរណ៍៖ 012 345 678 (This phone number is not valid. Example: 012 345 678)',
            'telegram.*' => 'ឈ្មោះ Telegram មាន 5 ដល់ 32 តួ៖ អក្សរឡាតាំង លេខ និង _។ (A Telegram name has 5 to 32 letters, numbers or _.)',
            'dob.*' => 'ថ្ងៃខែឆ្នាំកំណើតមិនត្រឹមត្រូវ។ (This date of birth is not valid.)',
            'bio.max' => 'អំពីខ្ញុំ អាចមានច្រើនបំផុត 500 តួ។ (About me can have at most 500 letters.)',
        ]);
        $clean = fn (string $key) => trim((string) ($data[$key] ?? '')) ?: null;
        $user->update([
            'name_kh' => $clean('name_kh'), 'phone' => $clean('phone'), 'telegram_username' => $clean('telegram'),
            'gender' => $clean('gender'), 'dob' => $clean('dob'), 'bio' => $clean('bio'),
        ]);

        return back()->with('success', 'បានរក្សាទុកព័ត៌មានរបស់អ្នក។ (Your information is saved.)');
    }

    /** A correction of an official field goes to the office. */
    public function ask(Request $request, AccountService $account)
    {
        $data = $request->validate([
            'field' => ['required', Rule::in(AccountService::OFFICIAL)],
            'new_value' => ['required', 'string', 'max:120', $request->input('field') === 'student_code' ? 'regex:/^[A-Za-z0-9._\/-]{3,40}$/' : 'min:1'],
            'reason' => ['required', 'string', 'min:5', 'max:500'],
        ], [
            'new_value.required' => 'សូមបំពេញព័ត៌មានត្រឹមត្រូវ។ (Write the right information.)',
            'new_value.regex' => 'លេខនិស្សិតមានតែអក្សរឡាតាំង លេខ និង . _ / -។ (A student ID has only letters, numbers and . _ / -)',
            'new_value.max' => 'វែងពេក៖ ច្រើនបំផុត 120 តួ។ (Too long: at most 120 letters.)',
            'reason.*' => 'សូមសរសេរមូលហេតុ យ៉ាងតិច 5 តួ។ (Write the reason, at least 5 letters.)',
        ]);
        $account->ask($request->user(), $data['field'], $data['new_value'], $data['reason']);

        return back()->with('success', 'បានផ្ញើសំណើទៅការិយាល័យ។ (Your request was sent to the office.)');
    }

    /** The student takes back a request the office has not decided yet. */
    public function withdraw(Request $request, ProfileChangeRequest $asked)
    {
        abort_unless((int) $asked->user_id === (int) $request->user()->id, 404);
        $taken = ProfileChangeRequest::where(['id' => $asked->id, 'status' => 'pending'])->where('field_name', '!=', 'id_card')->delete();
        abort_unless($taken, 409, 'សំណើនេះបានសម្រេចរួចហើយ (This request was already decided)');
        AdminInboxService::forget();

        return back()->with('success', 'បានដកសំណើវិញ។ (The request was taken back.)');
    }

    public function newCode(Request $request)
    {
        IdCardService::newCode($request->user());

        return back()->with('success', 'បានបង្កើតកូដ QR ថ្មី។ កូដចាស់លែងដំណើរការ។ (A new QR code was made. The old one no longer works.)');
    }

    public function lostCard(Request $request)
    {
        IdCardService::lost($request->user());

        return back()->with('success', 'បានបិទកាត ហើយស្នើកាតថ្មីពីការិយាល័យ។ (The card is closed, and the office was asked for a new one.)');
    }

    public function exportHistory(Request $request): StreamedResponse
    {
        $rows = ProfileHistoryService::rows($request->user());

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // so that Excel reads the Khmer letters
            fputcsv($out, ['Date', 'Type', 'Title', 'Title (Khmer)', 'Course', 'Result', 'State']);
            // A cell that starts like a formula is written as text.
            $safe = fn ($text) => preg_match('/^[=+\-@\t]/', (string) $text) ? "'".$text : (string) $text;
            foreach ($rows as $row) {
                fputcsv($out, array_map($safe, [
                    $row['at'] ? \Illuminate\Support\Carbon::parse($row['at'])->timezone('Asia/Phnom_Penh')->format('Y-m-d H:i') : '',
                    $row['kind'], $row['title']['en'], $row['title']['km'], $row['course']['en'] ?? '', $row['note'], $row['state'],
                ]));
            }
            fclose($out);
        }, 'my-history-'.now()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * Public check of a student card, by the code in its QR or by the number printed on it.
     * Shows only the name, the programme and the dates: never the phone, e-mail, birthday or photo.
     */
    public function verifyCard(Request $request, string $token)
    {
        $token = trim($token);
        $card = IdCard::with('user.major')->where('token', $token)->orWhere('card_no', $token)->first();
        $student = $card?->user;
        $state = match (true) {
            ! $student => 'unknown',
            $card->status === 'revoked' => 'lost',
            in_array($student->status, ['banned', 'suspended'], true) || $student->is_active === false => 'closed',
            ! $card->expires_at || $card->expires_at->isPast() => 'expired',
            default => 'valid',
        };
        $response = Inertia::render('Student/Profile/VerifyIdCard', [
            'state' => $state,
            'student' => $state !== 'valid' ? null : [
                'name' => ['km' => $student->name_kh ?: $student->name, 'en' => $student->name],
                'code' => $student->student_code,
                'number' => $card->card_no,
                'major' => $student->major ? ['km' => $student->major->name_kh ?: $student->major->name, 'en' => $student->major->name] : null,
                'issued_at' => $card->issued_at?->toIso8601String(),
                'expires_at' => $card->expires_at?->toIso8601String(),
            ],
            'checked_at' => now()->toIso8601String(),
        ])->toResponse($request);
        $response->headers->set('X-Robots-Tag', 'noindex, nofollow');
        $response->headers->set('Cache-Control', 'no-store');

        return $response;
    }
}
