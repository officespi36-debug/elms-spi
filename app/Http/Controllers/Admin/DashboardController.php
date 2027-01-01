<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\CourseApprovalHistory;
use App\Models\Notification;
use App\Models\NotificationLog;
use App\Models\User;
use App\Services\AdminDashboardService;
use App\Support\FeatureAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Inertia;

class DashboardController extends Controller
{
    public function __construct(private readonly AdminDashboardService $dashboard)
    {
    }

    public function index(Request $request)
    {
        return Inertia::render('Admin/Dashboard', $this->getDashboardData($request) + [
            'plan' => app(\App\Services\PersonalPlanService::class)->of($request->user()),
            'platform' => \App\Support\PlatformInfo::for($request),
        ]);
    }

    // ── Actions of the alerts. Each one works on exactly the records its alert lists. ──

    public function approveCourses(Request $request)
    {
        // Only what a teacher handed in. A draft is still being written.
        $courses = Course::whereIn('status', AdminDashboardService::PENDING_COURSE)->get(['id', 'title', 'teacher_id']);

        DB::transaction(function () use ($courses, $request) {
            Course::whereKey($courses->modelKeys())->update(['status' => 'published', 'reviewed_at' => now(), 'rejection_note' => null]);
            foreach ($courses as $course) {
                CourseApprovalHistory::create([
                    'course_id' => $course->id,
                    'reviewer_id' => $request->user()->id,
                    'action' => 'approved',
                    'comment' => 'Approved from the admin dashboard.',
                ]);
                if ($course->teacher_id) {
                    Notification::create([
                        'title' => 'វគ្គសិក្សាត្រូវបានអនុម័ត (Course Approved)',
                        'message' => "វគ្គសិក្សា '{$course->title}' របស់អ្នកត្រូវបានអនុម័ត និងផ្សព្វផ្សាយរួចរាល់។",
                        'target' => "user:{$course->teacher_id}",
                    ]);
                }
            }
        });

        Cache::flush();

        return redirect()->back()->with('success', "បានអនុម័តវគ្គសិក្សា {$courses->count()} ដោយជោគជ័យ! (Approved {$courses->count()} courses)");
    }

    public function verifyTeachers(Request $request)
    {
        // Only accounts that wait. A suspended teacher is not let back in from here.
        $updated = $this->dashboard->pendingTeachers()->update([
            'is_active' => true,
            'status' => 'active',
            'email_verified_at' => now(),
        ]);

        Cache::flush();

        return redirect()->back()->with('success', "បានផ្ទៀងផ្ទាត់ និងផ្តល់សិទ្ធិគ្រូបង្រៀន {$updated} នាក់ដោយជោគជ័យ! (Verified {$updated} teachers)");
    }

    public function interveneAtRisk(Request $request)
    {
        // One reminder a day for each student is enough.
        $reminded = NotificationLog::where('type', 'academic_counseling')->where('sent_at', '>=', now()->subDay())
            ->pluck('recipient_email')->flip();
        $students = array_values(array_filter($this->dashboard->atRisk(), fn ($student) => ! $reminded->has($student['email'])));
        $title = 'រំលឹកអំពីការសិក្សា (Study Reminder)';

        foreach (array_chunk($students, 200) as $group) {
            DB::transaction(function () use ($group, $title) {
                Notification::insert(array_map(fn ($student) => [
                    'title' => $title,
                    'message' => ($student['quiz_avg'] !== null
                        ? "ពិន្ទុតេស្តជាមធ្យមរបស់អ្នកគឺ {$student['quiz_avg']}%។ សូមរៀនមេរៀនឡើងវិញ ហើយសាកល្បងម្ដងទៀត។"
                        : "អ្នកមិនបានចូលរៀន {$student['idle_days']} ថ្ងៃហើយ។ សូមបន្តមេរៀនរបស់អ្នក។").' [url:/student/dashboard]',
                    'target' => "user:{$student['id']}",
                    'created_at' => now(),
                    'updated_at' => now(),
                ], $group));
                NotificationLog::insert(array_map(fn ($student) => [
                    'notif_code' => 'NOTIF-RISK-'.Str::upper(Str::random(12)),
                    'channel' => 'in_app',
                    'type' => 'academic_counseling',
                    'title' => $title,
                    'recipient_name' => $student['name'],
                    'recipient_email' => $student['email'],
                    'status' => 'delivered',
                    'sent_at' => now(),
                    'delivered_at' => now(),
                    'created_at' => now(),
                    'updated_at' => now(),
                ], $group));
            });
            foreach ($group as $student) {
                Cache::forget("student_notif_payload_{$student['id']}");
            }
        }

        $count = count($students);

        return redirect()->back()->with('success', $count > 0
            ? "បានផ្ញើសាររំលឹកទៅនិស្សិត {$count} នាក់! (Reminded {$count} students)"
            : 'និស្សិតទាំងអស់បានទទួលសាររំលឹករួចហើយក្នុង ២៤ ម៉ោងនេះ។ (Everyone was already reminded in the last 24 hours)');
    }

