<?php

namespace App\Services;

use App\Models\AttendanceRecord;
use App\Models\Certificate;
use App\Models\Enrollment;
use App\Models\LabSubmission;
use App\Models\LearningActivity;
use App\Models\LessonProgress;
use App\Models\PortfolioProject;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\AssignmentSubmission;
use App\Models\SkillAttempt;
use App\Models\StudentBadge;
use App\Models\StudyDaily;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Badges, earned from what the student really did. Once earned, a badge stays. */
class BadgeService
{
    /** badge => [what is counted, how much is asked for]; names and pictures are in Components/Student/Awards/badges.ts. */
    public const BADGES = [
        'first-lesson' => ['lessons', 1],
        'lessons-25' => ['lessons', 25],
        'streak-7' => ['streak', 7],
        'hours-20' => ['hours', 20],
        'quiz-5' => ['quizzes', 5],
        'perfect-quiz' => ['perfect', 1],
        'assignments-5' => ['assignments', 5],
        'attendance-20' => ['attendance', 20],
        'skills-10' => ['skills', 10],
        'labs-3' => ['labs', 3],
        'portfolio-1' => ['projects', 1],
        'course-1' => ['courses', 1],
        'certificate-1' => ['certificates', 1],
    ];

    /** Khmer and English names, for the notification. */
    private const NAMES = [
        'first-lesson' => ['មេរៀនដំបូង', 'First lesson'], 'lessons-25' => ['អ្នកអានមេរៀន', 'Lesson reader'],
        'streak-7' => ['រៀន ៧ ថ្ងៃជាប់គ្នា', '7 days in a row'], 'hours-20' => ['២០ ម៉ោងសិក្សា', '20 study hours'],
        'quiz-5' => ['ជើងខ្លាំងសំណួរ', 'Quiz solver'], 'perfect-quiz' => ['ពិន្ទុពេញ', 'Full marks'],
        'assignments-5' => ['ដៃឯកកិច្ចការ', 'Task finisher'], 'attendance-20' => ['មករៀនទៀងទាត់', 'Always present'],
        'skills-10' => ['អ្នកហ្វឹកហាត់', 'Skill trainer'], 'labs-3' => ['អ្នកពិសោធន៍', 'Lab explorer'],
        'portfolio-1' => ['ស្នាដៃដំបូង', 'First project'], 'course-1' => ['បញ្ចប់វគ្គដំបូង', 'First course finished'],
        'certificate-1' => ['ទទួលវិញ្ញាបនបត្រ', 'Certified'],
    ];

    public static function createSchema(): void
    {
        if (! Schema::hasTable('student_badges')) {
            Schema::create('student_badges', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->string('badge', 40);
                $table->timestamp('earned_at')->nullable();
                $table->unique(['user_id', 'badge']);
            });
        }
    }

    public static function ready(): void
    {
        StoredFiles::ensure('student_badges', fn () => Schema::hasTable('student_badges'), fn () => self::createSchema());
    }

    /** Gives the badges that are now earned and returns all of them. @return list<array{key: string, have: int, of: int, earned_at: ?string}> */
    public static function of(User $student): array
    {
        self::ready();
        $counts = self::counts($student);
        $earned = StudentBadge::where('user_id', $student->id)->pluck('earned_at', 'badge');
        // The first visit finds the badges of all earlier work; those are not news one by one.
        $first = $earned->isEmpty();
        $new = [];
        foreach (self::BADGES as $key => [$what, $of]) {
            if (! $earned->has($key) && $counts[$what] >= $of && StudentBadge::insertOrIgnore(['user_id' => $student->id, 'badge' => $key, 'earned_at' => now()])) {
                $earned[$key] = now();
                $new[] = $key;
            }
        }
        if ($new && (! $first || count($new) === 1)) {
            foreach ($new as $key) {
                app(DiscussionDesk::class)->tell($student, 'អ្នកទទួលបានមេដាយថ្មី', 'You earned a new badge', self::NAMES[$key][($student->preferences['locale'] ?? 'km') === 'en' ? 1 : 0], '/student/certificates/my-certificates?tab=badges');
            }
        } elseif ($new) {
            app(DiscussionDesk::class)->tell($student, 'អ្នកទទួលបានមេដាយ '.count($new), 'You earned '.count($new).' badges', ($student->preferences['locale'] ?? 'km') === 'en' ? 'For what you have studied so far' : 'សម្រាប់អ្វីដែលអ្នកបានរៀនកន្លងមក', '/student/certificates/my-certificates?tab=badges');
        }

        return collect(self::BADGES)->map(fn ($badge, $key) => [
            'key' => $key, 'have' => min($counts[$badge[0]], $badge[1]), 'of' => $badge[1],
            'earned_at' => $earned->has($key) ? Carbon::parse($earned[$key])->toIso8601String() : null,
        ])->values()->all();
    }

    /** @return array<string, int> */
    private static function counts(User $student): array
    {
        $id = $student->id;
        QuizSittingService::ready();
        AttendanceService::ready();
        PracticeWorkService::ready();
        $tries = fn () => QuizAttempt::where('user_id', $id)->whereIn('quiz_id', Quiz::where('type', '!=', 'assignment')->select('id'));

        // One question to the database for all of them.
        $query = DB::query();
        foreach ([
            'lessons' => [LessonProgress::where('user_id', $id)->whereNotNull('completed_at'), 'count(distinct lesson_id)'],
            'quizzes' => [$tries()->where('passed', true), 'count(distinct quiz_id)'],
            'perfect' => [$tries()->where('score', '>=', 100), 'count(*)'],
            'assignments' => [AssignmentSubmission::where('user_id', $id)->whereNotNull('score')->where('status', 'graded'), 'count(distinct quiz_id)'],
            'attendance' => [AttendanceRecord::where('student_id', $id)->whereIn('status', ['present', 'late']), 'count(*)'],
            'skills' => [SkillAttempt::where('student_id', $id)->where('status', 'completed'), 'count(*)'],
            'labs' => [LabSubmission::where('user_id', $id)->where('status', LabSubmission::GRADED), 'count(*)'],
            'projects' => [PortfolioProject::where('user_id', $id)->where('status', PortfolioProject::APPROVED), 'count(*)'],
            'courses' => [Enrollment::where('student_id', $id)->where('status', 'completed'), 'count(distinct course_id)'],
            'certificates' => [Certificate::where('student_id', $id)->where('status', 'valid'), 'count(*)'],
        ] as $name => [$rows, $count]) {
            $query->selectSub($rows->toBase()->selectRaw($count), $name);
        }
        $counts = array_map('intval', (array) $query->first());

        // The same minutes can be in both, so the larger value of a day counts.
        $days = StudyDaily::where('user_id', $id)->toBase()->groupBy('study_date')->selectRaw('study_date as day, sum(seconds) as total')->get()
            ->concat(LearningActivity::where('user_id', $id)->toBase()->groupBy('activity_date')->selectRaw('activity_date as day, sum(duration_seconds) as total')->get())
            ->where('total', '>', 0)->groupBy(fn ($row) => substr((string) $row->day, 0, 10))->map(fn ($rows) => (int) $rows->max('total'))->sortKeys();
        $longest = $run = 0;
        $before = null;
        foreach ($days->keys() as $day) {
            $run = $before !== null && Carbon::parse($before)->addDay()->toDateString() === $day ? $run + 1 : 1;
            $longest = max($longest, $run);
            $before = $day;
        }

        return $counts + ['streak' => $longest, 'hours' => intdiv($days->sum(), 3600)];
    }
}
