<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\CertificateController;
use App\Http\Controllers\Student;
use App\Http\Controllers\Teacher;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    if (auth()->check()) {
        $user = auth()->user();
        if ($user->role === 'admin') {
            return redirect()->route('admin.dashboard');
        } elseif ($user->role === 'teacher') {
            return redirect()->route('teacher.dashboard');
        }
        return redirect()->route('student.dashboard');
    }
    return Inertia::render('Auth/Login');
})->name('home');

// ─── Health Check Route (UptimeRobot / Monitoring) ───
Route::get('/health', function () {
    // The connection panel in the student top bar: is the database answering, and how fast?
    if (request()->query('check') === 'database') {
        $started = microtime(true);
        $ready = rescue(fn () => (bool) \Illuminate\Support\Facades\DB::select('select 1'), false);

        return response()->json([
            'status'     => $ready ? 'active' : 'unavailable',
            'databaseMs' => $ready ? (int) round((microtime(true) - $started) * 1000) : null,
        ], $ready ? 200 : 503)->header('Cache-Control', 'no-store');
    }

    if (request()->query('check') === 'student-dashboard') {
        try {
            // Verify read access and required columns, even on an empty database.
            \Illuminate\Support\Facades\DB::table('enrollments as e')
                ->join('courses as c', 'c.id', '=', 'e.course_id')
                ->leftJoin('lesson_progress as lp', 'lp.user_id', '=', 'e.student_id')
                ->whereRaw('1 = 0')
                ->get(['e.status', 'c.status', 'lp.lesson_id', 'lp.percent', 'lp.completed_at']);
            // Every other table and column the numbers on the page come from.
            foreach ([
                'quizzes' => ['id', 'title', 'course_id', 'type', 'status'],
                'assignment_submissions' => ['id', 'user_id', 'quiz_id', 'status', 'score', 'submitted_at'],
                'quiz_attempts' => ['id', 'user_id', 'quiz_id', 'score', 'submitted_at'],
                'deadlines' => ['linked_type', 'linked_id', 'due_at', 'auto_lock'],
                'attendance_records' => ['student_id', 'status'],
                'student_goals' => ['id', 'user_id'],
                'announcements' => ['id', 'is_pinned'],
                'modules' => ['id', 'course_id', 'order'],
                'lessons' => ['id', 'module_id', 'course_id', 'order'],
            ] as $table => $columns) {
                \Illuminate\Support\Facades\DB::table($table)->whereRaw('1 = 0')->get($columns);
            }
        } catch (\Throwable $e) {
            report($e);
            return response()->json(['status' => 'unavailable'], 503)->header('Cache-Control', 'no-store');
        }

        return response()->json(['status' => 'active', 'dashboardDatabase' => 'ready'])
            ->header('Cache-Control', 'no-store');
    }

    return response()->json([
        'status' => 'active',
        'timestamp' => now()->toIso8601String(),
    ], 200);
})->withoutMiddleware('web')->middleware('throttle:120,1'); // no session: that alone took several database round trips

// ─── Decoy Honeypot Trap Routes (Attacker Footprint Logging) ───
Route::match(['get', 'post'], '/admin-login-portal', [\App\Http\Controllers\Security\HoneypotController::class, 'capture']);
Route::match(['get', 'post'], '/security/honeypot', [\App\Http\Controllers\Security\HoneypotController::class, 'capture']);
Route::match(['get', 'post'], '/confidential/{any?}', [\App\Http\Controllers\Security\HoneypotController::class, 'capture'])->where('any', '.*');

// ─── Development Preview for OTP Email (Manus Style) ───
Route::get('/preview/otp-email', function () {
    $user = (object)[
        'name' => 'Kosal Sensok',
        'email' => 'kosalsensok@gmail.com',
    ];
    return view('emails.otp', ['otp' => '550274', 'user' => $user]);
});

// ─── Sitemap XML for Googlebot & Search Engines ───
Route::get('/sitemap.xml', function () {
    $path = public_path('sitemap.xml');
    if (file_exists($path)) {
        return response()->file($path, [
            'Content-Type' => 'application/xml; charset=utf-8',
        ]);
    }
    return response('<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"><url><loc>https://spilms.tech/</loc><lastmod>' . date('Y-m-d') . '</lastmod><changefreq>daily</changefreq><priority>1.0</priority></url></urlset>', 200, [
        'Content-Type' => 'application/xml; charset=utf-8',
    ]);
});

// ─── Robots TXT for Search Engines ───
Route::get('/robots.txt', function () {
    $path = public_path('robots.txt');
    if (file_exists($path)) {
        return response()->file($path, [
            'Content-Type' => 'text/plain; charset=utf-8',
        ]);
    }
    return response("User-agent: *\nAllow: /\nSitemap: https://spilms.tech/sitemap.xml\n", 200, [
        'Content-Type' => 'text/plain; charset=utf-8',
    ]);
});

// ─── Public Certificate & ID Card Verification ───
Route::get('/verify/id/{token}', [Student\ProfileController::class, 'verifyCard'])
    ->middleware('throttle:30,1')
    ->name('id.verify');
// Profile pictures are stored in the database (the server's disk is temporary).
Route::get('/user/{user}/avatar', [\App\Http\Controllers\AvatarController::class, 'show'])
    ->whereNumber('user')
    ->name('user.avatar.show');

Route::get('/verify/{code?}', [CertificateController::class, 'verify']);
Route::get('/certificate/verify/{code?}', [CertificateController::class, 'verify'])->name('certificate.verify');
Route::get('/verify-certificate/{code?}', [CertificateController::class, 'verify'])->name('verify-certificate.public');

// A chat with the AI that a student chose to share.
Route::get('/shared/ai/{token}', [\App\Http\Controllers\AiShareController::class, 'show'])
    ->where('token', '[A-Za-z0-9]{32}')->middleware('throttle:60,1')->name('ai.shared');
Route::get('/shared/ai/{token}/picture/{message}', [\App\Http\Controllers\AiShareController::class, 'picture'])
    ->where('token', '[A-Za-z0-9]{32}')->whereNumber('message')->middleware('throttle:120,1')->name('ai.shared.picture');

// ─── Legal & Google OAuth Compliance (Privacy & Terms) ───
Route::get('/privacy', function () {
    return Inertia::render('Privacy');
})->name('privacy');
Route::get('/privacy-policy', function () {
    return redirect()->route('privacy');
});

Route::get('/terms', function () {
    return Inertia::render('Terms');
})->name('terms');
Route::get('/terms-of-service', function () {
    return redirect()->route('terms');
});

// ─── FR: Authentication Module (ទាំង 3 Roles) ───
require __DIR__ . '/auth.php';

