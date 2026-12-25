<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\AssignmentSubmission;
use App\Models\Enrollment;
use App\Models\LabProject;
use App\Models\SkillAttempt;
use App\Support\LabTools;
use App\Support\LocalTime;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Inertia\Inertia;

/** The student's own finished work: assignments handed in, lab projects and skill exercises completed. */
class PortfolioController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        $courseIds = Enrollment::where('student_id', $user->id)
            ->whereIn('status', ['active', 'completed'])
            ->pluck('course_id')
            ->all();

        $projects = AssignmentSubmission::query()
            ->with(['quiz:id,title,type,course_id', 'course:id,title,title_kh,major_id'])
            ->where('user_id', $user->id)
            ->where('status', '!=', 'draft')
            ->whereNotNull('submitted_at')
            ->orderByDesc('submitted_at')
            ->get()
            ->map(function (AssignmentSubmission $work) use ($user, $courseIds) {
                // Same rules as Student\AssignmentController::authorizeAssignment, so no link leads to an error page.
                $canOpen = $work->quiz
                    && strtolower((string) $work->quiz->type) === 'assignment'
                    && in_array($work->quiz->course_id, $courseIds)
                    && (empty($user->major_id) || (int) $work->course?->major_id === (int) $user->major_id);

                return [
                    'id' => $work->id,
                    'title' => $work->title ?: $work->quiz?->title,
                    'course' => $work->course?->title,
                    'course_kh' => $work->course?->title_kh,
                    'date' => LocalTime::fromUtc($work->submitted_at)?->format('d/m/Y'),
                    'status' => match (true) {
                        $work->status === 'returned' => 'returned',
                        $work->status === 'graded' || $work->score !== null || $work->graded_at !== null => 'graded',
                        default => 'submitted',
                    },
                    'score' => $work->score !== null ? (int) round((float) $work->score) : null,
                    'feedback' => $work->feedback,
                    'file_name' => $work->file_name,
                    'link_url' => preg_match('#^https?://#i', (string) $work->link_url) ? $work->link_url : null,
                    'href' => $canOpen ? "/student/assignments/{$work->quiz_id}" : null,
                ];
            });

        $exercises = Schema::hasTable('skill_attempts')
            ? SkillAttempt::query()
                ->with('exercise:id,title,slug,is_published')
                ->where('student_id', $user->id)
                ->where('status', 'completed')
                ->orderByDesc('percent')
                ->orderByDesc('completed_at')
                ->get()
                ->filter(fn (SkillAttempt $attempt) => $attempt->exercise !== null)
                ->unique('exercise_id')
                ->map(fn (SkillAttempt $attempt) => [
                    'id' => $attempt->id,
                    'title' => $attempt->exercise->title,
                    'percent' => (int) round((float) $attempt->percent),
                    'date' => LocalTime::fromUtc($attempt->completed_at)?->format('d/m/Y'),
                    'href' => $attempt->exercise->is_published ? "/student/skill-practice/{$attempt->exercise->slug}" : null,
                ])
                ->values()
            : [];

        return Inertia::render('Student/Portfolio/Index', [
            'projects' => $projects,
            'exercises' => $exercises,
            'labProjects' => Schema::hasTable('lab_projects')
                ? LabProject::where('user_id', $user->id)
                    ->where('in_portfolio', true)
                    ->orderByDesc('updated_at')
                    ->get()
                    ->map(fn (LabProject $work) => [
                        'id' => $work->id,
                        'title' => $work->title,
                        'language' => $work->language,
                        'tool' => $work->tool,
                        'tool_name' => $work->tool ? LabTools::find($work->tool) : null,
                        'date' => LocalTime::fromUtc($work->updated_at)?->format('d/m/Y'),
                    ])
                : [],
        ]);
    }
}
