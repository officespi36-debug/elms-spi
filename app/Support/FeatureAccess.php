<?php

namespace App\Support;

use App\Models\Setting;
use App\Models\User;
use Illuminate\Http\Request;

/**
 * Which student, teacher and admin addresses need a permission from Admin > Roles & Permissions.
 *
 * The sidebars hide the matching rows (studentNav.ts, teacherNav.ts and adminNav.ts in resources/js/Components);
 * keep them in step.
 *
 * Route address => permissions needed. The longest matching start wins, so a more precise
 * line can open (an empty list) what a shorter one closes.
 */
class FeatureAccess
{
    private const STUDENT = [
        // Courses and lessons
        'student/browse' => ['View Courses'],
        'student/courses' => ['View Courses'],
        'student/my-courses' => ['View Courses'],
        'student/my courses' => ['View Courses'],
        'student/my_courses' => ['View Courses'],
        'student/learn' => ['View Courses'],
        'student/lessons' => ['View Courses'],
        'student/comments' => ['View Courses'],
        'student/enrollments' => ['View Courses'],
        'api/student/courses' => ['View Courses'],
        'api/student/lessons' => ['View Courses'],
        'student/lessons/{lesson}/resources' => ['View Courses', 'Download Content'],
        'api/v1/offline/course' => ['View Courses', 'Download Content'],

        // Learning resources
        'student/content' => ['Download Content'],
        'student/materials' => ['Download Content'],
        'student/learning-content' => ['Download Content'],
        'api/student/content' => ['Download Content'],

        // Quizzes. Results the student already has, and assignments, stay open.
        'student/quiz' => ['Take Quiz'],
        'student/quizzes' => ['Take Quiz'],
        'student/quizzes/scores' => [],
        'student/quizzes/history' => [],
        'student/quizzes/assignments' => [],
        'student/ai-path/weak-topics/{topic}/practice-quiz' => ['Take Quiz'],
        'api/v1/sync/quiz-attempt' => ['Take Quiz'],
        'api/v1/token/sync/quiz-attempt' => ['Take Quiz'],

        // Practice lab and AI assistant
        'student/practice-lab' => ['Use Practice Lab'],
        'student/practice-lab/ai' => ['Use Practice Lab', 'Use AI Assistant'],
        'student/ai-tutor' => ['Use AI Assistant'],
        'student/ai' => ['Use AI Assistant'],
        'student/api/ai-tutor' => ['Use AI Assistant'],
        'student/learn/ai-tutor' => ['View Courses', 'Use AI Assistant'],
        'api/ai' => ['Use AI Assistant'],

        // Own progress. The study timer keeps recording, whatever the student may view.
        'student/progress' => ['View Own Analytics'],
        'api/student/learning-time' => ['View Own Analytics'],
        'api/student/learning-time/start' => [],
        'api/student/learning-time/heartbeat' => [],
        'api/student/learning-time/pause' => [],
        'api/student/learning-time/stop' => [],
    ];

    private const TEACHER = [
        'teacher/courses' => ['View Courses'],
        'teacher/courses/create' => ['Create Courses'],
        'teacher/modules' => ['View Courses'],
        'teacher/lessons' => ['View Courses'],

        'teacher/content' => ['Upload Content'],
        'teacher/content-delivery' => ['Upload Content'],
        'teacher/contents' => ['Upload Content'],
        'teacher/chapters' => ['Upload Content'],
        'teacher/courses/{course}/content' => ['Upload Content'],

        'teacher/assessment' => ['Create Quiz'],
        'teacher/quizzes' => ['Create Quiz'],
        'teacher/questions' => ['Create Quiz'],
        'teacher/quiz-attempts' => ['Create Quiz'],
        'teacher/assignments' => ['Create Quiz'],
        'teacher/submissions' => ['Create Quiz'],
        'teacher/practice-work' => ['Create Quiz'],
        'teacher/sensors' => ['Create Quiz'],
        'teacher/question-bank' => ['Create Quiz'],
        'teacher/courses/{course}/quizzes' => ['Create Quiz'],
        'teacher/courses/{course}/pretest' => ['Create Quiz'],
        'teacher/courses/{course}/practice-quiz' => ['Create Quiz'],
        'teacher/courses/{course}/posttest' => ['Create Quiz'],
        'teacher/courses/{course}/assignments' => ['Create Quiz'],
        'teacher/courses/{course}/coding-assessments' => ['Create Quiz'],
        'api/ai/generate-quiz' => ['Create Quiz'],

        'teacher/reports' => ['View Own Analytics'],
        'teacher/quiz-results' => ['View Own Analytics'],
        'teacher/courses/{course}/quiz-results' => ['View Own Analytics'],
    ];

