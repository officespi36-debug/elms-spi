<?php

namespace App\Services;

use App\Models\Course;
use App\Models\Deadline;
use App\Models\Enrollment;
use App\Models\Question;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\QuizAttemptAnswer;
use App\Models\QuizSitting;
use App\Models\TopicMastery;
use App\Models\User;
use App\Support\LocalTime;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Taking a quiz: start, keep the answers, hand in, mark.
 *
 * The server holds the start time, the end time and the answers, so closing the page, a wrong
 * clock or a changed request does not give more time or more tries. A try whose time ran out is
 * handed in with the answers kept so far, the next time anybody looks at it.
 *
 * A handed-in try with written answers has no score until the teacher has marked them, and a
 * quiz whose results are kept back gives no score until the teacher publishes them. Everything
 * a student sees skips tries without a score, so nothing leaks before that.
 */
class QuizSittingService
{
    /** Answers sent as the time ran out may arrive a little later. */
    private const GRACE_SECONDS = 20;

    private const MAX_ANSWER = 10000;

    public function __construct(private GradingService $grading) {}

    public static function createSchema(): void
    {
        if (! Schema::hasTable('quiz_sittings')) {
            Schema::create('quiz_sittings', function (Blueprint $table) {
                $table->id();
                $table->foreignId('quiz_id')->constrained()->cascadeOnDelete();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->unsignedTinyInteger('extra_tries')->default(0);
                $table->string('client_uuid')->nullable();
                $table->longText('answers')->nullable();
                $table->timestamp('started_at')->nullable();
                $table->timestamp('ends_at')->nullable();
                $table->timestamps();
                $table->unique(['quiz_id', 'user_id']);
            });
        }
        foreach (['feedback' => 'text', 'graded_at' => 'timestamp'] as $column => $type) {
            if (! Schema::hasColumn('quiz_attempts', $column)) {
                Schema::table('quiz_attempts', fn (Blueprint $table) => $table->{$type}($column)->nullable());
            }
        }
        foreach (['opens_at' => 'timestamp', 'hold_results' => 'boolean', 'results_at' => 'timestamp'] as $column => $type) {
            if (! Schema::hasColumn('quizzes', $column)) {
                Schema::table('quizzes', function (Blueprint $table) use ($column, $type) {
                    $type === 'boolean' ? $table->boolean($column)->default(false) : $table->timestamp($column)->nullable();
                });
            }
        }
    }

    public static function ready(): void
    {
        StoredFiles::ensure('quiz_schedule', fn () => Schema::hasTable('quiz_sittings') && Schema::hasColumn('quiz_attempts', 'graded_at') && Schema::hasColumn('quizzes', 'results_at'), fn () => self::createSchema());
    }

    /** Quizzes and tests, without the assignments and the old container of loose questions. */
    public static function quizzes(): Builder
    {
        return Quiz::where('type', '!=', 'assignment')->where('title', '!=', 'General Question Bank Vault');
    }

    public static function isEnrolled(User $user, Quiz $quiz): bool
    {
        return Enrollment::where('student_id', $user->id)->where('course_id', $quiz->course_id)->whereIn('status', ['active', 'completed'])->exists();
    }

    /** Null means any number of tries. */
    public static function limit(Quiz $quiz, ?QuizSitting $sitting): ?int
    {
        return $quiz->max_attempts ? (int) $quiz->max_attempts + (int) $sitting?->extra_tries : null;
    }

    /** @return array{sitting: ?QuizSitting, open: bool, used: int, limit: ?int, due: ?Carbon, opens: ?Carbon, closed: bool, state: string} */
    public function status(User $user, Quiz $quiz): array
    {
        self::ready();
        $this->closeExpired(QuizSitting::where('user_id', $user->id)->where('quiz_id', $quiz->id));
        $sitting = QuizSitting::where('user_id', $user->id)->where('quiz_id', $quiz->id)->first();
        $used = QuizAttempt::where('user_id', $user->id)->where('quiz_id', $quiz->id)->count();
        $deadline = Deadline::where('linked_type', 'quiz')->where('linked_id', $quiz->id)->latest('id')->first();

        return self::describe($quiz, $sitting, $used, $deadline, $quiz->questions()->count());
    }