Route::middleware(['auth'])->group(function () {

    Route::get('/ticket-files/{ticket}', [Student\HelpController::class, 'picture'])->whereNumber('ticket')->name('ticket.picture');
    // Profile Avatar Upload
    Route::post('/user/avatar', [Admin\UserController::class, 'updateAvatar'])->name('user.avatar.update');

    // Redirect តាម Role
    Route::get('/dashboard', function () {
        return match (auth()->user()->role) {
            'admin' => redirect()->route('admin.dashboard'),
            'teacher' => redirect()->route('teacher.dashboard'),
            default => redirect()->route('student.dashboard'),
        };
    })->name('dashboard');

    // The first questions of each role, and changing the answers later
    Route::get('/welcome', [\App\Http\Controllers\OnboardingController::class, 'show'])->name('welcome');
    Route::post('/welcome', [\App\Http\Controllers\OnboardingController::class, 'store'])->middleware('throttle:20,1')->name('welcome.store');
    Route::get('/welcome/ready', [\App\Http\Controllers\OnboardingController::class, 'ready'])->name('welcome.ready');
    Route::post('/welcome/plan', [\App\Http\Controllers\OnboardingController::class, 'arrange'])->middleware('throttle:6,1')->name('welcome.plan');
    Route::post('/welcome/later', [\App\Http\Controllers\OnboardingController::class, 'later'])->middleware('throttle:20,1')->name('welcome.later');

    // Certificate Download
    Route::get('/certificate/download/{certificate}', [CertificateController::class, 'download'])->name('certificate.download');

    // Dashboard Direct API Endpoints
    Route::get('/api/student/dashboard', [Student\DashboardController::class, 'apiStats'])
        ->middleware('role:student')
        ->name('api.student.dashboard');
    Route::middleware('role:student')->prefix('api/student/courses')->group(function () {
        Route::get('/browse', [Student\BrowseController::class, 'apiBrowse'])->name('api.student.courses.browse');
        Route::get('/{course}/preview', [Student\BrowseController::class, 'apiPreview'])->name('api.student.courses.preview');
        Route::post('/{course}/enroll', [Student\BrowseController::class, 'apiEnroll'])->name('api.student.courses.enroll');
    });
    Route::middleware('role:student')->prefix('api/student')->name('api.student.')->group(function () {
        Route::get('/courses/{course}/progress', [Student\CourseController::class, 'courseProgress'])->name('courses.progress');
        Route::post('/lessons/{lesson}/progress', [Student\CourseController::class, 'saveProgress'])->middleware('throttle:120,1')->name('lessons.progress');
        Route::post('/lessons/{lesson}/complete', [Student\CourseController::class, 'completeLesson'])->middleware('throttle:30,1')->name('lessons.complete');
    });
    Route::middleware('role:student')->prefix('api/student/learning-time')->name('api.student.learning-time.')->group(function () {
        Route::get('/overview', [Student\LearningTimeController::class, 'overview'])->name('overview');
        Route::get('/breakdown', [Student\LearningTimeController::class, 'breakdown'])->name('breakdown');
        Route::get('/daily', [Student\LearningTimeController::class, 'daily'])->name('daily');
        Route::get('/calendar', [Student\LearningTimeController::class, 'calendar'])->name('calendar');
        Route::get('/courses', [Student\LearningTimeController::class, 'courses'])->name('courses');
        Route::get('/insights', [Student\LearningTimeController::class, 'insights'])->name('insights');
        Route::get('/activities', [Student\LearningTimeController::class, 'activities'])->name('activities');
        Route::post('/start', [Student\LearningTimeController::class, 'start'])->middleware('throttle:30,1')->name('start');
        Route::post('/heartbeat', [Student\LearningTimeController::class, 'heartbeat'])->middleware('throttle:30,1')->name('heartbeat');
        Route::post('/pause', [Student\LearningTimeController::class, 'pause'])->middleware('throttle:30,1')->name('pause');
        Route::post('/stop', [Student\LearningTimeController::class, 'stop'])->middleware('throttle:30,1')->name('stop');
    });
    Route::middleware(['role:admin', 'admin.guard'])->prefix('api/admin/dashboard')->group(function () {
        Route::get('/summary', [Admin\DashboardController::class, 'apiSummary']);
        Route::get('/kpis', [Admin\DashboardController::class, 'apiKpis']);
        Route::get('/enrollment-chart', [Admin\DashboardController::class, 'apiEnrollmentChart']);
        Route::get('/payment-overview', [Admin\DashboardController::class, 'apiPaymentOverview']);
        Route::get('/students-by-major', [Admin\DashboardController::class, 'apiStudentsByMajor']);
        Route::get('/recent-activities', [Admin\DashboardController::class, 'apiRecentActivities']);
        Route::get('/system-status', [Admin\DashboardController::class, 'apiSystemStatus']);
        Route::get('/alerts', [Admin\DashboardController::class, 'apiAlerts']);
        Route::get('/top-courses', [Admin\DashboardController::class, 'apiTopCourses']);
        Route::get('/global-search', [Admin\DashboardController::class, 'apiGlobalSearch']);
    });

    // Quizzes, assignments and marking: the same work for a teacher and for an administrator (App\Support\StaffArea).
    $assessment = function () {
        Route::post('courses/{course}/quizzes', [Teacher\QuizController::class, 'store'])->name('courses.quizzes.store');
        Route::get('quizzes/{quiz}', [Teacher\QuizController::class, 'show'])->name('quizzes.show');
        Route::put('quizzes/{quiz}', [Teacher\QuizController::class, 'update'])->name('quizzes.update');
        Route::delete('quizzes/{quiz}', [Teacher\QuizController::class, 'destroy'])->name('quizzes.destroy');
        Route::patch('quizzes/{quiz}/status', [Teacher\QuizController::class, 'status'])->name('quizzes.status');
        Route::post('quizzes/{quiz}/publish-results', [Teacher\QuizController::class, 'publishResults'])->name('quizzes.publish-results');
        Route::post('quizzes/{quiz}/copy', [Teacher\QuizController::class, 'copy'])->name('quizzes.copy');
        Route::post('quizzes/{quiz}/allow-retake', [Teacher\QuizController::class, 'allowRetake'])->name('quizzes.allow-retake');
        Route::get('quizzes/{quiz}/questions', [Teacher\QuestionController::class, 'index'])->name('quizzes.questions.index');
        Route::post('quizzes/{quiz}/questions', [Teacher\QuestionController::class, 'store'])->name('quizzes.questions.store');
        Route::post('quizzes/{quiz}/questions/several', [Teacher\QuestionController::class, 'storeMany'])->name('quizzes.questions.several');
        Route::put('questions/{question}', [Teacher\QuestionController::class, 'update'])->name('questions.update');
        Route::delete('questions/{question}', [Teacher\QuestionController::class, 'destroy'])->name('questions.destroy');
        Route::get('quiz-attempts', [Teacher\QuizController::class, 'results'])->name('quiz-attempts.index');
        Route::get('quiz-attempts/{attempt}', [Teacher\QuizController::class, 'review'])->name('quiz-attempts.show');
        Route::patch('quiz-attempts/{attempt}', [Teacher\QuizController::class, 'mark'])->name('quiz-attempts.mark');
        Route::post('courses/{course}/assignments', [Teacher\AssignmentController::class, 'store'])->name('courses.assignments.store');
        Route::post('assignments/{quiz}', [Teacher\AssignmentController::class, 'update'])->name('assignments.update');
        Route::delete('assignments/{quiz}', [Teacher\AssignmentController::class, 'destroy'])->name('assignments.destroy');
        Route::get('assignments/{quiz}/brief', [Teacher\AssignmentController::class, 'brief'])->name('assignments.brief');
        Route::get('assignments/{quiz}/submissions', [Teacher\AssignmentController::class, 'submissions'])->name('assignments.submissions');
        Route::patch('submissions/{submission}/grade', [Teacher\AssignmentController::class, 'grade'])->name('submissions.grade');
        Route::get('courses/{course}/quiz-results/export', [Teacher\QuizController::class, 'export'])->name('courses.quiz-results.export');
        Route::get('quiz-results/export', [Teacher\QuizController::class, 'export'])->name('quiz-results.export');
    };

    // ─── ADMIN (FR: A5 Admin column) ───
    Route::middleware(['role:admin', 'admin.guard'])->prefix('admin')->name('admin.')->group(function () use ($assessment) {
        Route::get('/dashboard', [Admin\DashboardController::class, 'index'])->middleware('first.questions:admin')->name('dashboard');

        // Admin Dashboard API Endpoints
        Route::get('/api/summary', [Admin\DashboardController::class, 'apiSummary']);
        Route::get('/api/kpis', [Admin\DashboardController::class, 'apiKpis']);
        Route::get('/api/enrollment-chart', [Admin\DashboardController::class, 'apiEnrollmentChart']);
        Route::get('/api/payment-overview', [Admin\DashboardController::class, 'apiPaymentOverview']);
        Route::get('/api/students-by-major', [Admin\DashboardController::class, 'apiStudentsByMajor']);
        Route::get('/api/recent-activities', [Admin\DashboardController::class, 'apiRecentActivities']);
        Route::get('/api/system-status', [Admin\DashboardController::class, 'apiSystemStatus']);
        Route::get('/api/alerts', [Admin\DashboardController::class, 'apiAlerts']);
        Route::get('/api/top-courses', [Admin\DashboardController::class, 'apiTopCourses']);
        Route::get('/api/global-search', [Admin\DashboardController::class, 'apiGlobalSearch'])->name('api.global-search');

        // Dashboard Live Quick Actions
        Route::post('/dashboard/approve-courses', [Admin\DashboardController::class, 'approveCourses'])->name('dashboard.approve-courses');
        Route::post('/dashboard/verify-teachers', [Admin\DashboardController::class, 'verifyTeachers'])->name('dashboard.verify-teachers');
        Route::post('/dashboard/intervene-at-risk', [Admin\DashboardController::class, 'interveneAtRisk'])->name('dashboard.intervene-at-risk');
        Route::post('/dashboard/broadcast-announcement', [Admin\DashboardController::class, 'broadcastAnnouncement'])->name('dashboard.broadcast-announcement');
        Route::get('/dashboard/export-report', [Admin\DashboardController::class, 'exportReport'])->name('dashboard.export-report');
        Route::redirect('users/create', '/admin/users'); // users are added in a window on that page
        Route::resource('users', Admin\UserController::class)->except(['create', 'edit', 'show']);
        Route::get('user-management', [Admin\UserController::class, 'allUsers'])->name('user-management.all');
        Route::get('user-management/all', [Admin\UserController::class, 'allUsers']);
        Route::get('user-management/administrators', [Admin\UserController::class, 'administrators'])->name('user-management.administrators');
        Route::get('user-management/teachers', [Admin\UserController::class, 'teachers'])->name('user-management.teachers');
        Route::get('user-management/students', [Admin\UserController::class, 'students'])->name('user-management.students');
        Route::get('user-management/suspended', [Admin\UserController::class, 'suspendedUsers'])->name('user-management.suspended');
        Route::get('user-management/requests', [Admin\AccountRequestController::class, 'index'])->name('user-management.requests');
        Route::post('user-management/requests/{asked}', [Admin\AccountRequestController::class, 'decide'])->name('user-management.requests.decide');
        Route::get('user-management/import-export', [Admin\UserController::class, 'importExport'])->name('user-management.import-export');

        Route::post('user-management/suspend/{user}', [Admin\UserController::class, 'suspend'])->name('user-management.suspend');
        Route::post('user-management/restore/{user}', [Admin\UserController::class, 'restore'])->name('user-management.restore');
        Route::post('user-management/toggle-status/{user}', [Admin\UserController::class, 'toggleStatus'])->name('user-management.toggle-status');

        // Admin Personal Profile Management
        Route::post('profile/update', [Admin\UserController::class, 'updateCurrentProfile'])->name('profile.update');
        Route::post('profile/password', [Admin\UserController::class, 'updateCurrentPassword'])->name('profile.password');

        // ─── Academic Structure Module ───
        Route::get('academic-structure/faculties', [Admin\AcademicStructureController::class, 'faculties'])->name('academic-structure.faculties');
        Route::post('academic-structure/faculties', [Admin\AcademicStructureController::class, 'storeFaculty'])->name('academic-structure.faculties.store');
        Route::put('academic-structure/faculties/{faculty}', [Admin\AcademicStructureController::class, 'updateFaculty'])->name('academic-structure.faculties.update');
        Route::delete('academic-structure/faculties/{faculty}', [Admin\AcademicStructureController::class, 'destroyFaculty'])->name('academic-structure.faculties.destroy');

        Route::get('academic-structure/departments', [Admin\AcademicStructureController::class, 'departments'])->name('academic-structure.departments');
        Route::post('academic-structure/departments', [Admin\AcademicStructureController::class, 'storeDepartment'])->name('academic-structure.departments.store');
        Route::put('academic-structure/departments/{department}', [Admin\AcademicStructureController::class, 'updateDepartment'])->name('academic-structure.departments.update');
        Route::delete('academic-structure/departments/{department}', [Admin\AcademicStructureController::class, 'destroyDepartment'])->name('academic-structure.departments.destroy');

        Route::get('academic-structure/majors', [Admin\AcademicStructureController::class, 'majors'])->name('academic-structure.majors');
        Route::post('academic-structure/majors', [Admin\AcademicStructureController::class, 'storeMajor'])->name('academic-structure.majors.store');
        Route::put('academic-structure/majors/{major}', [Admin\AcademicStructureController::class, 'updateMajor'])->name('academic-structure.majors.update');
        Route::delete('academic-structure/majors/{major}', [Admin\AcademicStructureController::class, 'destroyMajor'])->name('academic-structure.majors.destroy');

        Route::get('academic-structure/subjects', [Admin\CourseModuleController::class, 'subjects'])->name('academic-structure.subjects');
        Route::post('academic-structure/subjects/store', [Admin\CourseModuleController::class, 'storeSubject'])->name('academic-structure.subjects.store');
        Route::put('academic-structure/subjects/update/{id}', [Admin\CourseModuleController::class, 'updateSubject'])->name('academic-structure.subjects.update');
        Route::delete('academic-structure/subjects/destroy/{id}', [Admin\CourseModuleController::class, 'destroySubject'])->name('academic-structure.subjects.destroy');

        Route::get('academic-structure/academic-years', [Admin\AcademicStructureController::class, 'academicYears'])->name('academic-structure.academic-years');
        Route::post('academic-structure/academic-years', [Admin\AcademicStructureController::class, 'storeAcademicYear'])->name('academic-structure.academic-years.store');
        Route::put('academic-structure/academic-years/{academicYear}', [Admin\AcademicStructureController::class, 'updateAcademicYear'])->name('academic-structure.academic-years.update');
        Route::delete('academic-structure/academic-years/{academicYear}', [Admin\AcademicStructureController::class, 'destroyAcademicYear'])->name('academic-structure.academic-years.destroy');
        Route::post('academic-structure/academic-years/{academicYear}/set-active', [Admin\AcademicStructureController::class, 'setActiveAcademicYear'])->name('academic-structure.academic-years.set-active');

        Route::get('academic-structure/semesters', [Admin\AcademicStructureController::class, 'semesters'])->name('academic-structure.semesters');
        Route::post('academic-structure/semesters', [Admin\AcademicStructureController::class, 'storeSemester'])->name('academic-structure.semesters.store');
        Route::put('academic-structure/semesters/{semester}', [Admin\AcademicStructureController::class, 'updateSemester'])->name('academic-structure.semesters.update');
        Route::delete('academic-structure/semesters/{semester}', [Admin\AcademicStructureController::class, 'destroySemester'])->name('academic-structure.semesters.destroy');
        Route::post('academic-structure/semesters/{semester}/set-active', [Admin\AcademicStructureController::class, 'setActiveSemester'])->name('academic-structure.semesters.set-active');

        Route::get('faculties', [Admin\AcademicStructureController::class, 'faculties'])->name('faculties.index');
        Route::get('departments', [Admin\AcademicStructureController::class, 'departments'])->name('departments.index');
        // Course & Subject Management Module (Modular routes)
        Route::get('programs', [Admin\ProgramController::class, 'index'])->name('programs');
        Route::post('programs', [Admin\ProgramController::class, 'setup'])->name('programs.setup');
        Route::put('programs/teachers/{teacher}', [Admin\ProgramController::class, 'teacher'])->name('programs.teacher');
        Route::put('programs/questions/{role}/{key}', [Admin\ProgramController::class, 'question'])->name('programs.question');
        Route::get('course-module/all', [Admin\CourseModuleController::class, 'allCourses'])->name('course-module.all');
        Route::get('course-module/approval', [Admin\CourseModuleController::class, 'courseApproval'])->name('course-module.approval');
        Route::get('course-module/subjects', [Admin\CourseModuleController::class, 'subjects'])->name('course-module.subjects');
        Route::get('course-module/teacher-assignments', [Admin\CourseModuleController::class, 'teacherAssignments'])->name('course-module.teacher-assignments');
        Route::get('course-module/teacher-led', [Admin\CourseModuleController::class, 'teacherLed'])->name('course-module.teacher-led');
        Route::get('course-module/self-study', [Admin\CourseModuleController::class, 'selfStudy'])->name('course-module.self-study');
        Route::get('course-module/free', [Admin\CourseModuleController::class, 'freeCourses'])->name('course-module.free');
        Route::get('course-module/paid', [Admin\CourseModuleController::class, 'paidCourses'])->name('course-module.paid');
        Route::post('course-module/store', [Admin\CourseModuleController::class, 'storeCourse'])->name('course-module.store');
        Route::put('course-module/update/{id}', [Admin\CourseModuleController::class, 'updateCourse'])->name('course-module.update');
        Route::post('course-module/approve/{id}', [Admin\CourseModuleController::class, 'approveCourse'])->name('course-module.approve');
        Route::post('course-module/reject/{id}', [Admin\CourseModuleController::class, 'rejectCourse'])->name('course-module.reject');
        Route::delete('course-module/destroy/{id}', [Admin\CourseModuleController::class, 'destroyCourse'])->name('course-module.destroy');

        Route::post('course-module/subjects/store', [Admin\CourseModuleController::class, 'storeSubject'])->name('course-module.subjects.store');
        Route::put('course-module/subjects/update/{id}', [Admin\CourseModuleController::class, 'updateSubject'])->name('course-module.subjects.update');
        Route::delete('course-module/subjects/destroy/{id}', [Admin\CourseModuleController::class, 'destroySubject'])->name('course-module.subjects.destroy');

        Route::post('course-module/assignments/store', [Admin\CourseModuleController::class, 'storeAssignment'])->name('course-module.assignments.store');
        Route::put('course-module/assignments/update/{id}', [Admin\CourseModuleController::class, 'updateAssignment'])->name('course-module.assignments.update');
        Route::delete('course-module/assignments/destroy/{id}', [Admin\CourseModuleController::class, 'destroyAssignment'])->name('course-module.assignments.destroy');

        // Enrollment Management Module
        Route::get('enrollment/majors', [Admin\EnrollmentController::class, 'majorEnrollments'])->name('enrollment.majors');
        Route::get('enrollment/courses', [Admin\EnrollmentController::class, 'courseEnrollments'])->name('enrollment.courses');
        Route::get('enrollment/single', [Admin\EnrollmentController::class, 'singleEnrollment'])->name('enrollment.single');
        Route::get('enrollment/bulk', [Admin\EnrollmentController::class, 'bulkEnrollment'])->name('enrollment.bulk');
        Route::get('enrollment/history', [Admin\EnrollmentController::class, 'enrollmentHistory'])->name('enrollment.history');

        Route::post('enrollment/majors/store', [Admin\EnrollmentController::class, 'storeMajorEnrollment'])->name('enrollment.majors.store');
        Route::put('enrollment/majors/transfer/{id}', [Admin\EnrollmentController::class, 'transferMajor'])->name('enrollment.majors.transfer');
        Route::delete('enrollment/majors/withdraw/{id}', [Admin\EnrollmentController::class, 'withdrawMajor'])->name('enrollment.majors.withdraw');

        Route::post('enrollment/courses/store', [Admin\EnrollmentController::class, 'storeCourseEnrollment'])->name('enrollment.courses.store');
        Route::put('enrollment/courses/update-status/{id}', [Admin\EnrollmentController::class, 'updateStatus'])->name('enrollment.courses.update-status');
        Route::put('enrollment/courses/toggle-access/{id}', [Admin\EnrollmentController::class, 'toggleAccess'])->name('enrollment.courses.toggle-access');
        Route::put('enrollment/courses/verify-payment/{id}', [Admin\EnrollmentController::class, 'verifyPayment'])->name('enrollment.courses.verify-payment');
        Route::delete('enrollment/courses/remove/{id}', [Admin\EnrollmentController::class, 'removeCourseEnrollment'])->name('enrollment.courses.remove');

        Route::post('enrollment/single/store', [Admin\EnrollmentController::class, 'storeSingleEnrollment'])->name('enrollment.single.store');
        Route::post('enrollment/history/reverse/{id}', [Admin\EnrollmentController::class, 'reverseHistoryAction'])->name('enrollment.history.reverse');

        Route::get('courses', [Admin\CourseModuleController::class, 'allCourses'])->name('courses.index');
        Route::get('subjects', [Admin\CourseModuleController::class, 'subjects'])->name('subjects.index');
        Route::get('payments', [Admin\PaymentController::class, 'index'])->name('payments.index');
        Route::post('payments/{payment}/verify', [Admin\PaymentController::class, 'verify'])->name('payments.verify');
        Route::post('payments/{payment}/reject', [Admin\PaymentController::class, 'reject'])->name('payments.reject');
        Route::get('reports', [Admin\ReportController::class, 'index'])->name('reports');
        Route::get('reports/export-csv', [Admin\ReportController::class, 'exportCsv'])->name('reports.export-csv');
        Route::get('reports/export-pdf', [Admin\ReportController::class, 'exportPdf'])->name('reports.export-pdf');
        Route::get('reports/financials', [Admin\ReportController::class, 'exportFinancials'])->name('reports.financials');
        Route::get('reports/enrollments', function () {
            return redirect()->route('admin.enrollment.courses');
        })->name('reports.enrollments');
        Route::get('settings', [Admin\SettingController::class, 'index'])->name('settings');
        Route::post('settings', [Admin\SettingController::class, 'update'])->name('settings.update');
        Route::post('settings/test-smtp', [Admin\SettingController::class, 'testSmtp'])->name('settings.test-smtp');
        Route::post('settings/test-s3', [Admin\SettingController::class, 'testS3'])->name('settings.test-s3');
        Route::post('settings/test-aba', [Admin\SettingController::class, 'testAba'])->name('settings.test-aba');
        Route::post('settings/test-reverb', [Admin\SettingController::class, 'testReverb'])->name('settings.test-reverb');
        Route::post('settings/purge-cdn', [Admin\SettingController::class, 'purgeCdn'])->name('settings.purge-cdn');
        Route::post('settings/run-backup', [Admin\SettingController::class, 'runBackup'])->name('settings.run-backup');
        Route::post('settings/restore-backup', [Admin\SettingController::class, 'restoreBackup'])->name('settings.restore-backup');
        Route::post('settings/clear-logs', [Admin\SettingController::class, 'clearLogs'])->name('settings.clear-logs');

        // Authentication Module (Modular routes)
        Route::get('auth-logs', [Admin\AuthLogController::class, 'index'])->name('auth-logs');
        Route::get('auth/roles', [Admin\AuthLogController::class, 'rolesPermissions'])->name('auth.roles');
        Route::get('auth/sessions', [Admin\AuthLogController::class, 'activeSessions'])->name('auth.sessions');
        Route::get('auth/history', [Admin\AuthLogController::class, 'loginHistory'])->name('auth.history');
        Route::get('auth/failed', [Admin\AuthLogController::class, 'failedAttempts'])->name('auth.failed');
        Route::get('auth/policies', [Admin\AuthLogController::class, 'securityPolicies'])->name('auth.policies');
        Route::get('auth/cyber-security', [Admin\AuthLogController::class, 'cyberSecurity'])->name('auth.cyber-security');
        Route::get('auth/audit', [Admin\AuthLogController::class, 'cyberSecurity'])->name('auth.audit');

        Route::post('auth-logs/ban-telegram-user', [Admin\AuthLogController::class, 'banTelegramUser'])->name('auth-logs.ban-telegram-user');
        Route::post('auth-logs/clear-forensics', [Admin\AuthLogController::class, 'clearForensics'])->name('auth-logs.clear-forensics');
        Route::post('auth-logs/simulate-alert', [Admin\AuthLogController::class, 'simulateAlert'])->name('auth-logs.simulate-alert');
        Route::post('auth-logs/emergency-settings', [Admin\AuthLogController::class, 'updateEmergencySettings'])->name('auth-logs.emergency-settings');
        Route::post('auth-logs/test-emergency-call', [Admin\AuthLogController::class, 'testEmergencyCall'])->name('auth-logs.test-emergency-call');
        Route::post('auth-logs/test-emergency-sms', [Admin\AuthLogController::class, 'testEmergencySms'])->name('auth-logs.test-emergency-sms');

        Route::post('auth-logs/revoke/{id}', [Admin\AuthLogController::class, 'revokeSession'])->name('auth-logs.revoke');
        Route::post('auth-logs/revoke-all', [Admin\AuthLogController::class, 'revokeAllSessions'])->name('auth-logs.revoke-all');
        Route::post('auth-logs/unlock/{user}', [Admin\AuthLogController::class, 'unlockUser'])->name('auth-logs.unlock');
        Route::post('auth-logs/unlock-all', [Admin\AuthLogController::class, 'unlockAllUsers'])->name('auth-logs.unlock-all');
        Route::post('auth-logs/block-ip', [Admin\AuthLogController::class, 'blockIp'])->name('auth-logs.block-ip');
        Route::post('auth-logs/policies', [Admin\AuthLogController::class, 'updatePolicies'])->name('auth-logs.policies');
        Route::post('auth-logs/permissions', [Admin\AuthLogController::class, 'updatePermissions'])->name('auth-logs.permissions');
        Route::post('auth-logs/roles/create', [Admin\AuthLogController::class, 'createRole'])->name('auth-logs.roles.create');
        Route::post('auth-logs/roles/delete', [Admin\AuthLogController::class, 'deleteRole'])->name('auth-logs.roles.delete');
        Route::post('auth-logs/roles/update', [Admin\AuthLogController::class, 'updateRole'])->name('auth-logs.roles.update');
        Route::post('auth-logs/admin-access', [Admin\AuthLogController::class, 'updateAdminAccess'])->name('auth-logs.admin-access');
        Route::post('auth-logs/unblock-ip', [Admin\AuthLogController::class, 'unblockIp'])->name('auth-logs.unblock-ip');
        Route::post('auth-logs/clear-logs', [Admin\AuthLogController::class, 'clearLogs'])->name('auth-logs.clear-logs');
        Route::post('auth-logs/ban-all-suspicious', [Admin\AuthLogController::class, 'banAllSuspicious'])->name('auth-logs.ban-all-suspicious');
        // The Digital Library. "content" is its older address.
        Route::get('content', [Admin\LibraryController::class, 'index'])->name('content');
        Route::redirect('content-delivery', '/admin/content')->name('content-delivery');
        Route::post('content', [Admin\LibraryController::class, 'store'])->name('content.store');
        Route::post('content/{item}', [Admin\LibraryController::class, 'update'])->whereNumber('item')->name('content.update'); // POST: it carries files
        Route::post('content/open-books/{key}', [Admin\LibraryController::class, 'openBook'])->name('content.open-book');
        Route::delete('content/{item}', [Admin\LibraryController::class, 'destroy'])->whereNumber('item')->name('content.destroy');
        Route::get('content/{item}/file', [Admin\LibraryController::class, 'file'])->whereNumber('item')->name('content.file');
        Route::get('content/{item}/cover', [Admin\LibraryController::class, 'cover'])->whereNumber('item')->name('content.cover');
        Route::get('quizzes', [Teacher\QuizController::class, 'index'])->name('quizzes');
        // Under admin/quizzes, so that its permission covers them.
        Route::prefix('quizzes/manage')->name('assessment.')->group(function () use ($assessment) {
            $assessment();
            Route::post('ai/generate-quiz', [Teacher\CourseController::class, 'aiGenerateQuiz'])->name('ai.generate-quiz');
        });
        Route::get('progress', [Admin\ProgressController::class, 'index'])->name('progress');
        Route::get('ai-rules', [Admin\AiRuleController::class, 'index'])->name('ai-rules');
        Route::post('ai-rules/update', [Admin\AiRuleController::class, 'update'])->name('ai-rules.update');
        Route::post('ai-rules/evaluate', [Admin\AiRuleController::class, 'evaluateRules'])->name('ai-rules.evaluate');
        Route::get('certificates', [Admin\CertificateController::class, 'index'])->defaults('section', 'nominations')->name('certificates');
        Route::get('certificates/issue', [Admin\CertificateController::class, 'index'])->defaults('section', 'nominations')->name('certificates.issue');
        Route::get('certificates/issued', [Admin\CertificateController::class, 'index'])->defaults('section', 'issued')->name('certificates.issued');
        Route::get('certificates/verify', [Admin\CertificateController::class, 'index'])->defaults('section', 'checks')->name('certificates.verify');
        Route::redirect('certificates/revoked', '/admin/certificates/issued')->name('certificates.revoked');
        Route::post('certificates/nominations/{nomination}', [Admin\CertificateController::class, 'decide'])->whereNumber('nomination')->name('certificates.decide');
        Route::post('certificates/quick-verify', [Admin\CertificateController::class, 'quickVerify'])->name('certificates.quick-verify');
        Route::post('certificates/revoke/{id}', [Admin\CertificateController::class, 'revoke'])->whereNumber('id')->name('certificates.revoke');
        Route::post('certificates/restore/{id}', [Admin\CertificateController::class, 'restore'])->whereNumber('id')->name('certificates.restore');
        Route::get('certificates/templates', [Admin\CertificateController::class, 'templates'])->name('certificates.templates');
        Route::post('certificates/template', [Admin\CertificateController::class, 'storeTemplate'])->name('certificates.template.store');
        Route::put('certificates/template/{id}', [Admin\CertificateController::class, 'updateTemplate'])->name('certificates.template.update');
        Route::post('certificates/template/{id}/duplicate', [Admin\CertificateController::class, 'duplicateTemplate'])->name('certificates.template.duplicate');
        Route::get('notifications', [Admin\NotificationController::class, 'notifications'])->name('notifications');
        Route::get('notifications/announcements', [Admin\NotificationController::class, 'announcements'])->name('notifications.announcements');
        Route::get('notifications/push', [Admin\NotificationController::class, 'push'])->name('notifications.push');
        Route::get('notifications/history', [Admin\NotificationController::class, 'notifications'])->name('notifications.history');
        Route::post('notifications/announcement', [Admin\NotificationController::class, 'storeAnnouncement'])->name('notifications.announcement.store');
        Route::put('notifications/announcement/{announcement}', [Admin\NotificationController::class, 'updateAnnouncement'])->name('notifications.announcement.update');
        Route::delete('notifications/announcement/{announcement}', [Admin\NotificationController::class, 'destroyAnnouncement'])->name('notifications.announcement.destroy');
        Route::post('notifications/push', [Admin\NotificationController::class, 'storePush'])->name('notifications.push.store');
        Route::get('discussions', [Admin\DiscussionController::class, 'discussions'])->name('discussions');
        Route::get('discussions/board', [Admin\DiscussionController::class, 'discussions'])->name('discussions.board');
        Route::patch('discussions/topics/{thread}', [Admin\DiscussionController::class, 'updateTopic'])->name('discussions.topics.update');
        Route::delete('discussions/topics/{thread}', [Admin\DiscussionController::class, 'destroyTopic'])->name('discussions.topics.destroy');
        Route::get('discussions/questions', [Admin\DiscussionController::class, 'questions'])->name('discussions.questions');
        Route::get('discussions/tickets', [Admin\DiscussionController::class, 'tickets'])->name('discussions.tickets');
        Route::patch('discussions/tickets/{ticket}', [Admin\DiscussionController::class, 'updateTicket'])->name('discussions.tickets.update');
        Route::post('discussions/tickets/faqs', [Admin\HelpFaqController::class, 'store'])->name('discussions.tickets.faqs.store');
        Route::put('discussions/tickets/faqs/{faq}', [Admin\HelpFaqController::class, 'update'])->name('discussions.tickets.faqs.update');
        Route::delete('discussions/tickets/faqs/{faq}', [Admin\HelpFaqController::class, 'destroy'])->name('discussions.tickets.faqs.destroy');
        Route::get('discussions/reports', [Admin\DiscussionController::class, 'reports'])->name('discussions.reports');
        Route::post('discussions/reports/{report}', [Admin\DiscussionController::class, 'decideReport'])->name('discussions.reports.decide');
        Route::get('calendar', [Admin\CalendarController::class, 'index'])->name('calendar');
        Route::post('calendar', [Admin\CalendarController::class, 'store'])->name('calendar.store');
        Route::post('calendar/publish', [Admin\CalendarController::class, 'publish'])->name('calendar.publish');
        Route::put('calendar/{schedule}', [Admin\CalendarController::class, 'update'])->whereNumber('schedule')->name('calendar.update');
        Route::delete('calendar/{schedule}', [Admin\CalendarController::class, 'destroy'])->whereNumber('schedule')->name('calendar.destroy');
        Route::get('attendance', [Admin\AttendanceController::class, 'index'])->name('attendance');
        Route::put('attendance/requests/{attendanceRequest}', [Admin\AttendanceController::class, 'decide'])->whereNumber('attendanceRequest')->name('attendance.decide');
        Route::get('labs', [Admin\LabController::class, 'index'])->name('labs');
        Route::post('labs', [Admin\LabController::class, 'update'])->name('labs.update');
        Route::get('ai-usage', [Admin\AiUsageController::class, 'index'])->name('ai-usage');
        Route::post('ai-usage', [Admin\AiUsageController::class, 'update'])->name('ai-usage.update');
    });

    // ─── TEACHER (FR: A5 Teacher column) ───
    Route::middleware(['role:teacher', 'own.course'])->prefix('teacher')->name('teacher.')->group(function () use ($assessment) {
        Route::get('/dashboard', [Teacher\DashboardController::class, 'index'])->middleware('first.questions:teacher')->name('dashboard');

        // Course Management
        Route::get('courses/drafts', [Teacher\CourseController::class, 'drafts'])->name('courses.drafts');
        Route::get('courses/draft', [Teacher\CourseController::class, 'drafts'])->name('courses.draft');
        Route::get('courses/pending', [Teacher\CourseController::class, 'pending'])->name('courses.pending');
        Route::get('courses/published', [Teacher\CourseController::class, 'published'])->name('courses.published');
        Route::get('courses/settings', [Teacher\CourseController::class, 'settings'])->name('courses.settings');
        Route::get('courses/{course}/settings', [Teacher\CourseController::class, 'settings'])->name('courses.single-settings');
        Route::get('courses/{course}/workspace', [Teacher\CourseController::class, 'workspace'])->name('courses.workspace');
        Route::resource('courses', Teacher\CourseController::class);
        Route::post('courses/{course}/submit', [Teacher\CourseController::class, 'submitForApproval'])->name('courses.submit');
        Route::post('courses/{course}/submit-approval', [Teacher\CourseController::class, 'submitForApproval'])->name('courses.submit-approval');
        Route::post('courses/{course}/withdraw', [Teacher\CourseController::class, 'withdraw'])->name('courses.withdraw');
        Route::post('courses/{course}/publish', [Teacher\CourseController::class, 'publish'])->name('courses.publish');
        Route::patch('courses/{course}/publish', [Teacher\CourseController::class, 'publish'])->name('courses.patch-publish');
        Route::post('courses/{course}/unpublish', [Teacher\CourseController::class, 'unpublish'])->name('courses.unpublish');
        Route::get('courses/{course}/completeness', [Teacher\CourseController::class, 'checkCompleteness'])->name('courses.completeness');
        Route::post('courses/{course}/clone', [Teacher\CourseController::class, 'cloneCourse'])->name('courses.clone');
        Route::post('courses/{course}/pause', [Teacher\CourseController::class, 'pauseCourse'])->name('courses.pause');
        Route::post('courses/{course}/archive', [Teacher\CourseController::class, 'archiveCourse'])->name('courses.archive');
        Route::post('courses/{course}/request-fee-change', [Teacher\CourseController::class, 'requestFeeChange'])->name('courses.request-fee-change');

        // AI Assistance Endpoints
        Route::post('ai/generate-outline', [Teacher\CourseController::class, 'aiGenerateOutline'])->name('ai.generate-outline');
        Route::post('ai/generate-lesson', [Teacher\CourseController::class, 'aiGenerateLesson'])->name('ai.generate-lesson');
        Route::post('ai/generate-quiz', [Teacher\CourseController::class, 'aiGenerateQuiz'])->name('ai.generate-quiz');
        Route::post('ai/translate', [Teacher\CourseController::class, 'aiTranslate'])->name('ai.translate');
        Route::post('ai/suggest-price', [Teacher\CourseController::class, 'aiSuggestPrice'])->name('ai.suggest-price');

        // Modules & Lessons Hierarchy
        Route::resource('courses.modules', Teacher\ModuleController::class)->shallow()->only(['index', 'store', 'update', 'destroy']);
        Route::post('courses/{course}/modules/reorder', [Teacher\ModuleController::class, 'reorder'])->name('modules.reorder');
        Route::resource('modules.lessons', Teacher\LessonController::class)->shallow()->only(['store', 'update', 'destroy']);
        Route::post('modules/{module}/lessons/reorder', [Teacher\LessonController::class, 'reorder'])->name('lessons.reorder');
        Route::post('lessons/{lesson}/thumbnail', [Teacher\LessonController::class, 'updateThumbnail'])->name('lessons.thumbnail');

        // Content Delivery Module
        Route::get('content', [Teacher\ContentController::class, 'index'])->name('content.index');
        Route::get('content-delivery', [Teacher\ContentController::class, 'index'])->name('content.delivery');
        Route::get('courses/{course}/content', [Teacher\ContentController::class, 'index'])->name('courses.content');
        Route::get('content/videos', [Teacher\ContentController::class, 'index'])->defaults('tab', 'videos')->name('content.tab.videos');
        Route::get('content/pdfs', [Teacher\ContentController::class, 'index'])->defaults('tab', 'pdfs')->name('content.tab.pdfs');
        Route::get('content/slides', [Teacher\ContentController::class, 'index'])->defaults('tab', 'slides')->name('content.tab.slides');
        Route::get('content/modules', [Teacher\ContentController::class, 'index'])->defaults('tab', 'modules')->name('content.tab.modules');
        Route::get('content/notes', [Teacher\ContentController::class, 'index'])->defaults('tab', 'notes')->name('content.tab.notes');
        Route::get('content/ai-content', [Teacher\ContentController::class, 'index'])->defaults('tab', 'ai-content')->name('content.tab.ai-content');
        Route::get('content/coding-lab', [Teacher\ContentController::class, 'index'])->defaults('tab', 'coding-lab')->name('content.tab.coding-lab');
        Route::get('content/practice-lab', [Teacher\ContentController::class, 'index'])->defaults('tab', 'coding-lab')->name('content.tab.practice-lab');
        Route::post('contents/{content}/generate-ai-summary', [Teacher\ContentController::class, 'generateAiSummary'])->name('content.generate-ai-summary');

        // Files of a course
        Route::post('courses/{course}/materials', [Teacher\ContentController::class, 'storeMaterial'])->name('content.courses.materials.store');
        Route::delete('courses/materials/{material}', [Teacher\ContentController::class, 'destroyMaterial'])->name('content.materials.destroy');
        Route::get('courses/materials/{material}/open', [Teacher\ContentController::class, 'openMaterial'])->name('content.materials.open');

        // 6. AI-Assisted Content Endpoints
        Route::post('courses/{course}/ai-content', [Teacher\ContentController::class, 'storeAiContent'])->name('content.courses.ai-content.store');
        Route::post('courses/{course}/ai/generate-quiz', [Teacher\ContentController::class, 'aiGenerateQuizContent'])->name('content.ai.generate-quiz');
        Route::post('courses/{course}/ai/summarize', [Teacher\ContentController::class, 'aiSummarizeContent'])->name('content.ai.summarize');
        Route::post('courses/{course}/ai/flashcards', [Teacher\ContentController::class, 'aiFlashcardsContent'])->name('content.ai.flashcards');
        Route::post('courses/ai/{aiContent}/approve', [Teacher\ContentController::class, 'approveAiContent'])->name('content.ai.approve');
        Route::delete('courses/ai/{aiContent}', [Teacher\ContentController::class, 'destroyAiContent'])->name('content.ai.destroy');

        // 7. Practice Lab Endpoints
        Route::post('courses/{course}/lessons/{lesson}/lab', [Teacher\ContentController::class, 'storeLabIntegration'])->name('content.courses.lessons.lab.store');
        Route::delete('courses/labs/{lab}', [Teacher\ContentController::class, 'destroyLabIntegration'])->name('content.labs.destroy');

        // Quiz & Assessment Module
        Route::get('assessment', [Teacher\QuizController::class, 'index'])->name('assessment.index');
        Route::get('quizzes', [Teacher\QuizController::class, 'index'])->name('quizzes.index');
        Route::redirect('question-bank', '/teacher/assessment?tab=quizzes')->name('question-bank.index');
        $assessment();

        // Older addresses that lead to the pages above
        foreach (['quizzes', 'pretest', 'practice-quiz', 'posttest', 'coding-assessments', 'assignments', 'quiz-results'] as $tab) {
            Route::get("courses/{course}/{$tab}", [Teacher\QuizController::class, 'tab'])->name("courses.{$tab}.index");
        }

        // How the students stand
        Route::get('reports', [Teacher\ReportController::class, 'index'])->name('reports.index');
        Route::get('reports/export', [Teacher\ReportController::class, 'export'])->name('reports.export');
        Route::put('reports/courses/{course}/rule', [Teacher\ReportController::class, 'rule'])->whereNumber('course')->name('reports.rule');
        Route::get('reports/students/{student}', [Teacher\ReportController::class, 'student'])->whereNumber('student')->name('reports.student');
        Route::redirect('students', '/teacher/reports')->name('students.index');
        Route::redirect('progress', '/teacher/reports')->name('progress.index');

        // Discussion & Announcements
        Route::get('discussions', [Teacher\DiscussionController::class, 'index'])->name('discussions.index');
        Route::get('discussion', [Teacher\DiscussionController::class, 'index'])->name('discussion.index');
        Route::post('discussions/answer/{id}', [Teacher\DiscussionController::class, 'answerQuestion'])->name('discussions.answer');
        Route::post('discussions/topics', [Teacher\DiscussionController::class, 'storeTopic'])->name('discussions.topics.store');
        Route::post('discussions/topics/{thread}/comments', [Teacher\DiscussionController::class, 'replyTopic'])->name('discussions.topics.reply');
        Route::patch('discussions/topics/{thread}', [Teacher\DiscussionController::class, 'updateTopic'])->name('discussions.topics.update');
        Route::delete('discussions/topics/{thread}', [Teacher\DiscussionController::class, 'destroyTopic'])->name('discussions.topics.destroy');
        Route::post('discussions/announcement', [Teacher\DiscussionController::class, 'storeAnnouncement'])->name('discussions.announcement');
        Route::put('discussions/announcement/{id}', [Teacher\DiscussionController::class, 'updateAnnouncement'])->whereNumber('id')->name('discussions.announcement.update');
        Route::delete('discussions/announcement/{id}', [Teacher\DiscussionController::class, 'destroyAnnouncement'])->whereNumber('id')->name('discussions.announcement.destroy');

        // Calendar
        Route::prefix('sensors')->name('sensors.')->whereNumber('device')->group(function () {
            Route::get('/', [Teacher\SensorController::class, 'index'])->name('index');
            Route::get('/{device}', [Teacher\SensorController::class, 'show'])->name('show');
            Route::get('/{device}/readings', [Teacher\SensorController::class, 'readings'])->name('readings');
            Route::get('/{device}/export', [Teacher\SensorController::class, 'export'])->middleware('throttle:20,1')->name('export');
            Route::middleware('throttle:60,1')->group(function () {
                Route::post('/', [Teacher\SensorController::class, 'store'])->name('store');
                Route::put('/{device}', [Teacher\SensorController::class, 'update'])->name('update');
                Route::delete('/{device}', [Teacher\SensorController::class, 'destroy'])->name('destroy');
                Route::post('/{device}/key', [Teacher\SensorController::class, 'key'])->name('key');
                Route::post('/{device}/setup', [Teacher\SensorController::class, 'setup'])->name('setup');
                Route::post('/{device}/point', [Teacher\SensorController::class, 'point'])->name('point');
                Route::post('/{device}/start', [Teacher\SensorController::class, 'start'])->name('start');
            });
        });
        Route::get('practice-labs', [Teacher\PracticeLabsController::class, 'index'])->name('practice-labs');
        Route::prefix('practice-work')->name('practice-work.')->whereNumber(['submission', 'project'])->group(function () {
            Route::get('/', [Teacher\PracticeWorkController::class, 'index'])->name('index');
            Route::get('/labs/{submission}', [Teacher\PracticeWorkController::class, 'lab'])->name('labs.show');
            Route::put('/labs/{submission}', [Teacher\PracticeWorkController::class, 'grade'])->name('labs.grade');
            Route::get('/projects/{project}', [Teacher\PracticeWorkController::class, 'project'])->name('projects.show');
            Route::put('/projects/{project}', [Teacher\PracticeWorkController::class, 'review'])->name('projects.review');
        });

        Route::get('certificates', [Teacher\CertificateController::class, 'index'])->name('certificates.index');
        Route::post('certificates/{course}', [Teacher\CertificateController::class, 'store'])->whereNumber('course')->name('certificates.store');
        Route::delete('certificates/{course}/{student}', [Teacher\CertificateController::class, 'destroy'])->whereNumber(['course', 'student'])->name('certificates.destroy');
        Route::prefix('messages')->name('messages.')->whereNumber(['conversation', 'message'])->group(function () {
            Route::get('/', [\App\Http\Controllers\MessageController::class, 'index'])->name('index');
            Route::get('/desk', [\App\Http\Controllers\MessageController::class, 'desk'])->name('desk');
            Route::get('/history', [\App\Http\Controllers\MessageController::class, 'history'])->middleware('throttle:60,1,chat-history')->name('history');
            Route::post('/open', [\App\Http\Controllers\MessageController::class, 'open'])->middleware('throttle:60,1,chat-open')->name('open');
            Route::get('/{conversation}', [\App\Http\Controllers\MessageController::class, 'show'])->name('show');
            Route::post('/{conversation}', [\App\Http\Controllers\MessageController::class, 'store'])->middleware('throttle:30,1,chat-send')->name('store');
            Route::delete('/items/{message}', [\App\Http\Controllers\MessageController::class, 'destroy'])->middleware('throttle:60,1,chat-remove')->name('destroy');
            Route::post('/items/{message}/report', [\App\Http\Controllers\MessageController::class, 'report'])->middleware('throttle:10,1,chat-report')->name('report');
        });
        Route::get('attendance', [Teacher\AttendanceController::class, 'index'])->name('attendance.index');
        Route::post('attendance', [Teacher\AttendanceController::class, 'store'])->name('attendance.store');
        Route::delete('attendance/{session}', [Teacher\AttendanceController::class, 'destroy'])->whereNumber('session')->name('attendance.destroy');
        Route::get('calendar', [Teacher\CalendarController::class, 'index'])->name('calendar.index');
        Route::get('calendar/export', [Teacher\CalendarController::class, 'export'])->name('calendar.export');
        Route::get('calendar/deadline/{deadline}/students', [Teacher\CalendarController::class, 'students'])->whereNumber('deadline')->name('calendar.deadline.students');
        Route::post('calendar/schedule', [Teacher\CalendarController::class, 'storeSchedule'])->name('calendar.schedule.store');
        Route::put('calendar/schedule/{schedule}', [Teacher\CalendarController::class, 'updateSchedule'])->name('calendar.schedule.update');
        Route::delete('calendar/schedule/{schedule}', [Teacher\CalendarController::class, 'destroySchedule'])->name('calendar.schedule.destroy');
        Route::put('calendar/deadline/{deadline}', [Teacher\CalendarController::class, 'updateDeadline'])->name('calendar.deadline.update');
        Route::delete('calendar/deadline/{deadline}', [Teacher\CalendarController::class, 'destroyDeadline'])->name('calendar.deadline.destroy');
        Route::post('calendar/deadline/{deadline}/remind', [Teacher\CalendarController::class, 'remindDeadline'])->name('calendar.deadline.remind');

        // Profile
        Route::get('profile', [Teacher\ProfileController::class, 'index'])->name('profile.index');
        Route::post('profile/update', [Teacher\ProfileController::class, 'update'])->name('profile.update');
        Route::post('profile/password', [Teacher\ProfileController::class, 'updatePassword'])->name('profile.password');

        // Earnings / Payments
        Route::get('earnings', [Teacher\EarningsController::class, 'index'])->name('earnings.index');
        Route::post('earnings/request-payout', [Teacher\EarningsController::class, 'requestPayout'])->name('earnings.request-payout');

        // Notifications
        Route::get('notifications', function () {
            return Inertia::render('Teacher/Notifications/Index');
        })->name('notifications.index');
    });

    // ─── STUDENT (FR: A5 Student column) ───
    Route::middleware('role:student')->prefix('student')->name('student.')->group(function () {
        Route::get('/dashboard', [Student\DashboardController::class, 'index'])->middleware('first.questions:student')->name('dashboard');
        Route::get('/browse', [Student\BrowseController::class, 'index'])->name('browse');
        Route::get('/browse/{course}', [Student\BrowseController::class, 'show'])->name('browse.show');
        Route::get('/courses', [Student\CourseController::class, 'index'])->name('courses');
        Route::get('/courses/enrolled', [Student\CourseController::class, 'enrolled']);
        Route::get('/courses/current', [Student\CourseController::class, 'current']);
        Route::get('/courses/completed', [Student\CourseController::class, 'completed']);

        // My Courses sub-routes
        Route::prefix('my-courses')->name('my-courses.')->group(function () {
            Route::get('/', [Student\CourseController::class, 'enrolled'])->name('index');
            Route::get('/enrolled', [Student\CourseController::class, 'enrolled'])->name('enrolled');
            Route::get('/studying', [Student\CourseController::class, 'studying'])->name('studying');
            Route::get('/current', [Student\CourseController::class, 'current'])->name('current');
            Route::get('/{course}/continue', [Student\CourseController::class, 'continueCourse'])->name('continue')->missing([Student\CourseController::class, 'lessonMissing']);
            Route::get('/{course}/learn', [Student\CourseController::class, 'continueCourse'])->name('learn')->missing([Student\CourseController::class, 'lessonMissing']);
            Route::get('/completed', [Student\CourseController::class, 'completed'])->name('completed');
            Route::get('/browse', [Student\BrowseController::class, 'index'])->name('browse');
            Route::get('/wishlist', [Student\CourseController::class, 'wishlist'])->name('wishlist');
            Route::get('/overview', [Student\CourseController::class, 'overview'])->name('overview');
            Route::get('/{course}', [Student\CourseController::class, 'overview'])->name('show');
            Route::get('/{course}/overview', [Student\CourseController::class, 'overview'])->name('course.overview');
            Route::get('/{course}/lessons/{lesson}', [Student\CourseController::class, 'showLesson'])->name('lessons.show')->missing([Student\CourseController::class, 'lessonMissing']);
            Route::get('/{course}/learn/{lesson}', [Student\CourseController::class, 'showLesson'])->name('learn.lesson')->missing([Student\CourseController::class, 'lessonMissing']);
        });
        Route::get('/courses/{course}/continue', [Student\CourseController::class, 'continueCourse'])->missing([Student\CourseController::class, 'lessonMissing']);
        Route::get('/courses/{course}/overview', [Student\CourseController::class, 'overview'])->name('courses.overview');
        Route::get('/courses/{course}/path', [Student\CourseController::class, 'path'])->name('courses.path');
        Route::get('/courses/{course}/lessons/{lesson}', [Student\CourseController::class, 'showLesson'])->missing([Student\CourseController::class, 'lessonMissing']);
        Route::get('/courses/{course}', [Student\CourseController::class, 'overview'])
            ->where('course', '^(?!enrolled$|current$|completed$).*')
            ->name('courses.show');
        Route::post('/courses/{course}/reviews', [Student\CourseController::class, 'storeReview'])
            ->middleware('throttle:20,1')
            ->name('courses.reviews.store');

        // Lesson Progress & Completion API endpoints
        Route::post('/lessons/{lesson}/progress', [Student\CourseController::class, 'saveProgress'])->middleware('throttle:120,1')->name('lessons.progress');
        Route::post('/lessons/{lesson}/complete', [Student\CourseController::class, 'completeLesson'])->name('lessons.complete');
        Route::post('/lessons/{lesson}/like', [Student\CourseController::class, 'toggleLessonLike'])->name('lessons.like');
        Route::post('/lessons/{lesson}/bookmark', [Student\CourseController::class, 'toggleLessonBookmark'])->name('lessons.bookmark');
        Route::post('/lessons/{lesson}/thumbnail', [Student\CourseController::class, 'updateLessonThumbnail'])->name('lessons.thumbnail');
        Route::get('/lessons/{lesson}/resources/{resource}', [Student\CourseController::class, 'downloadResource'])->name('lessons.resources.download');
        Route::post('/enrollments/{enrollment}/seen', [Student\CourseController::class, 'markEnrollmentSeen'])->name('enrollments.seen');

        // Lesson Discussion & Comment Endpoints
        Route::get('/lessons/{lesson}/comments', [Student\CourseController::class, 'getComments'])->name('lessons.comments.index');
        Route::post('/lessons/{lesson}/comments', [Student\CourseController::class, 'storeComment'])->middleware('throttle:10,1')->name('lessons.comments.store');
        Route::patch('/comments/{comment}', [Student\CourseController::class, 'updateComment'])->name('comments.update');
        Route::delete('/comments/{comment}', [Student\CourseController::class, 'destroyComment'])->name('comments.destroy');
        Route::delete('/lessons/{lesson}/comments/{comment}', [Student\CourseController::class, 'destroyComment']);
        Route::post('/comments/{comment}/like', [Student\CourseController::class, 'toggleLikeComment'])->name('comments.like');
        Route::post('/comments/{comment}/answer', [Student\CourseController::class, 'toggleAnswerComment'])->name('comments.answer');
        Route::post('/comments/{comment}/report', [Student\CourseController::class, 'reportComment'])->middleware('throttle:10,1')->name('comments.report');

        // URL Aliases for space-separated or underscore-separated requests (e.g. 'my courses' / 'my_courses')
        Route::get('/my courses', [Student\CourseController::class, 'enrolled']);
        Route::get('/my courses/enrolled', [Student\CourseController::class, 'enrolled']);
        Route::get('/my courses/current', [Student\CourseController::class, 'current']);
        Route::get('/my courses/completed', [Student\CourseController::class, 'completed']);
        Route::get('/my courses/browse', [Student\BrowseController::class, 'index']);
        Route::get('/my courses/wishlist', [Student\CourseController::class, 'wishlist']);

        Route::get('/my_courses', [Student\CourseController::class, 'enrolled']);
        Route::get('/my_courses/enrolled', [Student\CourseController::class, 'enrolled']);
        Route::get('/my_courses/current', [Student\CourseController::class, 'current']);
        Route::get('/my_courses/completed', [Student\CourseController::class, 'completed']);
        Route::get('/my_courses/browse', [Student\BrowseController::class, 'index']);
        Route::get('/my_courses/wishlist', [Student\CourseController::class, 'wishlist']);

        Route::get('/content', [Student\LearningController::class, 'content'])->name('content');
        Route::prefix('learning-content')->name('learning-content.')->group(function () {
            foreach (['videos', 'pdfs', 'slides', 'notes', 'links'] as $kind) {
                Route::redirect("/{$kind}", '/student/content')->name($kind);
            }
        });

        Route::post('/courses/{course}/enroll', [Student\EnrollmentController::class, 'store'])
            ->middleware('throttle:30,1')
            ->name('enroll');
        Route::post('/courses/{course}/wishlist', [Student\BrowseController::class, 'storeWishlist'])
            ->middleware('throttle:60,1')
            ->name('courses.wishlist.store');
        Route::delete('/courses/{course}/wishlist', [Student\BrowseController::class, 'destroyWishlist'])
            ->middleware('throttle:60,1')
            ->name('courses.wishlist.destroy');
        Route::get('/learn/{course}', [Student\LearningController::class, 'show'])->name('learn');
        Route::post('/learn/progress/{lesson}', [Student\LearningController::class, 'updateProgress'])->name('learn.progress');
        Route::post('/learn/discussion/{lesson}', [Student\LearningController::class, 'postDiscussion'])->name('learn.discussion');
        Route::post('/learn/notes/{lesson}', [Student\LearningController::class, 'saveNote'])->name('learn.notes');
        Route::delete('/learn/notes/{note}', [Student\LearningController::class, 'deleteNote'])->name('learn.notes.destroy');

        // Skill practice: separate from GPA/official quiz grading
        Route::get('/skill-practice', [Student\SkillPracticeController::class, 'index'])->name('skill-practice');
        Route::get('/skill-practice/{slug}', [Student\SkillPracticeController::class, 'show'])->name('skill-practice.show');
        Route::put('/skill-practice/{slug}/answers', [Student\SkillPracticeController::class, 'save'])->name('skill-practice.save');
        Route::post('/skill-practice/{slug}/hint', [Student\SkillPracticeController::class, 'hint'])->name('skill-practice.hint');
        Route::post('/skill-practice/{slug}/check', [Student\SkillPracticeController::class, 'check'])
            ->middleware('throttle:60,1')->name('skill-practice.check');
        Route::post('/skill-practice/{slug}/steps', [Student\SkillPracticeController::class, 'steps'])
            ->middleware('throttle:60,1')->name('skill-practice.steps');
        Route::post('/skill-practice/{slug}/submit', [Student\SkillPracticeController::class, 'submit'])
            ->middleware('throttle:30,1')->name('skill-practice.submit');

        // Friendly assessment aliases
        Route::get('/assignments', [Student\AssignmentController::class, 'index'])->name('assignments');
        Route::get('/assignments/{assignment}', [Student\AssignmentController::class, 'show'])
            ->missing([Student\AssignmentController::class, 'missing'])->name('assignments.show');
        Route::get('/assignments/{assignment}/brief', [Student\AssignmentController::class, 'brief'])->name('assignments.brief');
        Route::post('/assignments/{assignment}/submit', [Student\AssignmentController::class, 'submit'])
            ->middleware('throttle:20,1')
            ->name('assignments.submit');
        Route::get('/results', fn () => redirect('/student/quizzes/scores'));
        Route::get('/results/report', [Student\QuizController::class, 'report'])->name('results.report');
        Route::get('/results/export', [Student\QuizController::class, 'exportResults'])->name('results.export');

        Route::get('/quizzes', fn () => redirect('/student/quizzes/practice'))->name('quizzes');
        Route::prefix('quizzes')->name('quizzes.')->group(function () {
            Route::get('/pre-test', fn () => redirect('/student/quizzes/practice?type=pre_test'))->name('pre-test');
            Route::get('/practice', [Student\QuizController::class, 'practice'])->name('practice');
            Route::get('/post-test', fn () => redirect('/student/quizzes/practice?type=post_test'))->name('post-test');
            Route::get('/assignments', fn () => redirect('/student/assignments'))->name('assignments');
            Route::post('/assignments/{assignment}/submit', [Student\AssignmentController::class, 'submit'])->middleware('throttle:20,1')->name('assignments.submit');
            Route::get('/history', fn () => redirect('/student/quizzes/scores'))->name('history');
            Route::get('/scores', [Student\QuizController::class, 'scores'])->name('scores');
        });

        Route::get('/quiz/{quiz}', [Student\QuizController::class, 'show'])->missing([Student\QuizController::class, 'missing'])->name('quiz');
        Route::post('/quiz/{quiz}/start', [Student\QuizController::class, 'start'])->middleware('throttle:20,1')->name('quiz.start');
        Route::put('/quiz/{quiz}/answers', [Student\QuizController::class, 'keep'])->middleware('throttle:120,1')->name('quiz.answers');
        Route::post('/quiz/{quiz}/submit', [Student\QuizController::class, 'submit'])->middleware('throttle:30,1')->name('quiz.submit');
        Route::get('/payments/{course}/upload', [Student\PaymentController::class, 'create'])->name('payments.create');
        Route::post('/payments/{course}', [Student\PaymentController::class, 'store'])->name('payments.store');
        Route::get('/ai-path', [Student\RecommendationController::class, 'index'])->name('ai-path');
        Route::prefix('ai-path')->name('ai-path.')->group(function () {
            Route::get('/recommended', [Student\RecommendationController::class, 'index'])->name('recommended');
            Route::post('/recommended/answer', [Student\RecommendationController::class, 'answer'])->middleware('throttle:60,1')->name('recommended.answer');
            Route::patch('/recommended/{advice}', [Student\RecommendationController::class, 'move'])->whereNumber('advice')->middleware('throttle:60,1')->name('recommended.move');
            Route::post('/recommended/note', [Student\RecommendationController::class, 'note'])->middleware('throttle:6,1')->name('recommended.note');
            Route::redirect('/review', '/student/ai-path/weak-topics')->name('review');
            Route::get('/weak-topics', [Student\AiPathController::class, 'weakTopics'])->name('weak-topics');
            Route::post('/weak-topics/{topic}/practice-quiz', [Student\AiPathController::class, 'practiceQuiz'])->middleware('throttle:30,1')->name('weak-topics.practice-quiz');
            Route::post('/weak-topics/study-plan', [Student\AiPathController::class, 'startStudyPlan'])->middleware('throttle:20,1')->name('weak-topics.study-plan');
            Route::patch('/weak-topics/study-plan/items/{item}', [Student\AiPathController::class, 'toggleStudyPlanItem'])->middleware('throttle:60,1')->name('weak-topics.study-plan.item');
            Route::get('/weak-topics/{topic}/resources', [Student\AiPathController::class, 'topicResources'])->middleware('throttle:60,1')->name('weak-topics.resources');
            Route::redirect('/next-module', '/student/ai-path/next-course')->name('next-module');
            Route::get('/next-course', [Student\AiPathController::class, 'nextCourse'])->name('next-course');
            Route::get('/goal', [Student\AiPathController::class, 'showGoal'])->middleware('throttle:30,1')->name('goal.show');
            Route::put('/goal', [Student\AiPathController::class, 'updateGoal'])->middleware('throttle:20,1')->name('goal.update');
        });

        // 6. AI Assistant / Tutor
        Route::get('/ai-tutor', [Student\AiTutorController::class, 'index'])->name('ai-tutor');
        Route::prefix('ai-tutor')->name('ai-tutor.')->group(function () {
            Route::redirect('/english', '/student/practice-lab/english')->name('english');
            Route::get('/chat', [Student\AiTutorController::class, 'index'])->name('chat');
            Route::redirect('/feedback', '/student/quizzes/scores')->name('feedback');
        });
        Route::prefix('ai')->name('ai.')->group(function () {
            Route::get('/conversations', [Student\AiTutorController::class, 'conversations'])->middleware('throttle:60,1')->name('conversations.index');
            Route::post('/conversations', [Student\AiTutorController::class, 'storeConversation'])->middleware('throttle:30,1')->name('conversations.store');
            Route::get('/conversations/{conversation}', [Student\AiTutorController::class, 'showConversation'])->middleware('throttle:60,1')->name('conversations.show');
            Route::patch('/conversations/{conversation}', [Student\AiTutorController::class, 'updateConversation'])->middleware('throttle:60,1')->name('conversations.update');
            Route::delete('/conversations/{conversation}', [Student\AiTutorController::class, 'destroyConversation'])->middleware('throttle:30,1')->name('conversations.destroy');
            Route::post('/conversations/{conversation}/messages', [Student\AiTutorController::class, 'storeMessage'])->middleware('throttle:12,1')->name('conversations.messages.store');
            Route::post('/messages/{message}/feedback', [Student\AiTutorController::class, 'storeFeedback'])->middleware('throttle:30,1')->name('messages.feedback.store');
            Route::get('/messages/{message}/picture', [Student\AiTutorController::class, 'picture'])->middleware('throttle:120,1')->name('messages.picture');
            Route::post('/messages/{message}/figure', [Student\AiTutorController::class, 'figure'])->middleware('throttle:60,1')->name('messages.figure');
            Route::post('/messages/{message}/save', [Student\AiTutorController::class, 'save'])->middleware('throttle:60,1')->name('messages.save');
            Route::post('/conversations/{conversation}/stop', [Student\AiTutorController::class, 'stop'])->middleware('throttle:30,1')->name('conversations.stop');
            Route::post('/conversations/{conversation}/next', [Student\AiTutorController::class, 'next'])->middleware('throttle:15,1')->name('conversations.next');
            Route::post('/conversations/{conversation}/share', [\App\Http\Controllers\AiShareController::class, 'store'])->middleware('throttle:20,1')->name('conversations.share');
            Route::delete('/conversations/{conversation}/share', [\App\Http\Controllers\AiShareController::class, 'destroy'])->middleware('throttle:20,1')->name('conversations.unshare');
            Route::post('/finish', [Student\AiTutorController::class, 'finish'])->middleware('throttle:25,1')->name('finish');
            Route::get('/saved', [Student\AiTutorController::class, 'saved'])->middleware('throttle:60,1')->name('saved');
            Route::post('/read-file', [Student\AiTutorController::class, 'readFile'])->middleware('throttle:20,1')->name('read-file');
        });

        // 7. Practice Lab (dynamic 5 Majors)
        Route::get('/practice-lab', [Student\PracticeLabController::class, 'index'])->name('practice-lab');
        Route::prefix('practice-lab')->name('practice-lab.')->middleware('own.program')->group(function () {
            Route::get('/sensors', [Student\SensorController::class, 'index'])->name('sensors');
            Route::get('/sensors/now', [Student\SensorController::class, 'now'])->name('sensors.now');
            Route::get('/sensors/{device}/readings', [Student\SensorController::class, 'readings'])->whereNumber('device')->name('sensors.readings');
            Route::get('/sensors/{device}/export', [Student\SensorController::class, 'export'])->whereNumber('device')->middleware('throttle:20,1')->name('sensors.export');
            Route::get('/it', [Student\PracticeLabController::class, 'it'])->name('it');
            Route::get('/tourism', [Student\PracticeLabController::class, 'tourism'])->name('tourism');
            Route::get('/english', [Student\PracticeLabController::class, 'english'])->name('english');
            Route::get('/agronomy', [Student\PracticeLabController::class, 'agronomy'])->name('agronomy');
            Route::get('/social-work', [Student\PracticeLabController::class, 'socialWork'])->name('social-work');

            Route::get('/tools/{tool}', [Student\PracticeLabController::class, 'tool'])->name('tools.show');

            // Terminal lab: Linux, network and router tasks on simulated machines
            Route::get('/terminal', [Student\TerminalLabController::class, 'index'])->name('terminal');
            Route::get('/terminal/{slug}', [Student\TerminalLabController::class, 'show'])->name('terminal.show');
            Route::middleware('throttle:90,1')->group(function () {
                Route::put('/terminal/{slug}', [Student\TerminalLabController::class, 'save'])->name('terminal.save');
                Route::post('/terminal/{slug}/check', [Student\TerminalLabController::class, 'check'])->name('terminal.check');
                Route::post('/terminal/{slug}/hint', [Student\TerminalLabController::class, 'hint'])->name('terminal.hint');
                Route::post('/terminal/{slug}/solution', [Student\TerminalLabController::class, 'solution'])->name('terminal.solution');
                Route::post('/terminal/{slug}/done', [Student\TerminalLabController::class, 'done'])->name('terminal.done');
                Route::post('/terminal/{slug}/restart', [Student\TerminalLabController::class, 'restart'])->name('terminal.restart');
            });

            Route::get('/projects/{project}', [Student\LabProjectController::class, 'show'])->whereNumber('project')->name('projects.show');
            Route::get('/runs/{run}', [Student\LabWorkController::class, 'showRun'])->whereNumber('run')->name('runs.show');
            Route::middleware('throttle:60,1')->group(function () {
                Route::post('/projects', [Student\LabProjectController::class, 'store'])->name('projects.store');
                Route::post('/runs', [Student\LabWorkController::class, 'storeRun'])->name('runs.store');
                Route::post('/submissions', [Student\LabWorkController::class, 'submit'])->name('submissions.store');
                Route::delete('/submissions/{submission}', [Student\LabWorkController::class, 'withdraw'])->whereNumber('submission')->name('submissions.destroy');
                Route::put('/projects/{project}', [Student\LabProjectController::class, 'update'])->whereNumber('project')->name('projects.update');
                Route::delete('/projects/{project}', [Student\LabProjectController::class, 'destroy'])->whereNumber('project')->name('projects.destroy');
            });

            // AI feedback in the labs
            Route::middleware('throttle:12,1')->prefix('ai')->name('ai.')->group(function () {
                Route::post('/code', [\App\Http\Controllers\Api\CloudflareAIController::class, 'codeReview'])->name('code');
                Route::post('/crop', [\App\Http\Controllers\Api\CloudflareAIController::class, 'agriDiagnosis'])->name('crop');
                Route::post('/writing', [\App\Http\Controllers\Api\CloudflareAIController::class, 'englishReview'])->name('writing');
                Route::post('/case', [\App\Http\Controllers\Api\CloudflareAIController::class, 'socialWorkCase'])->name('case');
                Route::post('/hospitality', [\App\Http\Controllers\Api\CloudflareAIController::class, 'hospitalityReview'])->name('hospitality');
            });
        });

        Route::get('/progress', [Student\ProgressController::class, 'index'])->name('progress');
        Route::prefix('progress')->name('progress.')->group(function () {
            Route::get('/overview', [Student\ProgressController::class, 'overview'])->name('overview');
            Route::post('/goal', [Student\ProgressController::class, 'updateGoal'])->middleware('throttle:30,1')->name('goal.update');
            Route::get('/learning-time', [Student\ProgressController::class, 'learningTime'])->name('learning-time');
            Route::put('/goals/{kind}', [Student\ProgressController::class, 'saveGoal'])->whereIn('kind', array_keys(\App\Models\LearningGoal::KINDS))->middleware('throttle:30,1')->name('goals.save');
            Route::delete('/goals/{kind}', [Student\ProgressController::class, 'removeGoal'])->whereIn('kind', array_keys(\App\Models\LearningGoal::KINDS))->middleware('throttle:30,1')->name('goals.remove');
            Route::get('/weekly', [Student\ProgressController::class, 'weeklyProgress'])->name('weekly');
            Route::redirect('/achievements', '/student/certificates/my-certificates?tab=badges')->name('achievements');
        });

        Route::redirect('/certificates', '/student/certificates/my-certificates')->name('certificates');
        Route::prefix('certificates')->name('certificates.')->group(function () {
            Route::get('/my-certificates', [Student\CertificateController::class, 'index'])->name('my-certificates');
            Route::redirect('/download-share', '/student/certificates/my-certificates?tab=eligibility')->name('download-share');
            Route::redirect('/achievements', '/student/certificates/my-certificates?tab=badges')->name('achievements');
            Route::redirect('/verify', '/student/certificates/my-certificates?tab=verify')->name('verify');
            Route::post('/check', [Student\CertificateController::class, 'verify'])->middleware('throttle:30,1,certificate-check')->name('check');
        });

        Route::prefix('messages')->name('messages.')->whereNumber(['conversation', 'message'])->group(function () {
            Route::get('/', [\App\Http\Controllers\MessageController::class, 'index'])->name('index');
            Route::get('/desk', [\App\Http\Controllers\MessageController::class, 'desk'])->name('desk');
            Route::get('/history', [\App\Http\Controllers\MessageController::class, 'history'])->middleware('throttle:60,1,chat-history')->name('history');
            Route::post('/open', [\App\Http\Controllers\MessageController::class, 'open'])->middleware('throttle:60,1,chat-open')->name('open');
            Route::get('/{conversation}', [\App\Http\Controllers\MessageController::class, 'show'])->name('show');
            Route::post('/{conversation}', [\App\Http\Controllers\MessageController::class, 'store'])->middleware('throttle:30,1,chat-send')->name('store');
            Route::delete('/items/{message}', [\App\Http\Controllers\MessageController::class, 'destroy'])->middleware('throttle:60,1,chat-remove')->name('destroy');
            Route::post('/items/{message}/report', [\App\Http\Controllers\MessageController::class, 'report'])->middleware('throttle:10,1,chat-report')->name('report');
        });

        Route::get('/payments', [Student\PaymentController::class, 'index'])->name('payments');
        Route::prefix('payments')->name('payments.')->group(function () {
            Route::get('/my-payments', [Student\PaymentController::class, 'myPayments'])->name('my-payments');
            Route::get('/methods', [Student\PaymentController::class, 'methods'])->name('methods');
            Route::get('/transactions', [Student\PaymentController::class, 'transactions'])->name('transactions');
            Route::get('/settings', [Student\PaymentController::class, 'settings'])->name('settings');
            Route::get('/pending', [Student\PaymentController::class, 'pending'])->name('pending');
            Route::get('/history', [Student\PaymentController::class, 'history'])->name('history');
            Route::get('/receipts', [Student\PaymentController::class, 'receipts'])->name('receipts');
        });

        Route::get('/discussions', [Student\DiscussionController::class, 'index'])->name('discussions');
        Route::prefix('discussions')->name('discussions.')->group(function () {
            Route::get('/ask', [Student\DiscussionController::class, 'index'])->defaults('section', 'ask')->name('ask');
            Route::get('/my-questions', [Student\DiscussionController::class, 'index'])->defaults('section', 'questions')->name('my-questions');
            Route::get('/course-discussions', [Student\DiscussionController::class, 'index'])->defaults('section', 'topics')->name('course-discussions');
            Route::get('/faq', [Student\DiscussionController::class, 'index'])->defaults('section', 'answers')->name('faq');
            Route::get('/tickets', [Student\HelpController::class, 'index'])->name('tickets');

            // Write actions (questions, threads, replies, tickets)
            Route::post('/questions', [Student\DiscussionController::class, 'storeQuestion'])->middleware('throttle:10,1')->name('questions.store');
            Route::post('/questions/{question}/helpful', [Student\DiscussionController::class, 'voteHelpful'])->middleware('throttle:30,1')->name('questions.helpful');
            Route::post('/questions/{question}/solve', [Student\DiscussionController::class, 'solveQuestion'])->middleware('throttle:30,1')->name('questions.solve');
            Route::delete('/questions/{question}', [Student\DiscussionController::class, 'destroyQuestion'])->middleware('throttle:30,1')->name('questions.destroy');
            Route::post('/threads/{thread}/solve', [Student\DiscussionController::class, 'solveThread'])->middleware('throttle:30,1')->name('threads.solve');
            Route::delete('/threads/{thread}', [Student\DiscussionController::class, 'destroyThread'])->middleware('throttle:30,1')->name('threads.destroy');
            Route::post('/questions/{question}/view', [Student\DiscussionController::class, 'viewQuestion'])->middleware('throttle:120,1')->name('questions.view');
            Route::post('/threads', [Student\DiscussionController::class, 'storeThread'])->middleware('throttle:10,1')->name('threads.store');
            Route::post('/threads/{thread}/comments', [Student\DiscussionController::class, 'storeComment'])->middleware('throttle:20,1')->name('threads.comments.store');
            Route::post('/threads/{thread}/like', [Student\DiscussionController::class, 'likeThread'])->middleware('throttle:30,1')->name('threads.like');
            Route::post('/threads/{thread}/view', [Student\DiscussionController::class, 'viewThread'])->middleware('throttle:120,1')->name('threads.view');
            Route::post('/tickets', [Student\HelpController::class, 'store'])->middleware('throttle:5,1')->name('tickets.store');
            Route::post('/tickets/{ticket}/reply', [Student\HelpController::class, 'reply'])->middleware('throttle:20,1')->name('tickets.reply');
        });

        Route::get('/notifications', [Student\NotificationController::class, 'index'])->name('notifications');
        Route::prefix('notifications')->name('notifications.')->group(function () {
            Route::redirect('/announcements', '/student/notifications?tab=announcements')->name('announcements');
            Route::redirect('/ai-alerts', '/student/notifications')->name('ai-alerts');
            Route::redirect('/feedback', '/student/notifications?tab=assignments')->name('feedback');
            Route::redirect('/payment-alerts', '/student/notifications')->name('payment-alerts');
            Route::get('/course-updates', fn () => redirect('/student/notifications?tab=announcements'));
            Route::get('/assignments', fn () => redirect('/student/assignments'));
            Route::get('/exams', fn () => redirect('/student/quizzes/practice'));
        });

        // Notifications Realtime API for Student Header Dropdown
        Route::get('/api/getting-started', Student\GettingStartedController::class)->middleware('throttle:60,1')->name('api.getting-started');
        Route::get('/api/search', Student\SearchController::class)->middleware('throttle:60,1')->name('api.search');
        Route::prefix('api/notifications')->name('api.notifications.')->group(function () {
            Route::get('/', [Student\NotificationController::class, 'apiList'])->name('list');
            Route::post('/read', [Student\NotificationController::class, 'apiMarkRead'])->name('read');
            Route::post('/read-all', [Student\NotificationController::class, 'apiMarkAllRead'])->name('read_all');
        });

        Route::get('/calendar', [Student\CalendarController::class, 'index'])->name('calendar');
        Route::prefix('calendar')->name('calendar.')->group(function () {
            Route::get('/export', [Student\CalendarController::class, 'export'])->middleware('throttle:30,1')->name('export');
            // The four former pages are now filters of the one calendar.
            Route::redirect('/live-class', '/student/calendar?show=class')->name('live-class');
            Route::redirect('/upcoming-quiz', '/student/calendar?show=quiz')->name('upcoming-quiz');
            Route::redirect('/assignment-due', '/student/calendar?show=assignment')->name('assignment-due');
            Route::redirect('/academic-events', '/student/calendar?show=term')->name('academic-events');
        });

        Route::get('/attendance', [Student\AttendanceController::class, 'index'])->name('attendance');
        Route::post('/attendance/{record}/request', [Student\AttendanceController::class, 'ask'])->whereNumber('record')->middleware('throttle:20,1')->name('attendance.ask');
        Route::delete('/attendance/requests/{attendanceRequest}', [Student\AttendanceController::class, 'withdraw'])->whereNumber('attendanceRequest')->name('attendance.withdraw');

        Route::get('/portfolio', [Student\PortfolioController::class, 'index'])->name('portfolio');
        Route::prefix('portfolio')->name('portfolio.')->whereNumber(['project', 'file'])->group(function () {
            Route::get('/new', [Student\PortfolioController::class, 'create'])->name('create');
            Route::get('/{project}', [Student\PortfolioController::class, 'show'])->name('show');
            Route::get('/{project}/edit', [Student\PortfolioController::class, 'edit'])->name('edit');
            Route::middleware('throttle:60,1')->group(function () {
                Route::post('/', [Student\PortfolioController::class, 'store'])->name('store');
                Route::put('/{project}', [Student\PortfolioController::class, 'update'])->name('update');
                Route::delete('/{project}', [Student\PortfolioController::class, 'destroy'])->name('destroy');
                Route::post('/{project}/files', [Student\PortfolioController::class, 'addFile'])->name('files.store');
                Route::post('/{project}/lab', [Student\PortfolioController::class, 'addLab'])->name('lab.store');
                Route::delete('/{project}/files/{file}', [Student\PortfolioController::class, 'removeFile'])->name('files.destroy');
                Route::post('/{project}/submit', [Student\PortfolioController::class, 'submit'])->name('submit');
                Route::post('/{project}/reopen', [Student\PortfolioController::class, 'reopen'])->name('reopen');
                Route::put('/{project}/visibility', [Student\PortfolioController::class, 'visibility'])->name('visibility');
            });
        });
        Route::get('/offline', fn () => Inertia::render('Student/Offline/Index'))->name('offline');

        // 13. Profile Settings
        Route::get('/profile', [Student\ProfileController::class, 'index'])->name('profile');
        Route::post('/profile', [Student\ProfileController::class, 'update'])->middleware('throttle:30,1')->name('profile.update');
        Route::post('/profile/requests', [Student\ProfileController::class, 'ask'])->middleware('throttle:10,1')->name('profile.requests.store');
        Route::delete('/profile/requests/{asked}', [Student\ProfileController::class, 'withdraw'])->middleware('throttle:10,1')->name('profile.requests.destroy');
        Route::post('/profile/card/code', [Student\ProfileController::class, 'newCode'])->middleware('throttle:10,1')->name('profile.card.code');
        Route::post('/profile/card/lost', [Student\ProfileController::class, 'lostCard'])->middleware('throttle:5,1')->name('profile.card.lost');
        Route::get('/profile/history.csv', [Student\ProfileController::class, 'exportHistory'])->name('profile.history');
        Route::get('/settings', [Student\SettingsController::class, 'index'])->name('settings');
        Route::post('/settings/password', [Student\SettingsController::class, 'password'])->middleware('throttle:6,1')->name('settings.password');
        Route::delete('/settings/devices', [Student\SettingsController::class, 'signOutDevice'])->middleware('throttle:20,1')->name('settings.devices.destroy');

        // Route Aliases for Direct Dashboard Links
        Route::get('/materials', [Student\LearningController::class, 'content'])->name('materials');
        Route::redirect('/learning-content/resources', '/student/content')->name('learning-content.resources');

        // 15. Student Preferences (sidebar_collapsed, theme, locale)
        Route::patch('/preferences', [Student\PreferenceController::class, 'update'])->name('preferences.update');

        // 16. Student Daily Goals (Database CRUD)
        Route::get('/goals', [Student\DashboardController::class, 'getGoals'])->name('goals.index');
        Route::post('/goals', [Student\DashboardController::class, 'storeGoal'])->name('goals.store');
        Route::patch('/goals/{goal}', [Student\DashboardController::class, 'toggleGoal'])->name('goals.toggle');
        Route::delete('/goals/{goal}', [Student\DashboardController::class, 'destroyGoal'])->name('goals.destroy');
    });

    // Student Content Documents API (Session + Role protected)
    Route::middleware(['role:student'])->prefix('api/student/content')->name('api.student.content.')->group(function () {
        Route::get('/', [Student\StudentContentApiController::class, 'index'])->name('index');
        Route::post('/{contentKey}/view', [Student\StudentContentApiController::class, 'markViewed'])->middleware('throttle:60,1')->name('view');
        Route::post('/{contentKey}/bookmark', [Student\StudentContentApiController::class, 'toggleBookmark'])->middleware('throttle:60,1')->name('bookmark');
        Route::get('/{contentKey}/download', [Student\StudentContentApiController::class, 'download'])->name('download');
        Route::get('/lib-{item}/cover', [Student\StudentContentApiController::class, 'cover'])->whereNumber('item')->name('cover');
    });

    // Work handed in by students; the controller checks who may open it.
    Route::get('/portfolio-files/{file}', [\App\Http\Controllers\PortfolioFileController::class, 'show'])->whereNumber('file')->name('portfolio-files.show');
    Route::get('/assignment-files/{submission}', [\App\Http\Controllers\AssignmentFileController::class, 'show'])->name('assignment-files.show');

    Route::middleware(['role:student'])->prefix('api/student/assignments')->name('api.student.assignments.')->group(function () {
        Route::get('/summary', [Student\AssignmentController::class, 'apiSummary'])->name('summary');
        Route::get('/', [Student\AssignmentController::class, 'apiIndex'])->name('index');
        Route::get('/{assignment}', [Student\AssignmentController::class, 'apiShow'])->name('show');
        Route::post('/{assignment}/submit', [Student\AssignmentController::class, 'apiSubmit'])
            ->middleware('throttle:20,1')
            ->name('submit');
    });
});

// Direct Telegram Bot Webhook routes (supporting endpoints without /api prefix)
Route::match(['get', 'post'], '/telegram/webhook', [\App\Http\Controllers\Auth\TelegramAuthController::class, 'handleWebhook']);
Route::match(['get', 'post'], '/telegram-webhook', [\App\Http\Controllers\Auth\TelegramAuthController::class, 'handleWebhook']);
Route::match(['get', 'post'], '/webhook/telegram', [\App\Http\Controllers\Auth\TelegramAuthController::class, 'handleWebhook']);



