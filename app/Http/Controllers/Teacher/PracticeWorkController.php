<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\LabSubmission;
use App\Models\PortfolioProject;
use App\Models\PortfolioReview;
use App\Services\PracticeWorkService;
use App\Services\TeacherInboxService;
use App\Support\LabExercises;
use App\Support\LabTools;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

/** Lab work to grade and portfolio projects to review, in the teacher's own courses only. */
class PracticeWorkController extends Controller
{
    public function index(Request $request): Response
    {
        PracticeWorkService::ready();
        $courses = $this->courses($request)->orderBy('title')->get(['id', 'title', 'title_kh']);
        $with = ['user:id,name,name_kh,student_code', 'course:id,title,title_kh'];

        return Inertia::render('Teacher/PracticeWork/Index', [
            'courses' => $courses->map(fn (Course $course) => PracticeWorkService::course($course)),
            // What waits comes first, the longest waiting at the top.
            'labs' => LabSubmission::whereIn('course_id', $courses->pluck('id'))->with($with)
                ->orderByRaw("CASE WHEN status = 'submitted' THEN 0 ELSE 1 END")->orderByDesc('submitted_at')->limit(300)
                ->get(['id', 'user_id', 'course_id', 'tool', 'exercise', 'title', 'status', 'score', 'submitted_at'])
                ->map(fn (LabSubmission $row) => $this->labRow($row)),
            'projects' => PortfolioProject::whereIn('course_id', $courses->pluck('id'))->where('status', '!=', PortfolioProject::DRAFT)->with([...$with, 'files'])
                ->orderByRaw("CASE WHEN status = 'submitted' THEN 0 ELSE 1 END")->orderByDesc('submitted_at')->limit(300)->get()
                ->map(fn (PortfolioProject $row) => $this->projectRow($row)),
        ]);
    }

    public function lab(Request $request, int $submission): JsonResponse
    {
        PracticeWorkService::ready();
        $row = $this->labs($request)->with(['user:id,name,name_kh,student_code', 'course:id,title,title_kh'])->findOrFail($submission);

        return response()->json(['work' => $this->labRow($row) + [
            'language' => $row->language,
            'text' => PracticeWorkService::readable($row->language, $row->content),
            'output' => $row->output,
            'note' => $row->note,
            'runs' => $row->runs,
            'sends' => $row->sends,
            'feedback' => $row->feedback,
            'steps' => LabExercises::find($row->tool, $row->exercise)['steps'] ?? [],
        ]]);
    }

    public function grade(Request $request, int $submission): JsonResponse
    {
        $data = $request->validate([
            'decision' => ['required', 'in:graded,returned'],
            'score' => ['nullable', 'required_if:decision,graded', 'numeric', 'between:0,100'],
            'feedback' => ['nullable', 'required_if:decision,returned', 'string', 'max:3000'],
            'seen' => ['required', 'integer'],
        ]);
        PracticeWorkService::ready();
        $row = $this->labs($request)->findOrFail($submission);
        $graded = $data['decision'] === LabSubmission::GRADED;
        // "seen" is the version the teacher read: the student may have sent a new one in the meantime.
        $saved = LabSubmission::whereKey($row->id)->where('sends', $data['seen'])->update([
            'status' => $data['decision'],
            'score' => $graded ? $data['score'] : null,
            'feedback' => $data['feedback'] ?? null,
            'graded_by' => $request->user()->id,
            'graded_at' => now(),
            'updated_at' => now(),
        ]);
        abort_unless($saved, 409, 'និស្សិតទើបតែផ្ញើកំណែថ្មី។ សូមបើកម្តងទៀត (The student has just sent a new version. Open it again).');
        $this->tell($request, $row->user_id);

        return $this->lab($request, $submission);
    }

    public function project(Request $request, int $project): JsonResponse
    {
        PracticeWorkService::ready();
        $row = $this->projects($request)->with(['files', 'user:id,name,name_kh,student_code', 'course:id,title,title_kh'])->findOrFail($project);

        return response()->json(['work' => $this->projectRow($row) + PracticeWorkService::whole($row) + ['reviews' => PracticeWorkService::reviews($row)]]);
    }

    public function review(Request $request, int $project): JsonResponse
    {
        $data = $request->validate([
            'decision' => ['required', 'in:approved,changes'],
            'comment' => ['nullable', 'required_if:decision,changes', 'string', 'max:3000'],
        ]);
        PracticeWorkService::ready();
        $row = $this->projects($request)->findOrFail($project);
        DB::transaction(function () use ($request, $row, $data) {
            // The student may have taken the project back since the page was opened.
            $saved = PortfolioProject::whereKey($row->id)->whereIn('status', [PortfolioProject::SUBMITTED, PortfolioProject::APPROVED])
                ->update(['status' => $data['decision'], 'reviewed_at' => now(), 'updated_at' => now()]);
            abort_unless($saved, 409, 'និស្សិតកំពុងកែគម្រោងនេះ (The student is changing this project).');
            PortfolioReview::create(['project_id' => $row->id, 'reviewer_id' => $request->user()->id, 'decision' => $data['decision'], 'comment' => $data['comment'] ?? null]);
        });
        $this->tell($request, $row->user_id);

        return $this->project($request, $project);
    }

    // ---- Helpers

    /** The teacher's counts and the student's notifications are drawn again at once. */
    private function tell(Request $request, int $student): void
    {
        TeacherInboxService::forget($request->user()->id);
        Cache::forget("student_notif_payload_{$student}");
    }

    private function courses(Request $request)
    {
        return Course::where('teacher_id', $request->user()->id);
    }

    private function labs(Request $request)
    {
        return LabSubmission::whereIn('course_id', $this->courses($request)->select('id'));
    }

    private function projects(Request $request)
    {
        return PortfolioProject::whereIn('course_id', $this->courses($request)->select('id'))->where('status', '!=', PortfolioProject::DRAFT);
    }

    private function student($user): array
    {
        return (PracticeWorkService::name($user) ?? ['km' => '—', 'en' => '—']) + ['code' => $user?->student_code];
    }

    private function labRow(LabSubmission $row): array
    {
        $tool = LabTools::find($row->tool);

        return [
            'id' => $row->id,
            'student' => $this->student($row->user),
            'course' => PracticeWorkService::course($row->course),
            'tool' => $row->tool,
            'lab' => ['km' => $tool['km'] ?? $row->tool, 'en' => $tool['en'] ?? $row->tool],
            'exercise' => LabExercises::title($row->tool, $row->exercise),
            'title' => $row->title,
            'status' => $row->status,
            'score' => $row->score,
            'submitted_at' => $row->submitted_at?->toIso8601String(),
        ];
    }

    private function projectRow(PortfolioProject $row): array
    {
        return PracticeWorkService::card($row) + ['student' => $this->student($row->user)];
    }
}