    /** The one place that decides whether a quiz can be started. */
    public static function describe(Quiz $quiz, ?QuizSitting $sitting, int $used, ?Deadline $deadline, int $questions): array
    {
        $limit = self::limit($quiz, $sitting);
        $due = LocalTime::fromUtc($deadline?->due_at);
        $closed = StudentAssignmentService::closed($deadline);
        $open = (bool) $sitting?->started_at;
        $opens = LocalTime::fromUtc($quiz->opens_at);

        return [
            'sitting' => $sitting, 'open' => $open, 'used' => $used, 'limit' => $limit, 'due' => $due, 'opens' => $opens, 'closed' => $closed,
            'state' => match (true) {
                $open => 'resume',
                ! $questions => 'empty',
                $limit !== null && $used >= $limit => 'used_up',
                $closed => 'closed',
                (bool) $opens?->isFuture() => 'soon',
                default => 'open',
            },
        ];
    }

    /** The open try, or a new one; null when none may be started. */
    public function start(User $user, Quiz $quiz): ?QuizSitting
    {
        $this->status($user, $quiz);
        QuizSitting::firstOrCreate(['quiz_id' => $quiz->id, 'user_id' => $user->id]);

        return DB::transaction(function () use ($user, $quiz) {
            $sitting = QuizSitting::where('quiz_id', $quiz->id)->where('user_id', $user->id)->lockForUpdate()->firstOrFail();
            $status = $this->status($user, $quiz);
            if ($status['state'] !== 'open') {
                return $sitting->started_at ? $sitting : null;
            }
            $now = now()->startOfSecond();
            $ends = $quiz->time_limit_minutes ? $now->copy()->addMinutes((int) $quiz->time_limit_minutes) : null;
            // A quiz that closes also ends the tries that are still open.
            if ($status['due'] && StudentAssignmentService::deadline($quiz)?->auto_lock) {
                $due = $status['due']->copy()->utc();
                $ends = $ends && $ends->lt($due) ? $ends : $due;
            }
            $sitting->fill(['client_uuid' => (string) Str::uuid(), 'answers' => [], 'started_at' => $now, 'ends_at' => $ends])->save();

            return $sitting;
        });
    }

    /** False when that try is already over. */
    public function keep(User $user, Quiz $quiz, string $uuid, array $answers): bool
    {
        return DB::transaction(function () use ($user, $quiz, $uuid, $answers) {
            $sitting = $this->locked($user, $quiz, $uuid);
            if (! $sitting || self::isOver($sitting)) {
                return false;
            }
            $sitting->update(['answers' => $this->clean($quiz, $answers)]);

            return true;
        });
    }

    /** Null when there is no such try. Sending the same try twice gives the first result again. */
    public function handIn(User $user, Quiz $quiz, string $uuid, array $answers): ?QuizAttempt
    {
        return DB::transaction(function () use ($user, $quiz, $uuid, $answers) {
            $sitting = $this->locked($user, $quiz, $uuid);
            if (! $sitting) {
                return QuizAttempt::where('user_id', $user->id)->where('quiz_id', $quiz->id)->where('client_uuid', $uuid)->first();
            }

            return $this->finish($sitting, self::isOver($sitting) ? null : $this->clean($quiz, $answers));
        });
    }

    /**
     * The student's tries by quiz, after handing in those whose time ran out. One query, unless there are any.
     *
     * @return Collection<int, QuizSitting>
     */
    public function ofStudent(User $user): Collection
    {
        self::ready();
        $mine = fn () => QuizSitting::where('user_id', $user->id)->get();
        $sittings = $mine();
        if ($sittings->contains(fn (QuizSitting $sitting) => $sitting->started_at && self::isOver($sitting))) {
            $this->closeExpired(QuizSitting::where('user_id', $user->id));
            $sittings = $mine();
        }

        return $sittings->keyBy('quiz_id');
    }

    /** Hands in the tries whose time ran out. */
    public function closeExpired(Builder $sittings): void
    {
        foreach ($sittings->whereNotNull('started_at')->where('ends_at', '<', self::overBefore())->get() as $row) {
            DB::transaction(function () use ($row) {
                $sitting = QuizSitting::whereKey($row->id)->lockForUpdate()->first();
                if ($sitting?->started_at && self::isOver($sitting)) {
                    $this->finish($sitting, null);
                }
            });
        }
    }

