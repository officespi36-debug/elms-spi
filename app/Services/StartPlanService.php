<?php

namespace App\Services;

use App\Models\Course;
use App\Models\Enrollment;
use App\Models\LabRun;
use App\Models\OnboardingProfile;
use App\Models\SkillAttempt;
use App\Models\SkillExercise;
use App\Models\User;
use App\Support\FeatureAccess;
use App\Support\LabTools;
use App\Support\OnboardingQuestions;
use App\Support\Programs;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

/**
 * The student's first steps, put in order by the AI from the answers to the first questions. The AI sees no name
 * and may only choose from what is really open in the student's own program; the reasons are our own sentences,
 * of which it names one. Without an answer the fixed rules of PersonalPlanService stay in use.
 */
class StartPlanService
{
    private const LEVELS = ['beginner' => 0, 'middle' => 1, 'advanced' => 2];
    private const LEVEL_WORDS = ['easy', 'medium', 'hard'];
    private const DIFFICULTY = ['easy' => 0, 'medium' => 1, 'hard' => 2];
    /** How many steps fit the hours a week. */
    private const STEPS = ['2' => 4, '4' => 5, '7' => 6, '10' => 8];
    private const SHORT = 15;

    private const WHY = [
        'easy' => ['ងាយសម្រាប់អ្នកទើបចាប់ផ្តើម', 'Easy to start with'],
        'basics' => ['ពង្រឹងចំណេះដឹងមូលដ្ឋាន', 'Strengthens the basics'],
        'job' => ['ជំនាញដែលប្រើក្នុងការងារពិត', 'Used in real jobs'],
        'grades' => ['ជួយឲ្យទទួលបានពិន្ទុល្អ', 'Helps you get good marks'],
        'project' => ['មានប្រយោជន៍សម្រាប់គម្រោងរបស់អ្នក', 'Useful for your own projects'],
        'next' => ['បន្តពីជំហានមុន', 'Follows from the step before'],
        'short' => ['ប្រើពេលខ្លី', 'Takes little time'],
        'harder' => ['ពិបាកជាងមុនបន្តិច ដើម្បីរីកចម្រើន', 'A little harder, to help you grow'],
    ];

    public function __construct(private OnboardingService $onboarding, private AiTutorChatService $ai) {}

    public static function addColumn(): void
    {
        OnboardingService::ready();
        if (! Schema::hasColumn('onboarding_profiles', 'plan')) {
            Schema::table('onboarding_profiles', fn (Blueprint $table) => $table->json('plan')->nullable());
        }
    }

    private static function ready(): void
    {
        StoredFiles::ensure('onboarding_plan', fn () => Schema::hasColumn('onboarding_profiles', 'plan'), self::addColumn(...));
    }

    /** The questions were answered again, so the AI arranges again, also for the same answers. The old plan stays until the new one is there. */
    public function again(User $student): void
    {
        Cache::forget("start_plan_failed.{$student->id}");
        Cache::put("start_plan_again.{$student->id}", 1, 600);
    }

    /** Whether the AI may arrange a plan now: allowed for students, answered, and not yet made since the last answers. */
    public function wanted(User $student): bool
    {
        return FeatureAccess::grants('student', ['Use AI Assistant']) && $this->about($student) !== null
            && ! Cache::has("start_plan_failed.{$student->id}") && (Cache::has("start_plan_again.{$student->id}") || $this->stored($student) === []);
    }

    /** The steps that are still to do, in the order of the AI; empty without a plan. @return list<array<string, mixed>> */
    public function cards(User $student): array
    {
        $steps = $this->stored($student);
        $pool = $steps ? $this->pool($student) : [];

        return array_values(array_filter(array_map(fn (array $step) => isset($pool[$step['key']])
            ? ['ai' => true, 'why' => self::words($step['why'])] + $pool[$step['key']]['card'] : null, $steps)));
    }

    /** What is suggested of one kind, for the page that lists all of it. @return array<string, array{km: string, en: string}> key => reason, in order */
    public function reasons(User $student, string $kind): array
    {
        return rescue(function () use ($student, $kind) {
            $found = [];
            foreach ($this->stored($student) as $step) {
                [$of, $key] = explode(':', $step['key'], 2);
                if ($of === $kind) {
                    $found[$key] = self::words($step['why']);
                }
            }

            return $found;
        }, []);
    }

