<?php

namespace App\Services;

use App\Models\AcademicRecord;
use App\Models\Course;
use App\Models\LearningGoal;
use App\Models\Major;
use App\Models\OnboardingProfile;
use App\Models\TeacherProgram;
use App\Models\User;
use App\Support\AdminAccess;
use App\Support\InstitutionSetup;
use App\Support\OnboardingQuestions;
use App\Support\Programs;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

/** The first questions after signing in, and what the answers change. */
class OnboardingService
{
    /** Session mark of "do it later": the question comes back at the next sign-in. */
    public const LATER = 'onboarding_later';

    public static function createSchema(): void
    {
        if (! Schema::hasTable('onboarding_profiles')) {
            Schema::create('onboarding_profiles', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
                $table->string('role', 10);
                $table->json('answers');
                $table->timestamp('completed_at')->nullable();
                $table->timestamps();
            });
        }
        if (! Schema::hasTable('teacher_programs')) {
            Schema::create('teacher_programs', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->string('program', 5);
                $table->unsignedBigInteger('assigned_by')->nullable();
                $table->timestamps();
                $table->unique(['user_id', 'program']);
            });
        }
    }

    /** Created here as well, because "migrate" can fail during a deploy. */
    public static function ready(): void
    {
        StoredFiles::ensure('onboarding', fn () => Schema::hasTable('teacher_programs'), fn () => self::createSchema());
    }

    /** Whether the dashboard should send this person to the questions first. Never stands in the way when it cannot be read. */
    public function due(Request $request, string $role): bool
    {
        $user = $request->user();
        if ($user->role !== $role || $request->header('X-Inertia-Partial-Data') || $request->session()->get(self::LATER)) {
            return false;
        }
        if ($role === 'admin') {
            // One full administrator answers for the whole school.
            return AdminAccess::isFull($user) && ! rescue(fn () => InstitutionSetup::get()['done'], true);
        }

        return ! rescue(fn () => $this->answers($user) !== [], true);
    }

    /** @return array<string, mixed> empty until the questions are answered */
    public function answers(User $user): array
    {
        return Cache::remember(self::cacheKey($user->id), 6 * 3600, function () use ($user) {
            self::ready();
            $profile = OnboardingProfile::where('user_id', $user->id)->first();

            return $profile?->role === $user->role && $profile->completed_at ? $profile->answers : [];
        });
    }

    /** The questions as this person sees them, with what they answered before. @return array<string, mixed> */
    public function page(User $user): array
    {
        $role = $user->role;
        $steps = $this->steps($user);
        $answers = $role === 'admin' ? $this->adminAnswers() : $this->answers($user);
        $own = $role === 'student' ? Programs::of($user) : null;
        if ($own) {
            $answers['program'] = $own;
        } elseif ($role === 'teacher' && ! isset($answers['program'])) {
            $answers['program'] = self::programsOf($user);
        }

        return [
            'role' => $role,
            'steps' => array_values($steps),
            'answers' => (object) $answers,
            'answered' => $role === 'admin' ? InstitutionSetup::get()['done'] : $this->answers($user) !== [],
            // A major on the record is changed by the office, not here.
            'major' => $role === 'student' && $user->major_id
                ? Major::find($user->major_id, ['id', 'name', 'name_kh'])?->only(['name', 'name_kh']) : null,
        ];
    }

    /** The answers in words, for Settings. @return list<array{key: string, answer: array<string, string>|null}> */
    public function summary(User $user): array
    {
        $answers = $this->answers($user);
        $program = Programs::of($user);
        $rows = [['key' => 'program', 'answer' => $program ? array_intersect_key(Programs::ALL[$program], ['km' => 0, 'en' => 0, 'image' => 0]) : null]];
        foreach (OnboardingQuestions::all($user->role) as $key => $step) {
            if ($key !== 'program') {
                $option = collect($step['options'])->firstWhere('key', (string) ($answers[$key] ?? ''));
                $rows[] = ['key' => $key, 'answer' => $option ? ['km' => $option['km'], 'en' => $option['en'], 'image' => $option['image']] : null];
            }
        }

        return $rows;
    }

    public function save(User $user, array $input): void
    {
        self::ready();
        $answers = $this->check($user, $input);
        match ($user->role) {
            'student' => $this->saveStudent($user, $answers),
            'teacher' => $this->keep($user, $answers),
            'admin' => InstitutionSetup::save(['programs' => $answers['program'], 'features' => $answers['feature'], 'goals' => $answers['goal']]),
        };
        Cache::forget(self::cacheKey($user->id));
        PersonalPlanService::forget($user->refresh());
    }

    // ---- Teachers

    /** The programs the office gave a teacher; until then, those of the teacher's own courses. @return list<string> */
    public static function programsOf(User $teacher): array
    {
        self::ready();
        $given = TeacherProgram::where('user_id', $teacher->id)->pluck('program')->all();
        $found = $given ?: Course::where('teacher_id', $teacher->id)->with('major:id,code,name')->get(['id', 'major_id'])
            ->map(fn (Course $course) => Programs::ofMajor($course->major))->filter()->unique()->all();

        return array_values(array_intersect(array_keys(Programs::ALL), $found));
    }

    /** @param list<string> $programs */
    public static function assign(User $teacher, array $programs, User $by): void
    {
        self::ready();
        DB::transaction(function () use ($teacher, $programs, $by) {
            TeacherProgram::where('user_id', $teacher->id)->whereNotIn('program', $programs)->delete();
            foreach ($programs as $program) {
                TeacherProgram::firstOrCreate(['user_id' => $teacher->id, 'program' => $program], ['assigned_by' => $by->id]);
            }
        });
        PersonalPlanService::forget($teacher);
    }

    // ---- Inside

    /** @return array<string, array<string, mixed>> */
    private function steps(User $user): array
    {
        $steps = OnboardingQuestions::all($user->role);
        $programs = match (true) {
            $user->role === 'admin' => array_keys(Programs::ALL),
            $user->role === 'student' && $user->major_id !== null => array_filter([Programs::of($user)]),
            default => Programs::choices(),
        };
        $steps['program']['options'] = array_map(fn (string $key) => ['key' => $key, 'shown' => true] + Programs::ALL[$key], array_values($programs));
        foreach ($steps as &$step) {
            $step['options'] = array_values(array_filter($step['options'], fn (array $option) => $option['shown']));
        }

        return $steps;
    }

    /** @return array<string, string|list<string>> only known answers, and only to this role's questions */
    private function check(User $user, array $input): array
    {
        $answers = [];
        $wrong = [];
        foreach ($this->steps($user) as $key => $step) {
            // The record decides, whatever the browser sends.
            if ($user->role === 'student' && $key === 'program' && $user->major_id) {
                $answers[$key] = Programs::of($user);

                continue;
            }
            $known = array_column($step['options'], 'key');
            if (! $known) { // no program is open yet
                $answers[$key] = $step['many'] ? [] : null;

                continue;
            }
            $given = array_values(array_unique(array_map(strval(...), array_filter((array) ($input[$key] ?? []), is_scalar(...)))));
            if (array_diff($given, $known) || (! $given && ! $step['optional']) || (! $step['many'] && count($given) > 1)) {
                $wrong[$key] = 'សូមជ្រើសចម្លើយមួយ។ (Choose an answer.)';
            }
            $answers[$key] = $step['many'] ? $given : ($given[0] ?? null);
        }
        if ($wrong) {
            throw ValidationException::withMessages($wrong);
        }

        return $answers;
    }

    private function saveStudent(User $student, array $answers): void
    {
        StudyAdviceService::ready();
        $before = $this->answers($student);
        DB::transaction(function () use ($student, $answers, $before) {
            $fresh = User::whereKey($student->id)->lockForUpdate()->firstOrFail();
            if (! $fresh->major_id && $answers['program']) {
                $major = Programs::majorFor($answers['program'])
                    ?? throw ValidationException::withMessages(['program' => 'ជំនាញនេះមិនទាន់បើកទេ។ (This program is not open yet.)']);
                $fresh->update(['major_id' => $major->id]);
                AcademicRecord::where('user_id', $fresh->id)->update([
                    'major_id' => $major->id, 'department_id' => $major->department_id, 'faculty_id' => $major->department?->faculty_id,
                ]);
                app(EnrollmentService::class)->leaveOtherPrograms($fresh->id, ownChoice: true);
            }
            // A goal the student has since set elsewhere stays, unless this answer changed.
            if (($before['hours'] ?? null) !== $answers['hours']) {
                LearningGoal::updateOrCreate(['user_id' => $fresh->id, 'kind' => 'minutes'], ['target' => (int) $answers['hours'] * 60]);
            }
            $this->keep($fresh, $answers);
        });
        app(DashboardAnalyticsService::class)->invalidateUserCache($student->id);
    }

    private function keep(User $user, array $answers): void
    {
        OnboardingProfile::updateOrCreate(['user_id' => $user->id], ['role' => $user->role, 'answers' => $answers, 'completed_at' => now()]);
    }

    /** @return array<string, list<string>> */
    private function adminAnswers(): array
    {
        $setup = InstitutionSetup::get();

        return ['program' => $setup['programs'], 'feature' => $setup['features'], 'goal' => $setup['goals']];
    }

    private static function cacheKey(int $user): string
    {
        return "onboarding.{$user}.answers";
    }
}
