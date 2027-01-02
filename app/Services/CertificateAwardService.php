<?php

namespace App\Services;

use App\Models\Certificate;
use App\Models\CertificateNomination;
use App\Models\Course;
use App\Models\CourseGradeRule;
use App\Models\LessonProgress;
use App\Models\Quiz;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

/**
 * The way to a certificate: the student meets the requirements, the teacher of the course nominates,
 * the administration approves, and only then the certificate exists.
 */
class CertificateAwardService
{
    public function __construct(private CourseResultService $results, private CertificateService $certificates, private DiscussionDesk $desk) {}

    public static function createSchema(): void
    {
        if (! Schema::hasTable('certificate_nominations')) {
            Schema::create('certificate_nominations', function (Blueprint $table) {
                $table->id();
                $table->foreignId('student_id')->constrained('users')->cascadeOnDelete();
                $table->foreignId('course_id')->constrained()->cascadeOnDelete();
                $table->foreignId('nominated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->string('note', 500)->nullable();
                $table->unsignedTinyInteger('score')->nullable();
                $table->json('facts')->nullable(); // the requirements as they were met
                $table->string('status', 10)->default(CertificateNomination::PENDING)->index();
                $table->string('answer', 500)->nullable();
                $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('nominated_at')->nullable();
                $table->timestamp('reviewed_at')->nullable();
                $table->timestamps();
                $table->unique(['student_id', 'course_id']);
            });
        }
        self::keepDates();
    }

    /**
     * Older MySQL settings rewrite the first timestamp of a table with every change of the row:
     * one download moved the date of issue, one mark moved the start of the quiz.
     */
    private static function keepDates(): void
    {
        if (! in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            return;
        }
        foreach (['certificates' => 'issued_at', 'quiz_attempts' => 'started_at'] as $table => $column) {
            $moves = collect(DB::select('select extra as extra from information_schema.columns where table_schema = database() and table_name = ? and column_name = ?', [$table, $column]))
                ->contains(fn ($row) => stripos((string) $row->extra, 'on update') !== false);
            if ($moves) {
                DB::statement("alter table `{$table}` modify `{$column}` timestamp not null default current_timestamp");
            }
        }
    }

    public static function ready(): void
    {
        StoredFiles::ensure('certificate_nominations', fn () => Schema::hasTable('certificate_nominations'), fn () => self::createSchema());
    }

    // ---- Requirements

    /** The student's courses with what each still asks for. @return list<array<string, mixed>> */
    public function forStudent(User $student): array
    {
        return $this->stand(collect($this->results->forStudent($student, items: true)));
    }

    /** Every student of these courses. @param Collection<int, int> $courseIds @return list<array<string, mixed>> */
    public function forCourses(Collection $courseIds): array
    {
        return $courseIds->isEmpty() ? [] : $this->stand(collect($this->results->forCourses($courseIds)));
    }

    private function stand(Collection $rows): array
    {
        if ($rows->isEmpty()) {
            return [];
        }
        self::ready();
        $courses = $rows->pluck('course_id')->unique()->values();
        $students = $rows->pluck('student_id')->unique()->values();
        $known = Course::whereIn('id', $courses)->get(['id', 'major_id', 'teacher_id'])->keyBy('id');
        $majors = $known->map->major_id;
        $own = User::whereIn('id', $students)->pluck('major_id', 'id');
        // A quiz without questions cannot be taken, so it cannot be asked for.
        $quizzes = Quiz::whereIn('course_id', $courses)->where('type', '!=', 'assignment')->whereHas('questions')->pluck('id')->flip();
        $key = fn ($row) => "{$row->course_id}:{$row->student_id}";
        $nominations = CertificateNomination::whereIn('course_id', $courses)->whereIn('student_id', $students)->get()->keyBy($key);
        $certificates = Certificate::whereIn('course_id', $courses)->whereIn('student_id', $students)->oldest('id')->get()->keyBy($key);

        return $rows->map(function (array $row) use ($known, $majors, $own, $quizzes, $nominations, $certificates) {
            $key = "{$row['course_id']}:{$row['student_id']}";
            // Students get the assignments of their own program only.
            $assigned = \App\Support\Programs::opens((int) ($own[$row['student_id']] ?? 0), (int) $majors[$row['course_id']]);
            $needs = self::requirements($row, $quizzes, $assigned);
            $complete = collect($needs)->every(fn ($need) => $need['done']);
            $nomination = $nominations->get($key);
            $certificate = $certificates->get($key);

            return [
                'course_id' => $row['course_id'],
                'course' => ['km' => $row['course_km'] ?: $row['course'], 'en' => $row['course']],
                'teacher' => ['km' => $row['teacher_km'] ?: $row['teacher'], 'en' => $row['teacher']],
                'teacher_id' => $known[$row['course_id']]?->teacher_id,
                'student_id' => $row['student_id'],
                'student' => ['km' => $row['student_km'] ?: $row['student'], 'en' => $row['student']],
                'code' => $row['student_code'],
                'average' => $row['average'],
                'progress' => $row['lessons']['percent'],
                'needs' => $needs,
                'left' => collect($needs)->where('done', false)->count(),
                'state' => match (true) {
                    $certificate?->status === 'revoked' => 'revoked',
                    $certificate !== null => 'issued',
                    $nomination?->status === CertificateNomination::PENDING => 'nominated',
                    ! $complete => 'learning',
                    $nomination?->status === CertificateNomination::REJECTED => 'returned',
                    default => 'ready',
                },
                'answer' => $nomination?->status === CertificateNomination::REJECTED ? $nomination->answer : null,
                'nominated_at' => $nomination?->nominated_at?->toIso8601String(),
                'certificate_id' => $certificate?->id,
            ];
        })->values()->all();
    }

    /**
     * @param  array<string, mixed>  $row  of CourseResultService, with its items
     * @param  Collection<int, int>  $quizzes  ids that have questions, as keys
     * @return list<array{key: string, done: bool, have: int, of: int}>
     */
    private static function requirements(array $row, Collection $quizzes, bool $assigned): array
    {
        $passed = fn ($rows) => $rows->filter(fn ($item) => self::passed($item))->count();
        $needs = [['key' => 'lessons', 'done' => $row['finished'], 'have' => $row['finished'] ? $row['lessons']['total'] : $row['lessons']['done'], 'of' => $row['lessons']['total']]];
        [$tests, $work] = self::asked($row, $quizzes, $assigned);
        foreach (['quizzes' => $tests, 'assignments' => $work] as $name => $rows) {
            if ($rows->isNotEmpty()) {
                $needs[] = ['key' => $name, 'done' => $passed($rows) >= $rows->count(), 'have' => $passed($rows), 'of' => $rows->count()];
            }
        }
        if ($row['average'] !== null) {
            $pass = (int) ($row['result']['pass_mark'] ?? CourseResultService::LOW_AVERAGE);
            $needs[] = ['key' => 'average', 'done' => $row['average'] >= $pass, 'have' => $row['average'], 'of' => $pass];
        }

        return $needs;
    }

    private static function passed(array $item): bool
    {
        return $item['score'] !== null && $item['score'] >= $item['pass'];
    }

    /** The quizzes and the assignments a certificate asks for. @return array{0: Collection, 1: Collection} */
    private static function asked(array $row, Collection $quizzes, bool $assigned): array
    {
        $items = collect($row['items']);

        return [
            // The pre-test measures what a student knows before the course, so it is not asked for.
            $items->whereNotIn('kind', ['assignment', 'pre_test'])->filter(fn ($item) => $quizzes->has($item['id'])),
            $items->where('kind', 'assignment')->filter(fn ($item) => $assigned || $item['state'] !== 'todo'),
        ];
    }

    /**
     * One course from the first lesson to the certificate, also for a student who has not enrolled yet.
     *
     * @return array<string, mixed>
     */
    public function path(User $student, Course $course): array
    {
        CourseGradeRule::ready();
        $row = $this->results->forStudent($student, courseId: $course->id, items: true)[0] ?? null;
        $quizzes = Quiz::where('course_id', $course->id)->where('type', '!=', 'assignment')->whereHas('questions')->pluck('id')->flip();
        $assigned = \App\Support\Programs::opens((int) $student->major_id, (int) $course->major_id);
        $stand = $row ? $this->stand(collect([$row]))[0] : null;
        $row ??= [
            'items' => $this->results->openWork($course)->all(), 'finished' => false, 'average' => null, 'result' => null,
            'lessons' => ['done' => 0, 'total' => app(CourseProgressService::class)->lessonsForCourse($course)->count()],
        ];
        $asked = self::asked($row, $quizzes, $assigned);
        $enrollment = $stand ? StudentRecords::enrollments($student)->where('course_id', $course->id)->sortBy('id')->first() : null;
        $lessons = $row['finished'] ? app(CourseProgressService::class)->lessonsForCourse($course)->pluck('id') : null;
        $finished = $lessons ? LessonProgress::where('user_id', $student->id)->whereIn('lesson_id', $lessons)->max('completed_at') : null;

        return [
            'enrolled' => $stand !== null,
            'state' => $stand['state'] ?? 'learning',
            'needs' => $stand['needs'] ?? self::requirements($row, $quizzes, $assigned),
            'pass_mark' => $asked[0]->isEmpty() && $asked[1]->isEmpty() ? null
                : (int) ($row['result']['pass_mark'] ?? CourseGradeRule::where('course_id', $course->id)->value('pass_mark') ?? CourseResultService::LOW_AVERAGE),
            'work' => collect($asked)->flatten(1)->map(fn ($item) => [
                'id' => $item['id'], 'title' => $item['title'], 'kind' => $item['kind'], 'state' => $item['state'],
                'score' => $item['score'], 'pass' => $item['pass'], 'passed' => self::passed($item),
                'href' => ($item['kind'] === 'assignment' ? '/student/assignments/' : '/student/quiz/').$item['id'],
            ])->values()->all(),
            'certificate_id' => $stand['certificate_id'] ?? null,
            'started_at' => ($enrollment?->enrolled_at ?? $enrollment?->created_at)?->toIso8601String(),
            'finished_at' => $finished ? Carbon::parse($finished)->toIso8601String() : null,
        ];
    }

    // ---- Teacher

    /** @param list<int> $studentIds @return int how many were nominated */
    public function nominate(User $teacher, Course $course, array $studentIds, ?string $note): int
    {
        abort_unless((int) $course->teacher_id === (int) $teacher->id, 403);
        $rows = collect($this->forCourses(collect([$course->id])))->whereIn('student_id', $studentIds)->whereIn('state', ['ready', 'returned']);
        if ($rows->isEmpty()) {
            throw ValidationException::withMessages(['students' => 'និស្សិតនេះមិនទាន់បំពេញលក្ខខណ្ឌ ឬត្រូវបានស្នើរួចហើយ។ (This student has not met the requirements or is already nominated.)']);
        }
        foreach ($rows as $row) {
            CertificateNomination::updateOrCreate(['student_id' => $row['student_id'], 'course_id' => $course->id], [
                'nominated_by' => $teacher->id, 'note' => $note ?: null, 'score' => $row['average'], 'facts' => $row['needs'],
                'status' => CertificateNomination::PENDING, 'answer' => null, 'reviewed_by' => null, 'reviewed_at' => null, 'nominated_at' => now(),
            ]);
        }
        foreach (User::whereIn('id', $rows->pluck('student_id'))->get() as $student) {
            $this->desk->tell($student, 'គ្រូបានស្នើវិញ្ញាបនបត្រឲ្យអ្នក', 'Your teacher nominated you for a certificate', $course->title, '/student/certificates/my-certificates?tab=eligibility');
        }
        AdminInboxService::forget();
        TeacherInboxService::forget((int) $teacher->id);

        return $rows->count();
    }

    /** The teacher takes a nomination back while nobody has decided. */
    public function withdraw(User $teacher, int $studentId, Course $course): bool
    {
        abort_unless((int) $course->teacher_id === (int) $teacher->id, 403);
        self::ready();
        $gone = CertificateNomination::where('student_id', $studentId)->where('course_id', $course->id)->where('status', CertificateNomination::PENDING)->delete() > 0;
        AdminInboxService::forget();

        return $gone;
    }

    // ---- Administration

    /** @return Certificate|null the new certificate, or null when the nomination was sent back */
    public function decide(User $admin, int $id, bool $approve, ?string $answer): ?Certificate
    {
        self::ready();
        [$nomination, $certificate] = DB::transaction(function () use ($admin, $id, $approve, $answer) {
            $row = CertificateNomination::whereKey($id)->lockForUpdate()->firstOrFail();
            if ($row->status !== CertificateNomination::PENDING) {
                throw ValidationException::withMessages(['decision' => 'សំណើនេះត្រូវបានសម្រេចរួចហើយ។ (This nomination has already been decided.)']);
            }
            $row->update(['status' => $approve ? CertificateNomination::APPROVED : CertificateNomination::REJECTED, 'answer' => $answer ?: null, 'reviewed_by' => $admin->id, 'reviewed_at' => now()]);

            return [$row, $approve ? $this->certificates->issue($row->student, $row->course, $row->score, $admin) : null];
        });

        $certificate
            ? $this->desk->tell($nomination->student, 'វិញ្ញាបនបត្ររបស់អ្នកបានចេញហើយ', 'Your certificate has been issued', $nomination->course->title, "/student/certificates/my-certificates?open={$certificate->id}")
            : $this->desk->tell($nomination->student, 'វិញ្ញាបនបត្រមិនទាន់អនុម័ត', 'Your certificate was not approved yet', $nomination->course->title.($answer ? " — {$answer}" : ''), '/student/certificates/my-certificates?tab=eligibility');
        AdminInboxService::forget();
        if ($nomination->nominated_by) {
            TeacherInboxService::forget((int) $nomination->nominated_by);
        }
        self::forgetStudent((int) $nomination->student_id);

        return $certificate;
    }

    /** Certificate counts are shown on several pages of the student. */
    public static function forgetStudent(int $id): void
    {
        Cache::forget("student_notif_payload_{$id}");
        app(DashboardAnalyticsService::class)->invalidateUserCache($id);
    }
}
