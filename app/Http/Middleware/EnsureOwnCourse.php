<?php

namespace App\Http\Middleware;

use App\Models\AiGeneratedContent;
use App\Models\AssignmentSubmission;
use App\Models\Chapter;
use App\Models\Course;
use App\Models\CourseMaterial;
use App\Models\CourseVideo;
use App\Models\Deadline;
use App\Models\Enrollment;
use App\Models\LabIntegration;
use App\Models\Lesson;
use App\Models\Module;
use App\Models\Question;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\StudentQuestion;
use App\Models\TeacherSchedule;
use App\Support\AccessDenied;
use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * A teacher works only on courses assigned to them, and on what belongs to those courses.
 *
 * Checks every record named in the address, and in the form of a change. Records that do not
 * exist are left to the controller, which answers 404 or a validation message.
 */
class EnsureOwnCourse
{
    /** Address part or form field => model. */
    private const MODELS = [
        'course' => Course::class,
        'module' => Module::class,
        'chapter' => Chapter::class,
        'lesson' => Lesson::class,
        'content' => Lesson::class,
        'quiz' => Quiz::class,
        'question' => Question::class,
        'video' => CourseVideo::class,
        'material' => CourseMaterial::class,
        'lab' => LabIntegration::class,
        'aiContent' => AiGeneratedContent::class,
        'schedule' => TeacherSchedule::class,
        'deadline' => Deadline::class,
        'submission' => AssignmentSubmission::class,
        'attempt' => QuizAttempt::class,
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if ($user?->role !== 'teacher') {
            return $next($request);
        }

        foreach ($this->named($request) as [$class, $value]) {
            $record = $value instanceof Model ? $value : (is_scalar($value) ? $class::find($value) : null);
            if ($record && $this->ownerOf($record) !== (int) $user->id) {
                return AccessDenied::respond($request, AccessDenied::COURSE);
            }
        }

        $student = $request->route('student') ?? ($request->routeIs('teacher.reports.export-student') ? $request->route('id') : null);
        if ($student !== null && ! $this->teaches((int) $user->id, $student)) {
            return AccessDenied::respond($request, AccessDenied::COURSE);
        }

        return $next($request);
    }

    /** @return list<array{class-string<Model>, mixed}> */
    private function named(Request $request): array
    {
        $found = [];
        foreach ($request->route()->parameters() as $name => $value) {
            if (isset(self::MODELS[$name])) {
                $found[] = [self::MODELS[$name], $value];
            }
        }
        if ($request->routeIs('teacher.reports.export-course')) {
            $found[] = [Course::class, $request->route('id')];
        }
        if ($request->routeIs('teacher.discussions.answer')) {
            $found[] = [StudentQuestion::class, $request->route('id')];
        }
        if ($request->isMethod('GET')) {
            return $found;
        }

        foreach (['course', 'module', 'chapter', 'lesson', 'quiz'] as $name) {
            if ($request->filled("{$name}_id")) {
                $found[] = [self::MODELS[$name], $request->input("{$name}_id")];
            }
        }

        // Reordering sends a list of records.
        if (str_ends_with($request->path(), '/reorder')) {
            $kind = str_contains($request->path(), 'contents/')
                ? (in_array($request->input('entity'), ['module', 'chapter'], true) ? $request->input('entity') : 'lesson')
                : (str_contains($request->path(), 'lessons/') ? 'lesson' : 'module');
            foreach (['items', 'modules', 'lessons'] as $field) {
                foreach ((array) $request->input($field, []) as $item) {
                    $found[] = [self::MODELS[$kind], is_array($item) ? ($item['id'] ?? null) : $item];
                }
            }
        }

        return $found;
    }

    private function ownerOf(Model $record): ?int
    {
        if ($record instanceof Course || $record instanceof TeacherSchedule || $record instanceof Deadline) {
            return $record->teacher_id === null ? null : (int) $record->teacher_id;
        }

        $courseId = match (true) {
            $record instanceof Chapter => $record->module?->course_id,
            // Some lessons carry no course of their own, only a module.
            $record instanceof Lesson => $record->course_id ?? $record->module?->course_id ?? $record->chapter?->module?->course_id,
            $record instanceof Question, $record instanceof QuizAttempt => $record->quiz?->course_id,
            $record instanceof AssignmentSubmission => $record->quiz?->course_id ?? $record->course_id,
            $record instanceof Quiz => $record->course_id ?? $record->module?->course_id,
            default => $record->course_id ?? $record->lesson?->course_id ?? $record->lesson?->module?->course_id,
        };
        $owner = $courseId ? Course::whereKey($courseId)->value('teacher_id') : null;

        return $owner === null ? null : (int) $owner;
    }

    private function teaches(int $teacherId, mixed $student): bool
    {
        return Enrollment::where('student_id', $student instanceof Model ? $student->getKey() : $student)
            ->whereHas('course', fn ($course) => $course->where('teacher_id', $teacherId))
            ->exists();
    }
}
