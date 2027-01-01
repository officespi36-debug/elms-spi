<?php

namespace App\Services;

use App\Models\Course;
use App\Models\Enrollment;
use App\Models\LabRun;
use App\Models\SkillAttempt;
use App\Models\SkillExercise;
use App\Models\User;
use App\Support\FeatureAccess;
use App\Support\InstitutionSetup;
use App\Support\LabTools;
use App\Support\Programs;
use Illuminate\Support\Facades\Cache;

/**
 * "For you" on the three dashboards: what to open next, from the answers to the first questions and real
 * records. A student's own AI plan (StartPlanService) comes first; the rest are fixed rules on our own server.
 */
class PersonalPlanService
{
    /** What a goal puts first. */
    private const ORDER = [
        'job' => ['lab', 'course', 'skill'],
        'grades' => ['skill', 'course', 'lab'],
        'project' => ['lab', 'skill', 'course'],
        'basics' => ['course', 'skill', 'lab'],
    ];
    private const LEVELS = ['beginner' => 0, 'middle' => 1, 'advanced' => 2];

    public function __construct(private OnboardingService $onboarding, private StartPlanService $start) {}

    public static function forget(User $user): void
    {
        Cache::forget(self::cacheKey($user));
    }

    /** With the major in it, so a changed major never shows the old program. */
    private static function cacheKey(User $user): string
    {
        return "personal_plan.{$user->id}.".($user->major_id ?? 0);
    }

    /** @return list<array<string, mixed>> at most three; empty until the questions are answered */
    public function of(User $user): array
    {
        // Shown as it is for up to ten minutes, then read again after the page was sent.
        return rescue(fn () => Cache::flexible(self::cacheKey($user), [600, 6 * 3600], fn () => match ($user->role) {
            'student' => $this->forStudent($user),
            'teacher' => $this->forTeacher($user),
            'admin' => $this->forAdmin($user),
            default => [],
        }), []);
    }

    private function forStudent(User $student): array
    {
        $answers = $this->onboarding->answers($student);
        $program = Programs::of($student);
        if (! $answers || ! $program) {
            return [];
        }
        $level = self::LEVELS[$answers['level']] ?? 0;
        $cards = [
            'lab' => fn () => FeatureAccess::grants('student', ['Use Practice Lab']) ? $this->lab($student, $program, $level) : null,
            'skill' => fn () => $this->exercise($student, $program, $level),
            'course' => fn () => FeatureAccess::grants('student', ['View Courses']) ? $this->course($student, $program) : null,
        ];

        $planned = array_slice(rescue(fn () => $this->start->cards($student), []), 0, 3);
        if (count($planned) === 3) {
            return $planned;
        }
        $rules = array_filter(array_map(fn (string $kind) => $cards[$kind](), self::ORDER[$answers['goal']] ?? self::ORDER['basics']));

        return array_slice([...$planned, ...array_filter($rules, fn (array $card) => ! in_array($card['href'], array_column($planned, 'href'), true))], 0, 3);
    }

    /** The first lab of the student's level that was not tried yet, then the harder ones, then the easier ones. */
    private function lab(User $student, string $program, int $level): ?array
    {
        PracticeWorkService::ready();
        $tried = LabRun::where('user_id', $student->id)->distinct()->pluck('tool')->all();
        $labs = array_filter(LabTools::open(), fn (array $lab) => $lab['program'] === $program && ! in_array($lab['code'], $tried, true));
        usort($labs, fn (array $a, array $b) => self::far($a['level'], $level) <=> self::far($b['level'], $level));

        return $labs ? [
            'kind' => 'lab', 'code' => $labs[0]['code'], 'km' => $labs[0]['km'], 'en' => $labs[0]['en'], 'href' => $labs[0]['href'],
            'why' => ['km' => 'បន្ទប់អនុវត្តដែលអ្នកមិនទាន់សាក', 'en' => 'A lab you have not tried yet'],
        ] : null;
    }

    private function exercise(User $student, string $program, int $level): ?array
    {
        SkillPracticeService::ready();
        $done = SkillAttempt::where('student_id', $student->id)->where('status', 'completed')->distinct()->pluck('exercise_id');
        $levels = ['easy' => 0, 'medium' => 1, 'hard' => 2];
        $next = SkillExercise::where('program', strtolower($program))->where('is_published', true)->whereNotIn('id', $done)->orderBy('id')
            ->get(['id', 'slug', 'title', 'title_en', 'difficulty', 'estimated_minutes'])
            ->sortBy(fn (SkillExercise $row) => self::far($levels[$row->difficulty] ?? 1, $level))->first();

        return $next ? [
            'kind' => 'skill', 'km' => $next->title, 'en' => $next->title_en ?: $next->title, 'href' => "/student/skill-practice/{$next->slug}",
            'why' => ['km' => "លំហាត់អនុវត្តជំនាញ {$next->estimated_minutes} នាទី", 'en' => "Skill exercise, {$next->estimated_minutes} minutes"],
        ] : null;
    }

