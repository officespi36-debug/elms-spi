<?php

namespace App\Services;

use App\Models\AssignmentSubmission;
use App\Models\Course;
use App\Models\Deadline;
use App\Models\LabSubmission;
use App\Models\Lesson;
use App\Models\LessonProgress;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\SkillAttempt;
use App\Models\SkillExercise;
use App\Models\User;
use App\Support\LabExercises;
use App\Support\LabTools;
use App\Support\LocalTime;
use App\Support\SkillCatalogue;
use Illuminate\Support\Collection;

/**
 * What one student has really done: lessons finished and scores received. The recommendations and the
 * analytics page both read it, so they never disagree. A score the student may not see yet (not marked,
 * or kept back by the teacher) is not in here.
 */
class StudentLearningFacts
{
    /** A score below this is a gap, unless the quiz or exercise has a pass mark of its own. */
    public static function target(): int
    {
        return (int) config('learning.weak.threshold', 70);
    }

    /** @return array{courses: Collection, results: Collection, quizzes: Collection, exercises: Collection, program: ?string} */
    public static function of(User $student): array
    {
        $courses = self::courses($student);

        return ['courses' => $courses] + self::results($student, $courses);
    }

    /** @return Collection<int, array<string, mixed>> Published courses of the student with their lessons in order. */
    public static function courses(User $student): Collection
    {
        $enrolled = StudentRecords::enrollments($student);
        $courses = Course::whereIn('id', $enrolled->pluck('course_id')->unique()->sort()->values())->where('status', 'published')
            ->orderBy('id')->get(['id', 'title', 'title_kh']);
        if ($courses->isEmpty()) {
            return collect();
        }
        $ids = $courses->modelKeys();
        $lessons = Lesson::query()->leftJoin('modules', 'modules.id', '=', 'lessons.module_id')
            ->where(fn ($q) => $q->whereIn('lessons.course_id', $ids)->orWhere(fn ($q) => $q->whereNull('lessons.course_id')->whereIn('modules.course_id', $ids)))
            ->orderBy('modules.order')->orderBy('lessons.order')->orderBy('lessons.id')
            ->get(['lessons.id', 'lessons.title', 'lessons.kh_title', 'lessons.duration_seconds', 'lessons.course_id', 'modules.course_id as module_course'])
            ->groupBy(fn (Lesson $lesson) => (int) ($lesson->course_id ?: $lesson->module_course));
        $progress = LessonProgress::where('user_id', $student->id)->get(['lesson_id', 'status', 'percent', 'completed_at', 'client_updated_at', 'updated_at'])->keyBy('lesson_id');
        $since = $enrolled->keyBy('course_id');

        return $courses->map(function (Course $course) use ($lessons, $progress, $since) {
            $rows = $lessons->get($course->id, collect())->map(function (Lesson $lesson) use ($progress) {
                $mine = $progress->get($lesson->id);
                $done = $mine && ($mine->status === 'completed' || $mine->completed_at);

                return [
                    'id' => $lesson->id,
                    'km' => $lesson->kh_title ?: $lesson->title,
                    'en' => $lesson->title ?: $lesson->kh_title,
                    'seconds' => (int) $lesson->duration_seconds,
                    'percent' => $done ? 100 : (int) round((float) ($mine?->percent ?? 0)),
                    'done' => $done,
                    'done_on' => $done ? self::day($mine->completed_at ?? $mine->updated_at) : null,
                    'touched' => ($mine?->client_updated_at ?? $mine?->completed_at)?->getTimestamp(),
                ];
            })->values();

            return [
                'id' => $course->id,
                'km' => $course->title_kh ?: $course->title,
                'en' => $course->title ?: $course->title_kh,
                'since' => self::day($since[$course->id]->enrolled_at ?? $since[$course->id]->created_at),
                'lessons' => $rows,
                'done' => $rows->where('done', true)->count(),
                'total' => $rows->count(),
                'last_on' => ($last = $rows->max('touched')) ? self::day(\Carbon\Carbon::createFromTimestamp($last)) : null,
            ];
        });
    }