    /** Tries that ended before this moment are handed in by themselves. */
    public static function overBefore(): Carbon
    {
        return now()->subSeconds(self::GRACE_SECONDS);
    }

    private static function isOver(QuizSitting $sitting): bool
    {
        return $sitting->ends_at !== null && $sitting->ends_at->copy()->addSeconds(self::GRACE_SECONDS)->isPast();
    }

    private function locked(User $user, Quiz $quiz, string $uuid): ?QuizSitting
    {
        return QuizSitting::where('user_id', $user->id)->where('quiz_id', $quiz->id)->where('client_uuid', $uuid)
            ->whereNotNull('started_at')->lockForUpdate()->first();
    }

    /** Only text answers to questions of this quiz. */
    private function clean(Quiz $quiz, array $answers): array
    {
        $known = $quiz->questions()->pluck('id')->flip();

        return collect($answers)->filter(fn ($value, $id) => $known->has($id) && is_string($value) && trim($value) !== '')
            ->map(fn ($value) => mb_substr($value, 0, self::MAX_ANSWER))->all();
    }

    /** Null answers: use the ones kept so far. */
    private function finish(QuizSitting $sitting, ?array $answers): QuizAttempt
    {
        $answers ??= $sitting->answers ?? [];
        $quiz = $sitting->quiz;
        $user = $sitting->user;
        $now = now();
        $attempt = QuizAttempt::create([
            'user_id' => $user->id,
            'quiz_id' => $quiz->id,
            'answers' => $answers,
            'score' => null,
            'passed' => false,
            'client_uuid' => $sitting->client_uuid,
            'attempt_number' => min(255, 1 + (int) QuizAttempt::where('user_id', $user->id)->where('quiz_id', $quiz->id)->max('attempt_number')),
            'started_at' => $sitting->started_at,
            'submitted_at' => $sitting->ends_at && $sitting->ends_at->lt($now) ? $sitting->ends_at : $now,
        ]);

        [, , $marks] = $this->grading->grade($quiz->load('questions'), $answers);
        foreach ($quiz->questions as $question) {
            $given = $answers[$question->id] ?? null;
            $right = $marks[$question->id]['correct'];
            QuizAttemptAnswer::create([
                'attempt_id' => $attempt->id,
                'question_id' => $question->id,
                'selected_answer' => $given === null ? null : [$given],
                'is_correct' => (bool) $right,
                'points_earned' => $right ? (float) $question->points : 0,
                // Empty while a written answer waits for the teacher.
                'answered_at' => $right === null && $given !== null ? null : $attempt->submitted_at,
            ]);
            if ($right !== null && $question->topic_id) {
                $this->learnTopic($user->id, (int) $question->topic_id, $right, $attempt->submitted_at);
            }
        }

        // The extra tries stay; the open try is over.
        $sitting->update(['client_uuid' => null, 'answers' => null, 'started_at' => null, 'ends_at' => null]);

        $analytics = app(DashboardAnalyticsService::class);
        $analytics->recordDailyDelta($user->id, $quiz->type === 'practice' ? 'practice' : 'quiz', max(15, (int) abs($attempt->submitted_at->diffInSeconds($attempt->started_at))));

        return $this->settle($attempt);
    }

    /** Works out the score from the points of each answer, once every written answer is marked. */
    private function settle(QuizAttempt $attempt): QuizAttempt
    {
        $quiz = $attempt->quiz()->first();
        // A score the student has already seen stays visible when it is corrected.
        $score = $quiz->keepsResults() && $attempt->score === null ? null : self::worth([$attempt->id])[$attempt->id];
        $this->write($attempt, ['score' => $score, 'passed' => $score !== null && $score >= (float) ($quiz->passing_score ?? 50)]);

        self::forget($attempt->user_id, $quiz);
        if ($attempt->passed) {
            DB::afterCommit(fn () => $this->certificate($attempt));
        }

        return $attempt;
    }

