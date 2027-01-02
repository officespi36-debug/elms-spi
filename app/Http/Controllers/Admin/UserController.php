<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\Department;
use App\Models\Faculty;
use App\Models\Major;
use App\Models\User;
use App\Services\TelegramService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Inertia\Inertia;

class UserController extends Controller
{
    private function getSummaryStats()
    {
        // One query: every further one takes a long way to the production database.
        $rows = User::query()->selectRaw('role, status, COUNT(*) AS n')->groupBy('role', 'status')->toBase()->get();
        $count = fn (?string $role, ?string $status = null) => (int) $rows
            ->filter(fn ($row) => ($role === null || $row->role === $role) && ($status === null || $row->status === $status))->sum('n');

        return [
            'total_users'     => $count(null),
            'total_admins'    => $count('admin'),
            'total_teachers'  => $count('teacher'),
            'total_students'  => $count('student'),
            'total_suspended' => $count(null, 'suspended'),
            'active_admins'   => $count('admin', 'active'),
            'active_teachers' => $count('teacher', 'active'),
            'active_students' => $count('student', 'active'),
        ];
    }

    public function allUsers(Request $request)
    {
        $query = User::with(['major.department.faculty'])->latest();

        if ($request->filled('role')) {
            $query->where('role', $request->role);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        return Inertia::render('Admin/UserManagementModule/AllUsers', [
            'users'        => $query->get(),
            'faculties'    => Faculty::where('is_active', true)->get(),
            'departments'  => Department::where('is_active', true)->get(),
            'majors'       => Major::with(['department.faculty'])->where('is_active', true)->get(),
            'summaryStats' => $this->getSummaryStats(),
            'filters'      => $request->only(['role', 'status', 'search']),
        ]);
    }

    public function administrators()
    {
        $admins = User::where('role', 'admin')
            ->with(['major.department.faculty', 'authLogs' => function ($q) {
                $q->latest()->limit(5);
            }])
            ->latest()
            ->get();

        return Inertia::render('Admin/UserManagementModule/Administrators', [
            'administrators' => $admins,
            'departments'    => Department::where('is_active', true)->get(),
            'summaryStats'   => $this->getSummaryStats(),
        ]);
    }

    public function teachers()
    {
        $teachers = User::where('role', 'teacher')
            ->with(['major.department.faculty', 'courses.enrollments', 'courses.lessons', 'courses.quizzes'])
            ->latest()
            ->get()
            ->map(function ($teacher) {
                $courses = $teacher->courses ?? collect();
                $assignedCount = $courses->count();
                $publishedCount = $courses->where('status', 'published')->count();
                $pendingCount = $courses->whereIn('status', ['pending', 'pending_approval', 'draft'])->count();
                $totalStudents = $courses->sum(fn ($c) => $c->enrollments ? $c->enrollments->count() : 0);

                $teacher->teaching_summary = [
                    'assigned_courses'  => $assignedCount,
                    'published_courses' => $publishedCount,
                    'pending_courses'   => $pendingCount,
                    'total_students'    => $totalStudents,
                ];

                return $teacher;
            });

        return Inertia::render('Admin/UserManagementModule/Teachers', [
            'teachers'     => $teachers,
            'departments'  => Department::where('is_active', true)->get(),
            'majors'       => Major::with(['department.faculty'])->where('is_active', true)->get(),
            'summaryStats' => $this->getSummaryStats(),
        ]);
    }

    public function students()
    {
        $numbers = $this->studentNumbers();
        $students = User::where('role', 'student')
            ->with(['major.department.faculty', 'academicYear'])
            ->latest()
            ->get()
            ->each(fn ($student) => $student->learning_summary = $numbers($student));

        return Inertia::render('Admin/UserManagementModule/Students', [
            'students'      => $students,
            'departments'   => Department::where('is_active', true)->get(),
            'majors'        => Major::with(['department.faculty'])->where('is_active', true)->get(),
            'academicYears' => AcademicYear::orderBy('name', 'desc')->get(),
            'summaryStats'  => $this->getSummaryStats(),
        ]);
    }

    /**
     * The learning numbers of every student, counted as on the student's own Dashboard, in five queries
     * for all students together (the production database is far away).
     */
    private function studentNumbers(): \Closure
    {
        $ofCourse = 'COALESCE(lessons.course_id, modules.course_id)';
        $enrolled = DB::table('enrollments')->join('courses', 'courses.id', '=', 'enrollments.course_id')
            ->whereIn('enrollments.status', ['active', 'completed'])->where('courses.status', 'published')
            ->get(['enrollments.student_id', 'enrollments.course_id', 'courses.major_id'])->groupBy('student_id');
        $lessons = DB::table('lessons')->leftJoin('modules', 'modules.id', '=', 'lessons.module_id')
            ->selectRaw("$ofCourse AS course, COUNT(*) AS n")->groupByRaw($ofCourse)->pluck('n', 'course');
        $done = DB::table('lesson_progress')->join('lessons', 'lessons.id', '=', 'lesson_progress.lesson_id')
            ->leftJoin('modules', 'modules.id', '=', 'lessons.module_id')->whereNotNull('lesson_progress.completed_at')
            ->selectRaw("lesson_progress.user_id, $ofCourse AS course, COUNT(*) AS n")->groupByRaw("lesson_progress.user_id, $ofCourse")
            ->get()->groupBy('user_id')->map(fn ($rows) => $rows->pluck('n', 'course'));
        $assignments = DB::table('quizzes')->leftJoin('assignment_submissions', fn ($join) => $join->on('assignment_submissions.quiz_id', '=', 'quizzes.id')
                ->whereNotIn('assignment_submissions.status', ['draft', 'returned']))
            ->where('quizzes.type', 'assignment')->where(fn ($q) => $q->where('quizzes.status', 'published')->orWhereNull('quizzes.status'))
            ->get(['quizzes.id', 'quizzes.course_id', 'assignment_submissions.user_id'])->groupBy('course_id');
        // Every quiz counts once, with its best result.
        $scores = DB::table('quiz_attempts')->whereNotNull('submitted_at')->whereNotNull('score')
            ->selectRaw('user_id, quiz_id, MAX(score) AS best')->groupBy('user_id', 'quiz_id')->get()->groupBy('user_id');

        return function (User $student) use ($enrolled, $lessons, $done, $assignments, $scores) {
            $courses = $enrolled->get($student->id, collect());
            $percents = $courses->filter(fn ($c) => ($lessons[$c->course_id] ?? 0) > 0)->map(function ($c) use ($student, $lessons, $done) {
                $finished = (int) ($done->get($student->id)[$c->course_id] ?? 0);

                return $finished >= $lessons[$c->course_id] ? 100 : min(99, (int) round($finished / $lessons[$c->course_id] * 100));
            });
            $work = $courses->filter(fn ($c) => empty($student->major_id) || (int) $c->major_id === (int) $student->major_id)
                ->flatMap(fn ($c) => $assignments->get($c->course_id, collect()));
            $best = $scores->get($student->id, collect());

            return [
                'enrolled_courses' => $courses->count(),
                'completed_courses' => $percents->filter(fn ($percent) => $percent === 100)->count(),
                'average_quiz_score' => $best->isEmpty() ? null : (int) round($best->avg('best')),
                'assignments_total' => $work->unique('id')->count(),
                'assignments_done' => $work->where('user_id', $student->id)->unique('id')->count(),
                'overall_progress' => $percents->isEmpty() ? 0 : (int) round($percents->avg()),
            ];
        };
    }

    /** A code nobody has yet; the column accepts each code only once. */
    private function freeCode(string $role): string
    {
        $number = User::withoutGlobalScope('faculty')->where('role', $role)->count();
        do {
            $code = $role === 'student'
                ? 'STU' . date('y') . random_int(1000, 9999)
                : sprintf('%s-%s-%03d', $role === 'teacher' ? 'TEA' : 'ADM', date('Y'), ++$number);
        } while (DB::table('users')->where('student_code', $code)->exists());

        return $code;
    }

    /** The year is chosen by name; its id always follows, so the two never disagree. */
    private function withYear(array $data): array
    {
        if (!empty($data['academic_year'])) {
            $data['academic_year_id'] = AcademicYear::where('name', $data['academic_year'])->value('id');
        } elseif (!empty($data['academic_year_id'])) {
            $data['academic_year'] = AcademicYear::where('id', $data['academic_year_id'])->value('name');
        }

        return $data;
    }

    public function suspendedUsers()
    {
        $suspended = User::where('status', 'suspended')
            ->with(['major.department.faculty'])
            ->latest()
            ->get();

        return Inertia::render('Admin/UserManagementModule/SuspendedUsers', [
            'suspendedUsers' => $suspended,
            'summaryStats'   => $this->getSummaryStats(),
        ]);
    }

    public function importExport()
    {
        return Inertia::render('Admin/UserManagementModule/ImportExport', [
            'summaryStats' => $this->getSummaryStats(),
        ]);
    }

    public function index(Request $request)
    {
        return $this->allUsers($request);
    }

    public function store(Request $request, TelegramService $telegramService)
    {
        $data = $request->validate([
            'name'             => 'required|string|max:255',
            'name_kh'          => 'nullable|string|max:255',
            'email'            => 'required|email|unique:users,email',
            'role'             => 'required|in:admin,teacher,student',
            'password'         => 'nullable|string|min:6',
            'student_code'     => 'nullable|string|max:50|unique:users,student_code',
            'major_id'         => 'nullable|exists:majors,id',
            'academic_year'    => 'nullable|string|max:255',
            'academic_year_id' => 'nullable|exists:academic_years,id',
            'phone'            => 'nullable|string|max:30',
            'gender'           => 'nullable|string|in:male,female,other',
            'dob'              => 'nullable|date',
            'status'           => 'nullable|in:active,inactive,suspended,pending',
            'qualification'    => 'nullable|string|max:255',
            'expertise'        => 'nullable|string|max:255',
            'bio'              => 'nullable|string',
        ]);

        $data = $this->withYear($data);

        $rawPassword = $data['password'] ?? ('Pass@' . rand(10000, 99999));
        $data['password'] = bcrypt($rawPassword);
        $data['status'] = $data['status'] ?? 'active';
        $data['is_active'] = ($data['status'] === 'active');

        if (empty($data['student_code'])) {
            $data['student_code'] = $this->freeCode($data['role']);
        }

        $user = User::create($data);
        $user->load(['major.department.faculty']);

        if ($user->role === 'teacher') {
            $telegramService->notifyTeacherCreated($user, $rawPassword);
        }

        return back()->with('success', "Account created successfully for {$user->name}. Password: {$rawPassword}");
    }

    public function update(Request $request, User $user)
    {
        $data = $request->validate([
            'name'             => 'required|string|max:255',
            'name_kh'          => 'nullable|string|max:255',
            'email'            => 'required|email|unique:users,email,' . $user->id,
            'role'             => 'required|in:admin,teacher,student',
            'password'         => 'nullable|string|min:6',
            'student_code'     => 'nullable|string|max:50|unique:users,student_code,' . $user->id,
            'major_id'         => 'nullable|exists:majors,id',
            'academic_year'    => 'nullable|string|max:255',
            'academic_year_id' => 'nullable|exists:academic_years,id',
            'phone'            => 'nullable|string|max:30',
            'gender'           => 'nullable|string|in:male,female,other',
            'dob'              => 'nullable|date',
            'status'           => 'nullable|in:active,inactive,suspended,pending',
            'qualification'    => 'nullable|string|max:255',
            'expertise'        => 'nullable|string|max:255',
            'bio'              => 'nullable|string',
        ]);

        $data = $this->withYear($data);

        if (!empty($data['password'])) {
            $data['password'] = bcrypt($data['password']);
        } else {
            unset($data['password']);
        }

        if (isset($data['status'])) {
            $data['is_active'] = ($data['status'] === 'active');
        }

        // Check if student changed major with existing enrollments
        $majorWarning = null;
        if ($user->role === 'student' && isset($data['major_id']) && (int)$data['major_id'] !== (int)$user->major_id) {
            $existingEnrollmentsCount = $user->enrollments()->count();
            if ($existingEnrollmentsCount > 0) {
                $oldMajor = $user->major?->name ?? 'Current Major';
                $newMajor = Major::find($data['major_id']);
                $newMajorName = $newMajor?->name ?? 'New Major';
                $majorWarning = "និស្សិតមានការចុះឈ្មោះ Course ចំនួន {$existingEnrollmentsCount} រួចហើយក្នុង {$oldMajor}។ សូមពិនិត្យផ្ទៀងផ្ទាត់ Course Enrollment ដើម្បីកុំឱ្យទិន្នន័យ Academic ខុសជាមួយ Major ថ្មី ({$newMajorName})។";
            }
        }

        $user->update($data);

        if ($majorWarning) {
            return back()->with('success', 'User profile updated successfully.')->with('warning', $majorWarning);
        }

        return back()->with('success', 'User profile updated successfully.');
    }

    public function toggleStatus(User $user)
    {
        // Protected last full-access admin check
        if ($user->role === 'admin' && ($user->status === 'active' || $user->is_active)) {
            $activeAdminsCount = User::where('role', 'admin')
                ->where(function ($q) {
                    $q->where('status', 'active')->orWhere('is_active', true);
                })
                ->count();
            if ($activeAdminsCount <= 1) {
                return back()->with('error', 'មិនអាចផ្អាកគណនី Admin ចុងក្រោយបានទេ! ប្រព័ន្ធត្រូវមាន Admin យ៉ាងហោចណាស់ម្នាក់ដើម្បីគ្រប់គ្រង។ (Cannot disable the last active administrator!)');
            }
        }

        $newStatus = ($user->status === 'active') ? 'inactive' : 'active';
        $user->update([
            'status'    => $newStatus,
            'is_active' => ($newStatus === 'active')
        ]);

        return back()->with('success', "Account '{$user->name}' status set to " . ucfirst($newStatus) . ".");
    }

    public function suspend(User $user, Request $request)
    {
        // Protected last full-access admin check
        if ($user->role === 'admin' && ($user->status === 'active' || $user->is_active)) {
            $activeAdminsCount = User::where('role', 'admin')
                ->where(function ($q) {
                    $q->where('status', 'active')->orWhere('is_active', true);
                })
                ->count();
            if ($activeAdminsCount <= 1) {
                return back()->with('error', 'មិនអាចផ្អាកគណនី Admin ចុងក្រោយបានទេ! ប្រព័ន្ធត្រូវមាន Admin យ៉ាងហោចណាស់ម្នាក់ដើម្បីគ្រប់គ្រង។ (Cannot disable the last active administrator!)');
            }
        }

        $user->update([
            'status'    => 'suspended',
            'is_active' => false,
        ]);

        return back()->with('success', "User '{$user->name}' suspended successfully.");
    }

    public function restore(User $user)
    {
        $user->update([
            'status'    => 'active',
            'is_active' => true,
        ]);

        return back()->with('success', "User '{$user->name}' account restored successfully.");
    }

    public function bulkAction(Request $request)
    {
        $data = $request->validate([
            'ids'    => 'required|array',
            'action' => 'required|in:activate,suspend,delete',
        ]);

        $own = (int) $request->user()->id;
        // Nobody locks themselves out, so at least one administrator always stays.
        $ids = collect($data['ids'])->map(fn ($id) => (int) $id)->when($data['action'] !== 'activate', fn ($ids) => $ids->reject(fn ($id) => $id === $own));
        if ($ids->isEmpty()) {
            return back()->with('error', 'អ្នកមិនអាចផ្អាក ឬលុបគណនីរបស់ខ្លួនឯងបានទេ (You cannot suspend or delete your own account)');
        }

        $users = User::whereIn('id', $ids);
        $count = match ($data['action']) {
            'activate' => $users->update(['status' => 'active', 'is_active' => true]),
            'suspend' => $users->update(['status' => 'suspended', 'is_active' => false]),
            'delete' => $users->delete(),
        };

        return back()->with('success', match ($data['action']) {
            'activate' => "បានបើកគណនី {$count} (Accounts activated: {$count})",
            'suspend' => "បានផ្អាកគណនី {$count} (Accounts suspended: {$count})",
            'delete' => "បានលុបគណនី {$count} (Accounts deleted: {$count})",
        });
    }

    public function destroy(Request $request, User $user)
    {
        if ($user->is($request->user())) {
            return back()->with('error', 'អ្នកមិនអាចលុបគណនីរបស់ខ្លួនឯងបានទេ (You cannot delete your own account)');
        }

        $user->delete();

        return back()->with('success', 'បានលុបគណនីរួចរាល់ (Account deleted)');
    }

    public function updateAvatar(Request $request)
    {
        $request->validate([
            'avatar' => 'required|image|mimes:jpeg,png,jpg,gif,webp|max:5120',
        ]);

        $user = User::findOrFail(auth()->id());

        // Keep the picture in the database: files on the server's disk are lost on every restart.
        if ($request->hasFile('avatar') && \App\Services\AvatarStore::available()) {
            $url = \App\Services\AvatarStore::save($user, $request->file('avatar'));
            if ($url === null) {
                return back()->withErrors(['avatar' => 'Please choose a JPG, PNG, WebP or GIF image.']);
            }
            $user->update(['avatar' => $url]);

            return back()->with('success', 'Avatar updated successfully.');
        }

        if ($request->hasFile('avatar')) {
            $file = $request->file('avatar');
            $ext = $file->getClientOriginalExtension() ?: 'png';
            $filename = 'avatar_' . $user->id . '_' . time() . '.' . $ext;

            $destinationPath = public_path('uploads/avatars');
            if (!is_dir($destinationPath)) {
                @mkdir($destinationPath, 0775, true);
            }

            if (is_dir($destinationPath) && is_writable($destinationPath)) {
                $file->move($destinationPath, $filename);
                $avatarUrl = '/uploads/avatars/' . $filename;
            } else {
                $storedPath = $file->storeAs('avatars', $filename, 'public');
                $avatarUrl = '/storage/' . ltrim($storedPath, '/');
            }

            $user->update(['avatar' => $avatarUrl]);

            return back()->with('success', 'Avatar updated successfully.');
        }

        return back()->with('error', 'No file uploaded.');
    }

    public function updateCurrentProfile(Request $request)
    {
        $user = User::findOrFail(auth()->id());

        $validated = $request->validate([
            'name'    => 'required|string|max:255',
            'name_kh' => 'nullable|string|max:255',
            'email'   => 'required|email|max:255|unique:users,email,' . $user->id,
            'phone'   => 'nullable|string|max:50',
        ]);

        $user->update($validated);

        return back()->with('success', 'Profile updated successfully.');
    }

    public function updateCurrentPassword(Request $request)
    {
        $request->validate([
            'current_password' => 'required|string',
            'password'         => 'required|string|min:6|confirmed',
        ]);

        $user = User::findOrFail(auth()->id());

        if (!Hash::check($request->current_password, $user->password)) {
            return back()->withErrors(['current_password' => 'The current password you entered is incorrect.']);
        }

        $user->update([
            'password' => Hash::make($request->password),
        ]);

        return back()->with('success', 'Password updated successfully.');
    }
}