    /**
     * Every score the student has seen, oldest first. `item` is the same for each try of one quiz or exercise.
     *
     * @return array{results: Collection, quizzes: Collection, exercises: Collection, program: ?string, returned: Collection}
     */
    private static function results(User $student, Collection $courses): array
    {
        $names = $courses->keyBy('id');
        $ids = $names->keys();
        $target = self::target();

        $quizzes = Quiz::whereIn('course_id', $ids)->where('status', 'published')->get(['id', 'course_id', 'lesson_id', 'module_id', 'title', 'type', 'passing_score', 'max_attempts', 'opens_at'])->keyBy('id');
        $attempts = StudentRecords::attempts($student)->filter(fn (QuizAttempt $a) => $quizzes->has($a->quiz_id) && $quizzes[$a->quiz_id]->type !== 'assignment');
        $tries = $attempts->countBy('quiz_id');
        $extra = $tries->isEmpty() ? collect() : app(QuizSittingService::class)->ofStudent($student);
        $closed = $tries->isEmpty() ? collect() : Deadline::where('linked_type', 'quiz')->whereIn('linked_id', $tries->keys()->sort()->values())->oldest('id')->get()->keyBy('linked_id')
            ->filter(fn (Deadline $d) => StudentAssignmentService::closed($d));

        $results = $attempts->whereNotNull('score')->map(function (QuizAttempt $a) use ($quizzes, $tries, $extra, $closed, $target) {
            $quiz = $quizzes[$a->quiz_id];
            $limit = QuizSittingService::limit($quiz, $extra->get($quiz->id));

            return self::row('quiz', $quiz->id, $quiz->title, $quiz->title, $quiz->course_id, $a->score, (int) round((float) $quiz->passing_score) ?: $target, $a->submitted_at, "/student/quiz/{$quiz->id}")
                + ['again' => ! $closed->has($quiz->id) && (! $limit || $tries[$quiz->id] < $limit)];
        });

        $sent = StudentRecords::submissions($student);
        $open = StudentAssignmentService::courseIds($student)->flip();
        $latest = $sent->filter(fn (AssignmentSubmission $s) => $quizzes->has($s->quiz_id) && $quizzes[$s->quiz_id]->type === 'assignment' && $open->has($quizzes[$s->quiz_id]->course_id))->keyBy('quiz_id');
        $returned = collect();
        foreach ($latest as $row) {
            $quiz = $quizzes[$row->quiz_id];
            $state = StudentAssignmentService::state($row);
            if ($state === 'graded' && $row->score !== null) {
                $results->push(self::row('assignment', $quiz->id, $quiz->title, $quiz->title, $quiz->course_id, $row->score, $target, $row->graded_at ?? $row->updated_at, "/student/assignments/{$quiz->id}") + ['again' => false]);
            } elseif ($state === 'returned') {
                $returned->push(['key' => "assignment:{$quiz->id}", 'kind' => 'assignment', 'km' => $quiz->title, 'en' => $quiz->title, 'course_id' => $quiz->course_id, 'href' => "/student/assignments/{$quiz->id}"]);
            }
        }

        SkillPracticeService::ready();
        $exercises = SkillExercise::whereNotNull('program')->where('is_published', true)->orderBy('id')->get(['id', 'slug', 'program', 'title', 'title_en', 'difficulty', 'estimated_minutes', 'passing_percent'])->keyBy('id');
        foreach (SkillAttempt::where('student_id', $student->id)->where('status', 'completed')->orderBy('id')->get(['id', 'exercise_id', 'percent', 'completed_at']) as $a) {
            if ($exercise = $exercises->get($a->exercise_id)) {
                $results->push(self::row('skill', $exercise->id, $exercise->title, $exercise->title_en ?: $exercise->title, null, $a->percent, (int) $exercise->passing_percent ?: $target, $a->completed_at, "/student/skill-practice/{$exercise->slug}")
                    + ['again' => true, 'program' => $exercise->program]);
            }
        }

        PracticeWorkService::ready();
        foreach (LabSubmission::where('user_id', $student->id)->orderBy('id')->get(['id', 'lab_project_id', 'course_id', 'tool', 'title', 'language', 'status', 'score', 'graded_at']) as $work) {
            $href = $work->lab_project_id ? LabTools::workHref($work->tool, $work->language, $work->lab_project_id) : '/student/practice-lab?tab=sent';
            if ($work->status === LabSubmission::GRADED && $work->score !== null) {
                $results->push(self::row('lab', $work->id, $work->title, $work->title, $work->course_id, $work->score, $target, $work->graded_at, $href) + ['again' => false, 'tool' => $work->tool]);
            } elseif ($work->status === 'returned') {
                $returned->push(['key' => "lab:{$work->id}", 'kind' => 'lab', 'km' => $work->title, 'en' => $work->title, 'course_id' => $work->course_id, 'href' => $href]);
            }
        }

        return [
            'results' => $results->sortBy('at')->values(),
            'returned' => $returned,
            'quizzes' => $quizzes,
            'exercises' => $exercises,
            'program' => SkillCatalogue::programOf($student->major),
        ];
    }

    private static function row(string $kind, int $id, string $km, string $en, ?int $course, $score, int $target, $at, string $href): array
    {
        return [
            'item' => "{$kind}:{$id}", 'kind' => $kind, 'km' => $km, 'en' => $en, 'course_id' => $course,
            'score' => round((float) $score, 1), 'target' => $target, 'at' => LocalTime::fromUtc($at)?->toIso8601String(), 'on' => self::day($at), 'href' => $href,
        ];
    }

    /** The day in Cambodia. */
    public static function day($moment): ?string
    {
        return LocalTime::fromUtc($moment)?->toDateString();
    }
}