    /** Needed as well when something is changed, not only viewed. */
    private const TEACHER_CHANGES = [
        'teacher/courses' => ['Create Courses'],
        'teacher/modules' => ['Create Courses'],
        'teacher/lessons' => ['Create Courses'],
        'teacher/ai' => ['Create Courses'],
        'teacher/ai/generate-quiz' => ['Create Quiz'],
        'teacher/courses/{course}/quizzes' => [],
        'teacher/courses/{course}/pretest' => [],
        'teacher/courses/{course}/practice-quiz' => [],
        'teacher/courses/{course}/posttest' => [],
        'teacher/courses/{course}/assignments' => [],
        'teacher/courses/{course}/coding-assessments' => [],
        'teacher/courses/videos' => ['Upload Content'],
        'teacher/courses/materials' => ['Upload Content'],
        'teacher/courses/labs' => ['Upload Content'],
        'teacher/courses/ai' => ['Upload Content'],
        'teacher/courses/{course}/videos' => ['Upload Content'],
        'teacher/courses/{course}/materials' => ['Upload Content'],
        'teacher/courses/{course}/pdfs' => ['Upload Content'],
        'teacher/courses/{course}/slides' => ['Upload Content'],
        'teacher/courses/{course}/downloads' => ['Upload Content'],
        'teacher/courses/{course}/ai-content' => ['Upload Content'],
        'teacher/courses/{course}/ai' => ['Upload Content'],
        'teacher/courses/{course}/labs' => ['Upload Content'],
        'teacher/courses/{course}/lessons' => ['Upload Content'],
        'teacher/discussions/announcement' => ['Send Notifications'],
    ];

    /** Marks what only an administrator with full access may open. */
    private const FULL = ['*'];

    /** An admin address that is not listed is for full administrators only. */
    private const ADMIN = [
        'admin/dashboard' => ['View Dashboard'],
        'admin/dashboard/approve-courses' => ['Approve Courses'],
        'admin/dashboard/verify-teachers' => ['Manage Users'],
        'admin/dashboard/intervene-at-risk' => ['Send Notifications'],
        'admin/dashboard/broadcast-announcement' => ['Send Notifications'],
        'admin/dashboard/export-report' => ['View All Analytics'],
        'admin/api' => ['View Dashboard'],
        'admin/api/global-search' => [], // the answer holds only what the administrator may open
        'api/admin/dashboard' => ['View Dashboard'],
        'api/admin/dashboard/global-search' => [],
        'admin/profile' => [],

        'admin/users' => ['Manage Users'],
        'admin/user-management' => ['Manage Users'],
        'admin/auth/roles' => self::FULL,
        'admin/auth-logs/permissions' => self::FULL,
        'admin/auth-logs/roles' => self::FULL,
        'admin/auth-logs/admin-access' => self::FULL,

        'admin/academic-structure' => ['Manage Academic Structure'],
        'admin/faculties' => ['Manage Academic Structure'],
        'admin/departments' => ['Manage Academic Structure'],
        'admin/subjects' => ['Manage Academic Structure'],
        'admin/course-module' => ['View Courses'],
        'admin/courses' => ['View Courses'],
        'admin/course-module/subjects' => ['Manage Academic Structure'],
        'admin/course-module/approval' => ['Approve Courses'],
        'admin/course-module/approve' => ['Approve Courses'],
        'admin/course-module/reject' => ['Approve Courses'],
        'admin/enrollment' => ['Manage Enrollment'],
        'admin/enrollment/courses/verify-payment' => ['Manage Payments'],

        'admin/quizzes' => ['Create Quiz'],
        'admin/progress' => ['View All Analytics'],
        'admin/reports' => ['View All Analytics'],
        'admin/reports/financials' => ['View All Analytics', 'Manage Payments'],

        'admin/calendar' => ['View Courses'],
        'admin/attendance' => ['View Courses'],
        'admin/discussions/tickets' => ['Manage Support'],
        'admin/discussions/questions' => ['Manage Support'],

        'admin/notifications' => ['Send Notifications'],
        'admin/discussions' => ['Send Notifications'],
        'admin/content' => ['Upload Content'],
        'admin/content-delivery' => ['Upload Content'],

        'admin/ai-rules' => ['Configure AI Rules'],
        'admin/labs' => ['Configure AI Rules'],
        'api/ai' => ['Configure AI Rules'],
        'admin/certificates' => ['Issue Certificate'],

        'admin/settings' => ['System Settings'],
        'admin/auth-logs' => ['System Settings'],
        'admin/auth' => ['System Settings'],
        'admin/payments' => ['Manage Payments'],
    ];