    public function broadcastAnnouncement(Request $request)
    {
        $updated = $this->dashboard->waitingAnnouncements()->update([
            'status' => 'sent',
            'scheduled_at' => null, // a later time would keep it hidden
            'sent_count' => User::where('role', 'student')->count(),
        ]);

        Cache::flush();

        return redirect()->back()->with('success', "បានផ្សព្វផ្សាយសេចក្តីប្រកាស {$updated} ដោយជោគជ័យ! (Sent {$updated} announcements)");
    }

    public function exportReport()
    {
        $courses = Course::with(['major:id,name,code', 'teacher:id,name'])
            ->withCount('enrollments')
            ->get();

        $csv = "Course ID,Course Name,Major,Teacher,Status,Enrollments\n";
        foreach ($courses as $c) {
            $majorName = $c->major?->name ?? 'N/A';
            $teacherName = $c->teacher?->name ?? 'N/A';
            $csv .= "{$c->id},\"{$c->title}\",\"{$majorName}\",\"{$teacherName}\",{$c->status},{$c->enrollments_count}\n";
        }

        return response($csv, 200, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="spilms-dashboard-report-' . date('Y-m-d') . '.csv"',
        ]);
    }

    // ── API Endpoints ──────────────────────────────────────────────

    public function apiSummary(Request $request)
    {
        $stats = $this->getDashboardData($request)['stats'];

        return response()->json([
            'students' => $stats['total_students'],
            'teachers' => $stats['total_teachers'],
            'courses' => $stats['total_courses'],
            'majors' => $this->dashboard->data()['academicStructure']['majors'],
            'completion_rate' => $stats['completion_rate'],
            'at_risk_students' => $stats['at_risk_students'],
        ]);
    }

    public function apiKpis(Request $request)
    {
        return response()->json($this->getDashboardData($request)['stats']);
    }

    public function apiEnrollmentChart(Request $request)
    {
        return response()->json($this->getDashboardData($request)['enrollmentChartData']);
    }

    public function apiPaymentOverview(Request $request)
    {
        return response()->json([]);
    }

    public function apiStudentsByMajor(Request $request)
    {
        return response()->json($this->getDashboardData($request)['studentsByMajor']);
    }

    public function apiRecentActivities(Request $request)
    {
        return response()->json($this->getDashboardData($request)['recentActivities']);
    }

    public function apiSystemStatus(Request $request)
    {
        DB::select('select 1'); // answers with an error when the database is down

        return response()->json(['api_server' => 'Online', 'database' => 'Healthy']);
    }

    public function apiAlerts(Request $request)
    {
        return response()->json($this->getDashboardData($request)['adminAlerts']);
    }

    public function apiTopCourses(Request $request)
    {
        return response()->json($this->getDashboardData($request)['topCourses']);
    }

    private function getDashboardData(Request $request): array
    {
        $data = $this->dashboard->data();

        // An alert names people and leads to a change, so only who may make the change sees it.
        $needs = [
            'at_risk' => 'admin/dashboard/intervene-at-risk',
            'courses_review' => 'admin/dashboard/approve-courses',
            'teachers_review' => 'admin/dashboard/verify-teachers',
            'announcements' => 'admin/dashboard/broadcast-announcement',
        ];
        $data['adminAlerts'] = array_values(array_filter(
            $data['adminAlerts'],
            fn ($alert) => FeatureAccess::adminMay($request->user(), $needs[$alert['type']], false),
        ));
        [$period, $date] = array_map(fn ($name) => is_string($request->query($name)) ? $request->query($name) : null, ['period', 'date']);
        $data['period'] = $this->dashboard->period($period ?? 'month', $date);

        return $data;
    }

    /**
     * Unified Global Search for Navbar Command Palette & Search Bar
     */
    public function apiGlobalSearch(Request $request)
    {
        $answer = $this->globalSearch($request)->getData(true);

        // Only what this administrator may open.
        $admin = $request->user();
        $may = fn (string $url) => FeatureAccess::adminMay($admin, ltrim(strtok($url, '?'), '/'));
        foreach ($answer['results'] as $group => $rows) {
            $answer['results'][$group] = array_values(array_filter($rows, fn ($row) => $may($row['url'])));
        }

        return response()->json($answer);
    }

    private function globalSearch(Request $request): \Illuminate\Http\JsonResponse
    {
        $q = trim((string) $request->input('q', ''));

        $pages = [
            ['title' => 'Dashboard', 'title_km' => 'ផ្ទាំងគ្រប់គ្រង', 'category' => 'Overview', 'url' => '/admin/dashboard', 'icon' => 'dashboard'],
            ['title' => 'Students', 'title_km' => 'និស្សិត / សិស្ស', 'category' => 'User Management', 'url' => '/admin/user-management/students', 'icon' => 'users'],
            ['title' => 'Teachers', 'title_km' => 'សាស្ត្រាចារ្យ / គ្រូ', 'category' => 'User Management', 'url' => '/admin/user-management/teachers', 'icon' => 'users'],
            ['title' => 'Administrators', 'title_km' => 'អ្នកគ្រប់គ្រងប្រព័ន្ធ', 'category' => 'User Management', 'url' => '/admin/user-management/administrators', 'icon' => 'users'],
            ['title' => 'All Courses', 'title_km' => 'វគ្គសិក្សាទាំងអស់', 'category' => 'Course Management', 'url' => '/admin/course-module/all', 'icon' => 'courses'],
            ['title' => 'Course Approval', 'title_km' => 'អនុម័តវគ្គសិក្សា', 'category' => 'Course Management', 'url' => '/admin/course-module/approval', 'icon' => 'courses'],
            ['title' => 'Enrollments', 'title_km' => 'ការចុះឈ្មោះវគ្គសិក្សា', 'category' => 'Enrollment', 'url' => '/admin/enrollment/courses', 'icon' => 'enrollment'],
            ['title' => 'Departments', 'title_km' => 'ដេប៉ាតឺម៉ង់', 'category' => 'Academic Structure', 'url' => '/admin/academic-structure/departments', 'icon' => 'academics'],
            ['title' => 'Majors', 'title_km' => 'ជំនាញឯកទេស (5 Majors)', 'category' => 'Academic Structure', 'url' => '/admin/academic-structure/majors', 'icon' => 'academics'],
            ['title' => 'Subjects', 'title_km' => 'មុខវិជ្ជា', 'category' => 'Academic Structure', 'url' => '/admin/academic-structure/subjects', 'icon' => 'academics'],
            ['title' => 'Academic Years', 'title_km' => 'ឆ្នាំសិក្សា', 'category' => 'Academic Structure', 'url' => '/admin/academic-structure/academic-years', 'icon' => 'academics'],
            ['title' => 'Quizzes & Assignments', 'title_km' => 'កម្រងសំណួរ & កិច្ចការ', 'category' => 'Assessment', 'url' => '/admin/quizzes', 'icon' => 'assessment'],
            ['title' => 'Student Progress', 'title_km' => 'វឌ្ឍនភាពនិស្សិត', 'category' => 'Learning & Progress', 'url' => '/admin/progress?tab=student', 'icon' => 'progress'],
            ['title' => 'Course Analytics & Reports', 'title_km' => 'របាយការណ៍ & ស្ថិតិ', 'category' => 'Analytics', 'url' => '/admin/reports?tab=courses', 'icon' => 'analytics'],
            ['title' => 'AI Recommendations', 'title_km' => 'ការគ្រប់គ្រង AI', 'category' => 'AI Management', 'url' => '/admin/ai-rules?tab=rules', 'icon' => 'ai'],
            ['title' => 'Announcements', 'title_km' => 'សេចក្តីប្រកាស', 'category' => 'Communication', 'url' => '/admin/notifications/announcements', 'icon' => 'announcement'],
            ['title' => 'System Settings', 'title_km' => 'ការកំណត់ប្រព័ន្ធ', 'category' => 'Settings', 'url' => '/admin/settings', 'icon' => 'settings'],
            ['title' => 'Login Security & Auth Logs', 'title_km' => 'សុវត្ថិភាពការចូល', 'category' => 'Authentication', 'url' => '/admin/auth-logs', 'icon' => 'auth'],
        ];

        if ($q === '') {
            $recentCourses = Course::latest()->limit(4)->get(['id', 'code', 'title'])->map(function ($c) {
                return [
                    'id' => $c->id,
                    'title' => $c->title,
                    'code' => $c->code ?: 'CRS-' . $c->id,
                    'url' => '/admin/course-module/all?search=' . urlencode($c->title),
                ];
            });

            $recentStudents = User::where('role', 'student')->latest()->limit(4)->get(['id', 'name', 'email', 'student_code'])->map(function ($s) {
                return [
                    'id' => $s->id,
                    'name' => $s->name,
                    'subtitle' => $s->student_code ?: $s->email,
                    'url' => '/admin/user-management/students?search=' . urlencode($s->name),
                ];
            });

            $recentTeachers = User::where('role', 'teacher')->latest()->limit(4)->get(['id', 'name', 'email'])->map(function ($t) {
                return [
                    'id' => $t->id,
                    'name' => $t->name,
                    'subtitle' => $t->email,
                    'url' => '/admin/user-management/teachers?search=' . urlencode($t->name),
                ];
            });

            return response()->json([
                'query' => '',
                'results' => [
                    'pages' => array_slice($pages, 0, 8),
                    'courses' => $recentCourses,
                    'students' => $recentStudents,
                    'teachers' => $recentTeachers,
                ]
            ]);
        }

        $matchedPages = array_values(array_filter($pages, function ($p) use ($q) {
            return stripos($p['title'], $q) !== false
                || stripos($p['title_km'], $q) !== false
                || stripos($p['category'], $q) !== false;
        }));

        $matchedCourses = Course::where(function ($builder) use ($q) {
            $builder->where('title', 'like', "%{$q}%")
                ->orWhere('code', 'like', "%{$q}%")
                ->orWhere('description', 'like', "%{$q}%");
        })->limit(6)->get(['id', 'code', 'title'])->map(function ($c) {
            return [
                'id' => $c->id,
                'title' => $c->title,
                'code' => $c->code ?: 'CRS-' . $c->id,
                'url' => '/admin/course-module/all?search=' . urlencode($c->title),
            ];
        });

        $matchedStudents = User::where('role', 'student')->where(function ($builder) use ($q) {
            $builder->where('name', 'like', "%{$q}%")
                ->orWhere('email', 'like', "%{$q}%")
                ->orWhere('student_code', 'like', "%{$q}%")
                ->orWhere('phone', 'like', "%{$q}%");
        })->limit(6)->get(['id', 'name', 'email', 'student_code'])->map(function ($s) {
            return [
                'id' => $s->id,
                'name' => $s->name,
                'subtitle' => $s->student_code ?: $s->email,
                'url' => '/admin/user-management/students?search=' . urlencode($s->name),
            ];
        });

        $matchedTeachers = User::where('role', 'teacher')->where(function ($builder) use ($q) {
            $builder->where('name', 'like', "%{$q}%")
                ->orWhere('email', 'like', "%{$q}%")
                ->orWhere('phone', 'like', "%{$q}%");
        })->limit(6)->get(['id', 'name', 'email'])->map(function ($t) {
            return [
                'id' => $t->id,
                'name' => $t->name,
                'subtitle' => $t->email,
                'url' => '/admin/user-management/teachers?search=' . urlencode($t->name),
            ];
        });

        return response()->json([
            'query' => $q,
            'results' => [
                'pages' => $matchedPages,
                'courses' => $matchedCourses,
                'students' => $matchedStudents,
                'teachers' => $matchedTeachers,
            ]
        ]);
    }
}
