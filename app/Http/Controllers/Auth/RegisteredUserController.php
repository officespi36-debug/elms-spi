<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Major;
use App\Models\Setting;
use App\Models\User;
use App\Services\TelegramService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rules;
use Inertia\Inertia;

class RegisteredUserController extends Controller
{
    /**
     * Display the multi-step registration view.
     */
    public function create(Request $request)
    {
        // Remembered for a minute; store() always asks the database.
        $allowRegistration = Cache::remember('settings.allow_registration', 60, fn () => ['value' => Setting::where('key', 'allow_registration')->value('value')])['value'];

        if ($allowRegistration === '0' || $allowRegistration === false) {
            return redirect()->route('login')->withErrors([
                'email' => 'ការចុះឈ្មោះត្រូវបានបិទជាបណ្តោះអាសន្នដោយ Admin (Registration is currently disabled).',
            ]);
        }

        $majors = Major::with(['department.faculty'])
            ->where('is_active', true)
            ->get();

        return Inertia::render('Auth/Register', [
            'majors' => $majors,
            'initialEmail' => (string) $request->query('email', ''),
            'initialRole' => (string) $request->query('role', ''),
        ]);
    }

    /**
     * Handle an incoming multi-step registration request (Student & Teacher).
     */
    public function store(Request $request, TelegramService $telegramService)
    {
        $allowRegistration = Setting::where('key', 'allow_registration')->value('value');

        if ($allowRegistration === '0' || $allowRegistration === false) {
            return back()->withErrors(['email' => 'Registration is currently disabled.']);
        }

        $targetRole = $request->input('role', 'student');

        // ─── TEACHER REGISTRATION ───
        if ($targetRole === 'teacher') {
            $request->validate([
                'name' => 'required|string|max:255',
                'name_kh' => 'nullable|string|max:255',
                'email' => 'required|string|email|max:255|unique:users,email',
                'phone' => 'required|string|max:50',
                'password' => ['required', 'confirmed', Rules\Password::min(8)],
                'major_id' => 'nullable|exists:majors,id',
                'terms' => 'accepted',
            ], [
                'email.unique' => 'អាសយដ្ឋានអ៊ីមែលនេះមានក្នុងប្រព័ន្ធរួចហើយ',
                'password.confirmed' => 'ការបញ្ជាក់ពាក្យសម្ងាត់មិនត្រូវគ្នាទេ',
                'terms.accepted' => 'សូមយល់ព្រមតាមលក្ខខណ្ឌប្រើប្រាស់',
            ]);

            $user = DB::transaction(function () use ($request) {
                return User::create([
                    'name' => $request->name,
                    'name_kh' => $request->name_kh,
                    'email' => $request->email,
                    'phone' => $request->phone,
                    'password' => Hash::make($request->password),
                    'role' => 'teacher',
                    'major_id' => $request->major_id,
                    'qualification' => $request->input('qualification', 'Higher Education Educator'),
                    'expertise' => $request->input('expertise', 'Lecturer / Academic Professor'),
                    'status' => 'active',
                    'is_active' => true,
                ]);
            });

            $user->load(['major.department.faculty']);

            dispatch(function () use ($user) {
                try {
                    app(TelegramService::class)->notifyTeacherCreated($user, '[Self-registered]');
                } catch (\Throwable $e) {
                    Log::warning('Teacher registration Telegram notify failed: ' . $e->getMessage());
                }
            })->afterResponse();

            Auth::login($user);

            return \App\Support\SignedIn::page($user, true);
        }

        // ─── STUDENT REGISTRATION (NO PAYMENT) ───
        $request->validate([
            'name' => 'required|string|max:255',
            'name_kh' => 'nullable|string|max:255',
            'email' => 'required|string|email|max:255|unique:users,email',
            'phone' => 'required|string|max:50',
            'password' => ['required', 'confirmed', Rules\Password::min(8)],
            'major_id' => 'required|exists:majors,id',
            'study_type' => 'nullable|string',
            'terms' => 'accepted',
        ], [
            'email.unique' => 'អាសយដ្ឋានអ៊ីមែលនេះមានក្នុងប្រព័ន្ធរួចហើយ',
            'password.confirmed' => 'ការបញ្ជាក់ពាក្យសម្ងាត់មិនត្រូវគ្នាទេ',
            'major_id.required' => 'សូមជ្រើសរើសជំនាញសិក្សា',
            'terms.accepted' => 'សូមយល់ព្រមតាមលក្ខខណ្ឌប្រើប្រាស់',
        ]);

        // Auto-Generate Student ID (e.g., STU-2026-89421)
        $year = date('Y');
        do {
            $studentCode = 'STU-' . $year . '-' . mt_rand(10000, 99999);
        } while (User::where('student_code', $studentCode)->exists());

        // Create Student Account directly (No payment, 100% free registration)
        $user = DB::transaction(function () use ($request, $studentCode) {
            return User::create([
                'name' => $request->name,
                'name_kh' => $request->name_kh,
                'email' => $request->email,
                'phone' => $request->phone,
                'password' => Hash::make($request->password),
                'role' => 'student',
                'major_id' => $request->major_id,
                'student_code' => $studentCode,
                'study_type' => $request->input('study_type', 'on_campus'),
                'status' => 'active',
                'is_active' => true,
            ]);
        });

        $user->load(['major.department.faculty']);

        // Auto-enroll student into their major's published academic courses (100% Free / Ready)
        try {
            $coursesToEnroll = Course::where('status', 'published')
                ->where('major_id', $user->major_id)
                ->get();

            // The same program can have several majors. Never a course of another program.
            if ($coursesToEnroll->isEmpty() && $program = \App\Support\Programs::ofMajor($user->major)) {
                $coursesToEnroll = Course::where('status', 'published')
                    ->whereIn('major_id', \App\Support\Programs::majorIds($program))
                    ->get();
            }

            foreach ($coursesToEnroll as $course) {
                Enrollment::firstOrCreate([
                    'student_id' => $user->id,
                    'course_id'  => $course->id,
                ], [
                    'semester'    => $course->semester ?: 'Semester 1',
                    'status'      => 'active',
                    'enrolled_at' => now(),
                    'source'      => 'system',
                    'seen_at'     => now(),
                ]);
            }
        } catch (\Throwable $e) {
            Log::warning('Student registration auto-enroll failed: ' . $e->getMessage());
        }

        // Send Telegram Notification asynchronously after HTTP response (Free / Direct)
        dispatch(function () use ($user) {
            try {
                app(TelegramService::class)->notifyNewStudentRegistration($user, [
                    'method' => 'Direct (Free Registration)',
                    'amount' => 0.00,
                    'receipt' => null,
                ]);
            } catch (\Throwable $e) {
                Log::warning('Student registration Telegram notify failed: ' . $e->getMessage());
            }
        })->afterResponse();

        // Auto Login & Redirect to Student Dashboard
        Auth::login($user);

        return \App\Support\SignedIn::page($user, true);
    }
}
