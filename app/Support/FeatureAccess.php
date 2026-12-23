<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Http\Request;

/**
 * Which student and teacher addresses need a permission from Admin > Roles & Permissions.
 *
 * The sidebars hide the matching rows (studentNav.ts and teacherNav.ts in resources/js/Components);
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
        'teacher/question-bank' => ['Create Quiz'],
        'teacher/courses/{course}/quizzes' => ['Create Quiz'],
        'teacher/courses/{course}/pretest' => ['Create Quiz'],
        'teacher/courses/{course}/practice-quiz' => ['Create Quiz'],
        'teacher/courses/{course}/posttest' => ['Create Quiz'],
        'teacher/courses/{course}/assignments' => ['Create Quiz'],
        'teacher/courses/{course}/coding-assessments' => ['Create Quiz'],

        'teacher/reports' => ['View Own Analytics'],
        'teacher/progress' => ['View Own Analytics'],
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
        'teacher/progress/send-reminder' => ['Send Notifications'],
    ];

    public static function allows(Request $request): bool
    {
        $role = (string) $request->user()?->role;

        // The route's own address, so spelling tricks in the typed one do not matter.
        return self::grants($role, self::permissionsFor($role, (string) $request->route()?->uri(), $request->isMethodSafe()));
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
     * @return list<string>
     */
    private static function match(array $rules, string $uri): array
    {
        $best = '';
        foreach (array_keys($rules) as $start) {
            if (strlen($start) > strlen($best) && ($uri === $start || str_starts_with($uri, $start.'/'))) {
                $best = $start;
            }
        }

        return $best === '' ? [] : $rules[$best];
    }
}