    /**
     * What each try is worth in percent; null while a written answer still has to be marked.
     *
     * @param  array<int, int>  $attempts
     * @return array<int, float|null>
     */
    public static function worth(array $attempts): array
    {
        $rows = DB::table('quiz_attempt_answers as a')->join('questions as q', 'q.id', '=', 'a.question_id')->whereIn('a.attempt_id', $attempts)
            ->groupBy('a.attempt_id')->selectRaw('a.attempt_id, sum(a.points_earned) as earned, sum(q.points) as total, sum(case when a.answered_at is null then 1 else 0 end) as unmarked')
            ->get()->keyBy('attempt_id');

        return collect($attempts)->mapWithKeys(function ($id) use ($rows) {
            $row = $rows->get($id);

            return [$id => ! $row || $row->unmarked > 0 ? null : ($row->total <= 0 ? 0.0 : round($row->earned / $row->total * 100, 2))];
        })->all();
    }

    /**
     * Gives every student their score, in one go. Tries with written answers still to be marked
     * follow when the teacher marks them.
     *
     * @return int how many scores went out
     */
    public function publishResults(Quiz $quiz): int
    {
        self::ready();
        $this->closeExpired(QuizSitting::where('quiz_id', $quiz->id));
        $out = DB::transaction(function () use ($quiz) {
            Quiz::whereKey($quiz->id)->lockForUpdate()->first();
            $quiz->update(['results_at' => now()]);
            $ids = QuizAttempt::where('quiz_id', $quiz->id)->whereNotNull('submitted_at')->whereNull('score')->pluck('id')->all();
            $scores = array_filter($ids ? self::worth($ids) : [], fn ($score) => $score !== null);
            // Tries with the same score are saved together: a class is a few queries, not hundreds.
            foreach (collect($scores)->groupBy(fn ($score) => (string) $score, true) as $score => $same) {
                QuizAttempt::whereIn('id', $same->keys())->update([
                    'score' => $score, 'passed' => (float) $score >= (float) ($quiz->passing_score ?? 50), 'graded_at' => now(), 'started_at' => DB::raw('started_at'),
                ]);
            }
            DB::table('notification_reads')->whereIn('notification_key', array_map(fn ($id) => "quiz_mark:{$id}", array_keys($scores)))->delete();

            return QuizAttempt::whereIn('id', array_keys($scores))->get();
        });
        $quiz->loadMissing('course:id,teacher_id');
        $out->unique('user_id')->each(fn ($attempt) => self::forget($attempt->user_id, $quiz));

        // Certificates take a while for a whole class; the teacher does not wait for them.
        $passed = $out->where('passed', true)->unique('user_id')->values();
        if ($passed->isNotEmpty()) {
            dispatch(fn () => $passed->each(fn ($attempt) => app(self::class)->certificate($attempt)))->afterResponse();
        }

        return $out->count();
    }

    /** MySQL moves started_at to the present on every change of the row unless it is named. */
    private function write(QuizAttempt $attempt, array $values): void
    {
        QuizAttempt::whereKey($attempt->id)->update($values + ['started_at' => DB::raw('started_at')]);
        $attempt->refresh();
    }

    /**
     * The teacher's points for the written answers, and a comment.
     *
     * @param array<int|string, float|int|string> $points by question
     */
    public function mark(QuizAttempt $attempt, array $points, ?string $feedback): QuizAttempt
    {
        return DB::transaction(function () use ($attempt, $points, $feedback) {
            $attempt = QuizAttempt::whereKey($attempt->id)->lockForUpdate()->firstOrFail();
            $questions = $attempt->quiz->questions()->where('type', 'essay')->get()->keyBy('id');
            foreach (QuizAttemptAnswer::where('attempt_id', $attempt->id)->whereIn('question_id', $questions->keys())->get() as $row) {
                if (isset($points[$row->question_id])) {
                    $full = (float) $questions[$row->question_id]->points;
                    $earned = min($full, max(0, (float) $points[$row->question_id]));
                    $row->update(['points_earned' => $earned, 'is_correct' => $earned >= $full, 'answered_at' => $attempt->submitted_at]);
                }
            }
            $this->write($attempt, ['feedback' => trim((string) $feedback) ?: null, 'graded_at' => now()]);
            // The student may have read an earlier result; this one is new to them.
            DB::table('notification_reads')->where('user_id', $attempt->user_id)->where('notification_key', "quiz_mark:{$attempt->id}")->delete();

            return $this->settle($attempt);
        });
    }