    /** How many steps a plan for these answers has, for the empty places while the AI works. */
    public function size(User $student): int
    {
        return self::STEPS[$this->about($student)['hours'] ?? ''] ?? 5;
    }

    /** Asks the AI once. @return bool whether there is a plan now */
    public function make(User $student): bool
    {
        if (! $this->wanted($student)) {
            return $this->stored($student) !== [];
        }
        $lock = Cache::lock("start_plan.{$student->id}", 30);
        if (! $lock->get()) {
            return false;
        }
        try {
            Cache::forget("start_plan_again.{$student->id}");
            $about = $this->about($student);
            $pool = $this->pool($student);
            $wanted = min(self::STEPS[$about['hours']] ?? 5, count($pool));
            $steps = [];
            // Two or fewer usable steps are no plan: asked once more, and then the fixed rules do better.
            for ($try = 0; $try < 2 && $wanted && count($steps) < min(3, $wanted); $try++) {
                $said = $this->ask($about, $pool, $wanted);
                if ($said === null) {
                    break; // not reachable now: waiting a second time would only hold the student up
                }
                $steps = $this->read($said, $pool, $about, $wanted);
            }
            if (count($steps) < min(3, $wanted) || ! $steps) {
                Cache::put("start_plan_failed.{$student->id}", 1, 120);

                return false;
            }
            OnboardingProfile::where('user_id', $student->id)->first()?->update(['plan' => ['for' => self::mark($about), 'steps' => $steps, 'at' => now()->toIso8601String()]]);
            PersonalPlanService::forget($student);

            return true;
        } finally {
            $lock->release();
        }
    }

    // ---- Inside

    /** @return list<array{key: string, why: string}> the plan of the present answers; one made for earlier answers does not count */
    private function stored(User $student): array
    {
        $about = $this->about($student);
        if (! $about) {
            return [];
        }
        self::ready();
        $plan = OnboardingProfile::where('user_id', $student->id)->first()?->plan;

        return ($plan['for'] ?? null) === self::mark($about) ? $plan['steps'] : [];
    }

    /** @return array{program: string, goal: string, level: string, hours: string}|null */
    private function about(User $student): ?array
    {
        $answers = $this->onboarding->answers($student);
        $program = Programs::of($student);

        return $answers && $program ? ['program' => $program, 'goal' => (string) $answers['goal'], 'level' => (string) $answers['level'], 'hours' => (string) $answers['hours']] : null;
    }

    private static function mark(array $about): string
    {
        return implode('.', $about);
    }

    /** Everything open to the student that was not done yet. @return array<string, array{level: int, minutes: int|null, card: array<string, mixed>}> */
    private function pool(User $student): array
    {
        $program = Programs::of($student);
        $pool = [];
        if (FeatureAccess::grants('student', ['Use Practice Lab'])) {
            PracticeWorkService::ready();
            $tried = LabRun::where('user_id', $student->id)->distinct()->pluck('tool')->all();
            foreach (LabTools::open() as $lab) {
                if ($lab['program'] === $program && ! in_array($lab['code'], $tried, true)) {
                    $pool["lab:{$lab['code']}"] = ['level' => $lab['level'], 'minutes' => null,
                        'card' => ['kind' => 'lab', 'code' => $lab['code'], 'km' => $lab['km'], 'en' => $lab['en'], 'href' => $lab['href']]];
                }
            }
        }
        SkillPracticeService::ready();
        $done = SkillAttempt::where('student_id', $student->id)->where('status', 'completed')->select('exercise_id');
        foreach (SkillExercise::where('program', strtolower($program))->where('is_published', true)->whereNotIn('id', $done)->orderBy('id')
            ->get(['id', 'slug', 'title', 'title_en', 'difficulty', 'estimated_minutes']) as $row) {
            $pool["skill:{$row->slug}"] = ['level' => self::DIFFICULTY[$row->difficulty] ?? 1, 'minutes' => (int) $row->estimated_minutes,
                'card' => ['kind' => 'skill', 'km' => $row->title, 'en' => $row->title_en ?: $row->title, 'href' => "/student/skill-practice/{$row->slug}"]];
        }
        if (FeatureAccess::grants('student', ['View Courses'])) {
            foreach (Course::where('status', 'published')->whereIn('major_id', Programs::majorIds($program))
                ->whereNotIn('id', Enrollment::where('student_id', $student->id)->select('course_id'))->orderBy('id')->limit(6)->get(['id', 'title', 'title_kh']) as $course) {
                $pool["course:{$course->id}"] = ['level' => 0, 'minutes' => null,
                    'card' => ['kind' => 'course', 'km' => $course->title_kh ?: $course->title, 'en' => $course->title, 'href' => "/student/courses/{$course->id}"]];
            }
        }

        return $pool;
    }

