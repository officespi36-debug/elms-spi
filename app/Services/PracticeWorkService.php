<?php

namespace App\Services;

use App\Models\Course;
use App\Models\Enrollment;
use App\Models\LabProject;
use App\Models\LabRun;
use App\Models\LabSubmission;
use App\Models\PortfolioFile;
use App\Models\PortfolioProject;
use App\Models\User;
use App\Support\LabExercises;
use App\Support\LabTools;
use App\Support\TeacherNames;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Lab runs, lab work handed in, and portfolio projects. */
class PracticeWorkService
{
    public static function createSchema(): void
    {
        if (Schema::hasTable('lab_projects') && ! Schema::hasColumn('lab_projects', 'exercise')) {
            Schema::table('lab_projects', fn (Blueprint $table) => $table->string('exercise', 40)->nullable());
        }
        if (! Schema::hasTable('lab_runs')) {
            Schema::create('lab_runs', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->string('tool', 20);
                $table->string('exercise', 40)->nullable();
                $table->boolean('ok')->nullable(); // null: this lab has no right or wrong outcome
                $table->json('summary')->nullable();
                $table->mediumText('input');
                $table->mediumText('output')->nullable();
                $table->unsignedInteger('ms')->default(0);
                $table->timestamps();
                $table->index(['user_id', 'tool', 'id']);
            });
        }
        if (! Schema::hasTable('lab_submissions')) {
            Schema::create('lab_submissions', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->unsignedBigInteger('lab_project_id')->nullable()->index(); // the saved work may be deleted later
                $table->foreignId('course_id')->constrained()->cascadeOnDelete();
                $table->string('tool', 20);
                $table->string('exercise', 40)->nullable();
                $table->string('title', 120);
                $table->string('language', 20);
                $table->mediumText('content');
                $table->mediumText('output')->nullable();
                $table->text('note')->nullable();
                $table->unsignedInteger('runs')->default(0);
                $table->string('status', 20)->default(LabSubmission::SUBMITTED);
                $table->decimal('score', 5, 2)->nullable();
                $table->text('feedback')->nullable();
                $table->unsignedBigInteger('graded_by')->nullable();
                $table->timestamp('graded_at')->nullable();
                $table->timestamp('submitted_at')->nullable();
                $table->unsignedSmallInteger('sends')->default(1);
                $table->timestamps();
                $table->index(['course_id', 'status']);
                $table->index(['user_id', 'tool']);
            });
        }
        if (! Schema::hasTable('portfolio_projects')) {
            Schema::create('portfolio_projects', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->unsignedBigInteger('course_id')->nullable();
                $table->string('title', 150);
                $table->string('summary', 300)->nullable();
                $table->text('description')->nullable();
                $table->string('link_url', 500)->nullable();
                $table->string('status', 20)->default(PortfolioProject::DRAFT);
                $table->boolean('on_show')->default(true);
                $table->timestamp('submitted_at')->nullable();
                $table->timestamp('reviewed_at')->nullable();
                $table->timestamps();
                $table->index(['user_id', 'status']);
                $table->index(['course_id', 'status']);
                $table->index(['status', 'on_show', 'reviewed_at']);
            });
        }
        if (! Schema::hasTable('portfolio_files')) {
            Schema::create('portfolio_files', function (Blueprint $table) {
                $table->id();
                $table->foreignId('project_id')->constrained('portfolio_projects')->cascadeOnDelete();
                $table->string('name', 200);
                $table->unsignedInteger('size');
                $table->string('mime', 100);
                $table->timestamps();
            });
        }
        if (! Schema::hasTable('portfolio_reviews')) {
            Schema::create('portfolio_reviews', function (Blueprint $table) {
                $table->id();
                $table->foreignId('project_id')->constrained('portfolio_projects')->cascadeOnDelete();
                $table->unsignedBigInteger('reviewer_id')->nullable();
                $table->string('decision', 20);
                $table->text('comment')->nullable();
                $table->timestamps();
            });
        }
    }

    public static function ready(): void
    {
        StoredFiles::ensure('practice_work', fn () => Schema::hasTable('portfolio_reviews'), fn () => self::createSchema());
    }

    // ---- Courses

    /**
     * Every course the student is enrolled in that has a teacher to read the work. Unlike assignments,
     * lab work is not tied to the student's own major.
     *
     * @return list<array<string, mixed>>
     */
    public static function courses(User $student): array
    {
        $courses = Course::whereIn('id', Enrollment::where('student_id', $student->id)->whereIn('status', ['active', 'completed'])->select('course_id'))
            ->where('status', 'published')->whereNotNull('teacher_id')->orderBy('title')->get(['id', 'title', 'title_kh', 'teacher_id']);
        TeacherNames::on($courses);

        return $courses->map(fn (Course $course) => self::course($course) + ['teacher' => self::name($course->teacher)])->all();
    }

    /** @return array{id: int, km: string, en: string}|null */
    public static function course(?Course $course): ?array
    {
        return $course ? ['id' => $course->id, 'km' => $course->title_kh ?: $course->title, 'en' => $course->title ?: $course->title_kh] : null;
    }

    /** @return array{km: string, en: string}|null */
    public static function name(?User $user): ?array
    {
        return $user ? ['km' => $user->name_kh ?: $user->name, 'en' => $user->name] : null;
    }

    // ---- Lab work

    /** @return array<string, mixed> A run as a line of the history. */
    public static function runRow(LabRun $run): array
    {
        return [
            'id' => $run->id,
            'tool' => $run->tool,
            'exercise' => LabExercises::title($run->tool, $run->exercise),
            'ok' => $run->ok,
            'summary' => $run->summary ?? [],
            'ms' => (int) $run->ms,
            'at' => $run->created_at?->toIso8601String(),
        ];
    }

    private const RUN_COLUMNS = ['id', 'tool', 'exercise', 'ok', 'summary', 'ms', 'created_at'];

    /** @param list<string> $tools */
    public static function runs(User $student, array $tools = [], int $limit = 30): Collection
    {
        return LabRun::where('user_id', $student->id)->when($tools, fn ($q) => $q->whereIn('tool', $tools))
            ->orderByDesc('id')->limit($limit)->get(self::RUN_COLUMNS)->map(fn (LabRun $run) => self::runRow($run));
    }

    /** @return array<string, mixed> Work handed in, as its student sees it. */
    public static function sentRow(LabSubmission $row): array
    {
        $answered = $row->status !== LabSubmission::SUBMITTED;

        return [
            'id' => $row->id,
            'project_id' => $row->lab_project_id,
            'tool' => $row->tool,
            'exercise' => LabExercises::title($row->tool, $row->exercise),
            'title' => $row->title,
            'status' => $row->status,
            'course' => self::course($row->course),
            'score' => $row->status === LabSubmission::GRADED ? $row->score : null,
            'feedback' => $answered ? $row->feedback : null,
            'at' => $row->submitted_at?->toIso8601String(),
            'answered_at' => $answered ? $row->graded_at?->toIso8601String() : null,
            'href' => $row->lab_project_id ? LabTools::workHref($row->tool, $row->language, $row->lab_project_id) : null,
        ];
    }

    private const SENT_COLUMNS = ['id', 'lab_project_id', 'course_id', 'tool', 'exercise', 'title', 'language', 'status', 'score', 'feedback', 'graded_at', 'submitted_at'];

    /** @param list<string> $tools */
    public static function sent(User $student, array $tools = []): Collection
    {
        return LabSubmission::where('user_id', $student->id)->when($tools, fn ($q) => $q->whereIn('tool', $tools))
            ->with('course:id,title,title_kh')->orderByDesc('submitted_at')->limit(200)->get(self::SENT_COLUMNS)
            ->map(fn (LabSubmission $row) => self::sentRow($row));
    }

    /** @return array<string, mixed> What the workspace of these labs needs besides the lab itself. */
    public static function workspace(User $student, array $tools): array
    {
        self::ready();

        return ['runs' => self::runs($student, $tools), 'sent' => self::sent($student, $tools), 'courses' => self::courses($student)];
    }

    /** The readable part of saved work: the report of a worksheet, or the code itself. */
    public static function readable(string $language, string $content): string
    {
        if ($language !== LabProject::WORKSHEET) {
            return $content;
        }
        $kept = json_decode($content, true);

        return (string) ($kept['report'] ?? '');
    }

    // ---- Portfolio

    /** @return array<string, mixed> */
    public static function file(PortfolioFile $file): array
    {
        return ['id' => $file->id, 'name' => $file->name, 'size' => (int) $file->size, 'picture' => $file->isPicture(), 'pdf' => $file->mime === 'application/pdf', 'url' => "/portfolio-files/{$file->id}"];
    }

    /** @return array<string, mixed> A project as a card. Needs files and course loaded. */
    public static function card(PortfolioProject $project): array
    {
        $picture = $project->files->first(fn (PortfolioFile $file) => $file->isPicture());

        return [
            'id' => $project->id,
            'title' => $project->title,
            'summary' => $project->summary,
            'status' => $project->status,
            'on_show' => $project->on_show,
            'course' => self::course($project->course),
            'cover' => $picture ? "/portfolio-files/{$picture->id}" : null,
            'files' => $project->files->count(),
            'submitted_at' => $project->submitted_at?->toIso8601String(),
            'reviewed_at' => $project->reviewed_at?->toIso8601String(),
            'updated_at' => $project->updated_at?->toIso8601String(),
        ];
    }

    /** @return array<string, mixed> Everything in a project, without who may see what: the caller decides that. */
    public static function whole(PortfolioProject $project): array
    {
        return self::card($project) + [
            'description' => $project->description,
            'link_url' => StudentAssignmentService::webLink($project->link_url),
            'attachments' => $project->files->map(fn (PortfolioFile $file) => self::file($file))->all(),
        ];
    }

    /** @return list<array<string, mixed>> */
    public static function reviews(PortfolioProject $project): array
    {
        return $project->reviews()->with('reviewer:id,name,name_kh')->get()->map(fn ($review) => [
            'id' => $review->id,
            'decision' => $review->decision,
            'comment' => $review->comment,
            'by' => self::name($review->reviewer),
            'at' => $review->created_at?->toIso8601String(),
        ])->all();
    }

    public static function deleteFile(PortfolioFile $file): void
    {
        DB::transaction(function () use ($file) {
            StoredFiles::delete($file->slot());
            $file->delete();
        });
    }

    // ---- What waits for a teacher

    /** @param iterable<int> $courseIds */
    public static function waitingLabs(iterable $courseIds): \Illuminate\Database\Eloquent\Builder
    {
        return LabSubmission::whereIn('course_id', $courseIds)->where('status', LabSubmission::SUBMITTED);
    }

    /** @param iterable<int> $courseIds */
    public static function waitingProjects(iterable $courseIds): \Illuminate\Database\Eloquent\Builder
    {
        return PortfolioProject::whereIn('course_id', $courseIds)->where('status', PortfolioProject::SUBMITTED);
    }
}