    /** A corrected answer or number of points counts for everybody who has already answered. */
    public function regrade(Question $question): void
    {
        $rows = QuizAttemptAnswer::where('question_id', $question->id)->get();
        foreach ($rows as $row) {
            $given = $row->selected_answer[0] ?? null;
            if ($question->type === 'essay') {
                $row->points_earned = min((float) $row->points_earned, (float) $question->points);
                $row->is_correct = (float) $row->points_earned >= (float) $question->points;
            } else {
                $row->is_correct = $this->grading->isRight($question, $given);
                $row->points_earned = $row->is_correct ? (float) $question->points : 0;
            }
            $row->save();
        }
        QuizAttempt::whereIn('id', $rows->pluck('attempt_id'))->whereNotNull('submitted_at')->get()->each(fn ($attempt) => $this->settle($attempt));
    }

    private function learnTopic(int $user, int $topic, bool $right, Carbon $at): void
    {
        $mastery = TopicMastery::firstOrNew(['user_id' => $user, 'topic_id' => $topic]);
        $mastery->answered_count = (int) $mastery->answered_count + 1;
        $mastery->correct_count = (int) $mastery->correct_count + ($right ? 1 : 0);
        $mastery->score = round($mastery->correct_count / $mastery->answered_count * 100, 2);
        $mastery->last_attempt_at = $at;
        $mastery->save();
    }

    /** A passed quiz can be the last thing a finished course was waiting for. */
    public function certificate(QuizAttempt $attempt): void
    {
        try {
            $user = $attempt->user;
            $course = Course::with(['modules.lessons', 'lessons'])->find($attempt->quiz->course_id);
            $progress = $course ? app(CourseProgressService::class)->calculate($user, $course) : null;
            if (! $progress || $progress['lessons_total'] <= 0 || $progress['lessons_done'] < $progress['lessons_total']) {
                return;
            }
            Enrollment::where('student_id', $user->id)->where('course_id', $course->id)->update(['status' => 'completed']);
            $score = (float) $attempt->score;
            app(CertificateService::class)->issue($user, $course, null, $score >= 90 ? 'A+' : ($score >= 80 ? 'A' : ($score >= 70 ? 'B+' : 'B')), (int) round($score));
        } catch (\Throwable $e) {
            report($e); // the result itself is saved
        }
    }

    public static function forget(int $student, Quiz $quiz): void
    {
        DB::afterCommit(function () use ($student, $quiz) {
            app(DashboardAnalyticsService::class)->invalidateUserCache($student);
            Cache::forget("student_notif_payload_{$student}");
            if ($teacher = $quiz->course?->teacher_id) {
                TeacherInboxService::forget($teacher);
            }
        });
    }

    /** Every student of the course, after the quiz itself changed. */
    public static function forgetCourse(int $courseId): void
    {
        foreach (Enrollment::where('course_id', $courseId)->pluck('student_id') as $student) {
            app(DashboardAnalyticsService::class)->invalidateUserCache($student);
            Cache::forget("student_notif_payload_{$student}");
        }
    }

    /** Handed in, with written answers the teacher has not marked. */
    public static function waiting(Builder $attempts): Builder
    {
        return $attempts->whereNotNull('submitted_at')->whereNull('score')->whereHas('answersDetails', fn ($q) => $q->whereNull('answered_at'));
    }

    /**
     * The questions of an open try without their answers, in an order of its own that stays the same after a reload.
     *
     * @return list<array<string, mixed>>
     */
    public static function paper(QuizSitting $sitting): array
    {
        return Question::where('quiz_id', $sitting->quiz_id)->get(['id', 'type', 'question', 'options', 'points'])
            ->sortBy(fn ($q) => md5($sitting->client_uuid.$q->id))
            ->map(fn ($q) => ['id' => $q->id, 'type' => $q->type, 'question' => $q->question, 'options' => $q->type === 'mcq' ? array_values($q->options ?? []) : [], 'points' => (int) $q->points])
            ->values()->all();
    }

    /** @param Collection<int, QuizAttempt> $attempts */
    public static function best(Collection $attempts): ?int
    {
        $best = $attempts->whereNotNull('score')->max(fn ($a) => (float) $a->score);

        return $best === null ? null : (int) round($best);
    }
}