    private function course(User $student, string $program): ?array
    {
        $course = Course::where('status', 'published')->whereIn('major_id', Programs::majorIds($program))
            ->whereNotIn('id', Enrollment::where('student_id', $student->id)->select('course_id'))
            ->orderBy('id')->first(['id', 'title', 'title_kh']);

        return $course ? [
            'kind' => 'course', 'km' => $course->title_kh ?: $course->title, 'en' => $course->title, 'href' => "/student/courses/{$course->id}",
            'why' => ['km' => 'វគ្គក្នុងជំនាញរបស់អ្នក មិនទាន់ចុះឈ្មោះ', 'en' => 'In your program, not enrolled yet'],
        ] : null;
    }

    /** Distance to the student's level; a harder one comes before an easier one that is equally far. */
    private static function far(int $of, int $level): int
    {
        return abs($of - $level) * 2 - ($of > $level ? 1 : 0);
    }

    private function forTeacher(User $teacher): array
    {
        $answers = $this->onboarding->answers($teacher);
        $programs = implode(', ', array_map(fn (string $key) => Programs::ALL[$key]['km'], $taught = OnboardingService::programsOf($teacher)));
        $english = implode(', ', array_map(fn (string $key) => Programs::ALL[$key]['en'], $taught));
        $ai = InstitutionSetup::has('ai_teaching');
        $tools = [
            'plan' => ['ai', 'រៀបចំផែនការបង្រៀនជាមួយ AI', 'Plan a lesson with AI', '/teacher/content?tab=ai-content', 'Upload Content', $ai],
            'content' => ['lesson', 'បន្ថែមមាតិកាមេរៀន', 'Add lesson content', '/teacher/content?tab=videos', 'Upload Content', true],
            'quiz' => ['quiz', 'បង្កើតកម្រងសំណួរ', 'Create a quiz', '/teacher/assessment?tab=quizzes', 'Create Quiz', true],
            'lab' => ['lab', 'បន្ទប់អនុវត្តតាមជំនាញ', 'Labs of your programs', '/teacher/practice-labs', 'Create Quiz', $taught !== []],
            'assignment' => ['assignment', 'កិច្ចការ និងដាក់ពិន្ទុ', 'Assignments and grading', '/teacher/assessment?tab=assignments', 'Create Quiz', true],
        ];
        $goals = ['theory' => 'content', 'practice' => 'lab', 'project' => 'assignment', 'assessment' => 'quiz'];
        $wanted = array_unique([...($answers['help'] ?? []), ...array_map(fn (string $goal) => $goals[$goal] ?? '', $answers['goal'] ?? [])]);
        $cards = [];
        foreach ($wanted as $key) {
            if (! isset($tools[$key]) || ! $tools[$key][5] || ! FeatureAccess::grants('teacher', [$tools[$key][4]])) {
                continue;
            }
            $cards[] = ['kind' => $tools[$key][0], 'km' => $tools[$key][1], 'en' => $tools[$key][2], 'href' => $tools[$key][3], 'why' => $key === 'lab'
                ? ['km' => $programs, 'en' => $english] : ['km' => 'តាមអ្វីដែលអ្នកបានជ្រើស', 'en' => 'From what you chose']];
        }

        return array_slice($cards, 0, 3);
    }

    private function forAdmin(User $admin): array
    {
        $tools = [
            'courses' => ['courses', 'អនុម័តវគ្គសិក្សា', 'Course approval', '/admin/course-module/approval'],
            'progress' => ['progress', 'វឌ្ឍនភាពសិក្សា', 'Learning progress', '/admin/progress'],
            'enrollment' => ['id-card', 'ការចុះឈ្មោះ', 'Enrollment', '/admin/enrollment/courses'],
            'security' => ['gear', 'ការចូល និងសុវត្ថិភាព', 'Login and security', '/admin/auth-logs'],
        ];
        $cards = [];
        foreach (InstitutionSetup::get()['goals'] as $goal) {
            if (isset($tools[$goal]) && FeatureAccess::adminMay($admin, ltrim($tools[$goal][3], '/'))) {
                [$kind, $km, $en, $href] = $tools[$goal];
                $cards[] = ['kind' => $kind, 'km' => $km, 'en' => $en, 'href' => $href, 'why' => ['km' => 'គោលដៅដែលបានជ្រើស', 'en' => 'A goal you chose']];
            }
        }

        return array_slice($cards, 0, 3);
    }
}