    private function ask(array $about, array $pool, int $wanted): ?string
    {
        $say = fn (string $key) => collect(OnboardingQuestions::all('student')[$key]['options'])->firstWhere('key', $about[$key])['en'] ?? $about[$key];
        $lines = [];
        foreach ($this->fitting($pool, $about) as $key => $row) {
            $lines[] = "{$key} | {$row['card']['en']} | ".($row['card']['kind'] === 'course' ? 'course' : self::LEVEL_WORDS[$row['level']]).($row['minutes'] ? " | {$row['minutes']} min" : '');
        }

        return $this->ai->quickText(
            'You arrange the first steps of a new student at a university in Cambodia. Choose only from the list and copy each key exactly. '
            .'Put them in a sensible learning order: what is needed first comes first, easier before harder, close to the level of the student, and what serves the goal early. A confident student needs no introduction or basics. '
            .'Mix labs (lab:), exercises (skill:) and at most one course (course:). '
            .'For every step name one reason from: easy, basics, job, grades, project, next, short, harder. '
            .'Answer with JSON only: {"steps":[{"key":"...","why":"..."}]}',
            'Program: '.Programs::ALL[$about['program']]['en']."\nGoal: {$say('goal')}\nLevel: {$say('level')}\nTime: {$say('hours')} a week\nNumber of steps: {$wanted}\n\nList (key | name | level | time):\n".implode("\n", $lines),
            500, 12
        );
    }

    /** Hard work is not offered to a beginner, nor the easiest to somebody confident, unless little else is left. */
    private function fitting(array $pool, array $about): array
    {
        $level = self::LEVELS[$about['level']] ?? 0;
        $near = array_filter($pool, fn (array $row) => $row['card']['kind'] === 'course' || abs($row['level'] - $level) < 2);

        return count($near) >= 4 ? $near : $pool;
    }

    /** Only known keys, once each, and only reasons that are true. @return list<array{key: string, why: string}> */
    private function read(string $said, array $pool, array $about, int $wanted): array
    {
        $json = preg_match('/\{.*\}/s', $said, $found) ? json_decode($found[0], true) : null;
        $fit = $this->fitting($pool, $about);
        $steps = [];
        $courses = 0;
        foreach (is_array($json['steps'] ?? null) ? $json['steps'] : [] as $step) {
            $key = is_array($step) && is_string($step['key'] ?? null) ? trim(explode('|', $step['key'])[0]) : ''; // sometimes the whole line is copied
            if (! isset($fit[$key]) || isset($steps[$key]) || count($steps) >= $wanted || ($fit[$key]['card']['kind'] === 'course' && $courses++)) {
                continue;
            }
            $steps[$key] = ['key' => $key, 'why' => $this->reason(is_string($step['why'] ?? null) ? $step['why'] : '', $fit[$key], $about, $steps === [])];
        }

        return array_values($steps);
    }

    private function reason(string $why, array $row, array $about, bool $first): string
    {
        $level = self::LEVELS[$about['level']] ?? 0;
        $true = match ($why) {
            'easy' => $row['level'] === 0 && $level === 0,
            'short' => $row['minutes'] && $row['minutes'] <= self::SHORT,
            'harder' => $row['level'] > $level && ! $first,
            'next' => ! $first,
            'basics' => $row['level'] < 2,
            default => $why === $about['goal'],
        };

        return $true ? $why : (isset(self::WHY[$about['goal']]) ? $about['goal'] : 'basics');
    }

    /** @return array{km: string, en: string} */
    private static function words(string $why): array
    {
        [$km, $en] = self::WHY[$why] ?? self::WHY['basics'];

        return ['km' => $km, 'en' => $en];
    }
}