    private const ADMIN_CHANGES = [
        'admin/calendar' => ['Create Courses'],
        'admin/attendance' => ['Manage Support'],
        'admin/course-module' => ['Create Courses'],
        'admin/course-module/subjects' => [],
        'admin/course-module/approve' => [],
        'admin/course-module/reject' => [],
    ];

    /** Work on the whole institution, closed to an administrator of one faculty: always, or only changes. */
    private const WHOLE_INSTITUTION = [
        'admin/settings', 'admin/auth', 'admin/auth-logs', 'admin/ai-rules', 'admin/labs', 'admin/notifications',
        'admin/content', 'admin/content-delivery', 'admin/discussions/reports',
        'admin/dashboard/broadcast-announcement',
    ];
    private const WHOLE_INSTITUTION_CHANGES = [
        'admin/academic-structure/faculties', 'admin/academic-structure/academic-years',
        'admin/academic-structure/semesters', 'admin/certificates/template',
    ];

    public static function allows(Request $request): bool
    {
        $role = (string) $request->user()?->role;
        if ($role === 'admin') {
            return self::adminMay($request->user(), (string) $request->route()?->uri(), $request->isMethodSafe());
        }

        // The route's own address, so spelling tricks in the typed one do not matter.
        return self::grants($role, self::permissionsFor($role, (string) $request->route()?->uri(), $request->isMethodSafe()));
    }

    public static function adminMay(User $admin, string $uri, bool $viewing = true): bool
    {
        $access = AdminAccess::of($admin);
        if ($access['full']) {
            return true;
        }

        $needed = array_merge(
            self::match(self::ADMIN, $uri, self::FULL),
            $viewing ? [] : self::match(self::ADMIN_CHANGES, $uri),
        );
        if (in_array('*', $needed, true) || ($access['faculty_id'] !== null && ! self::facultyMay($uri, $viewing))) {
            return false;
        }

        return $access['permissions'] === null || array_diff($needed, $access['permissions']) === [];
    }

    /** Whether an administrator of one faculty may use an address at all. */
    public static function facultyMay(string $uri, bool $viewing = true): bool
    {
        $closed = $viewing ? self::WHOLE_INSTITUTION : [...self::WHOLE_INSTITUTION, ...self::WHOLE_INSTITUTION_CHANGES];

        return self::match(array_fill_keys($closed, self::FULL), $uri) === [];
    }

    /** @param list<string> $needed */
    public static function grants(string $role, array $needed): bool
    {
        if (! $needed || ! in_array($role, ['student', 'teacher'], true)) {
            return true;
        }

        $granted = Setting::rolePermissions($role); // null: the Admin never saved any, so all is open

        return $granted === null || array_diff($needed, $granted) === [];
    }

    /** @return list<string> */
    public static function permissionsFor(string $role, string $uri, bool $viewing = true): array
    {
        return match ($role) {
            'student' => self::match(self::STUDENT, $uri),
            'teacher' => array_values(array_unique(array_merge(
                self::match(self::TEACHER, $uri),
                $viewing ? [] : self::match(self::TEACHER_CHANGES, $uri),
            ))),
            default => [],
        };
    }

    /**
     * @param array<string, list<string>> $rules
     * @param list<string> $otherwise when no rule fits
     * @return list<string>
     */
    private static function match(array $rules, string $uri, array $otherwise = []): array
    {
        $best = '';
        foreach (array_keys($rules) as $start) {
            if (strlen($start) > strlen($best) && ($uri === $start || str_starts_with($uri, $start.'/'))) {
                $best = $start;
            }
        }

        return $best === '' ? $otherwise : $rules[$best];
    }
}
