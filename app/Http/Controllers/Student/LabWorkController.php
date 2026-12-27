<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\LabProject;
use App\Models\LabRun;
use App\Models\LabSubmission;
use App\Services\PracticeWorkService;
use App\Services\TeacherInboxService;
use App\Support\LabExercises;
use App\Support\LabTools;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/** Runs of the practice labs, and lab work handed in to a teacher. Every query starts from the student. */
class LabWorkController extends Controller
{
    public function storeRun(Request $request): JsonResponse
    {
        $data = $request->validate([
            'tool' => ['required', Rule::in(LabTools::codes())],
            'exercise' => ['nullable', 'string', 'max:40'],
            'ok' => ['nullable', 'boolean'],
            'summary' => ['nullable', 'array', 'max:4'],
            'summary.*.km' => ['present', 'nullable', 'string', 'max:150'],
            'summary.*.en' => ['present', 'nullable', 'string', 'max:150'],
            'summary.*.v' => ['present', 'nullable', 'string', 'max:150'],
            'input' => ['required', 'string', 'max:60000'],
            'output' => ['nullable', 'string', 'max:30000'],
            'ms' => ['nullable', 'integer', 'between:0,3600000'],
        ]);
        abort_unless(LabTools::find($data['tool'])['open'], 404);
        PracticeWorkService::ready();

        $data['exercise'] = LabExercises::known($data['tool'], $data['exercise'] ?? null);
        $data['ms'] ??= 0;
        $run = LabRun::create($data + ['user_id' => $request->user()->id]);
        // Every tenth run is enough to keep the history from growing without end.
        if ($run->id % 10 === 0) {
            $mine = LabRun::where('user_id', $run->user_id)->where('tool', $run->tool);
            $oldest = (clone $mine)->orderByDesc('id')->skip(LabRun::KEPT)->value('id');
            if ($oldest) {
                $mine->where('id', '<=', $oldest)->delete();
            }
        }

        return response()->json(['run' => PracticeWorkService::runRow($run)], 201);
    }

    public function showRun(Request $request, int $run): JsonResponse
    {
        PracticeWorkService::ready();
        $found = LabRun::where('user_id', $request->user()->id)->findOrFail($run);

        return response()->json(['run' => PracticeWorkService::runRow($found) + ['exercise_id' => $found->exercise, 'input' => $found->input, 'output' => $found->output]]);
    }

    /** Hands in saved work, or hands it in again after the teacher sent it back. */
    public function submit(Request $request): JsonResponse
    {
        $data = $request->validate([
            'project_id' => ['required', 'integer'],
            'course_id' => ['required', 'integer'],
            'note' => ['nullable', 'string', 'max:1000'],
        ]);
        PracticeWorkService::ready();
        $user = $request->user();
        $work = LabProject::where('user_id', $user->id)->findOrFail($data['project_id']);
        abort_unless(in_array((int) $data['course_id'], array_column(PracticeWorkService::courses($user), 'id'), true), 422, 'សូមជ្រើសវគ្គសិក្សារបស់អ្នក (Choose one of your courses).');
        $tool = $work->tool ?? LabTools::ofLanguage($work->language);
        $tools = $work->language === 'mermaid' ? ['LAB-06', 'LAB-07'] : [$tool];
        $runs = LabRun::where('user_id', $user->id)->whereIn('tool', $tools);
        $count = (clone $runs)->count();
        // A diagram is drawn, not run.
        abort_if($count === 0 && $work->language !== 'mermaid', 422, 'សូមដំណើរការ (Run) យ៉ាងតិចម្តង មុននឹងប្រគល់ (Run the lab at least once first).');

        [$row, $before] = DB::transaction(function () use ($user, $work, $data, $tool, $count, $runs) {
            LabProject::whereKey($work->id)->lockForUpdate()->first(); // a double click hands in once
            $row = LabSubmission::where('user_id', $user->id)->where('lab_project_id', $work->id)->latest('id')->first();
            abort_if($row?->status === LabSubmission::GRADED, 422, 'គ្រូបានដាក់ពិន្ទុរួចហើយ។ សូមរក្សាទុកជាការងារថ្មី (Already graded. Save it as new work to hand in again).');
            $before = $row?->course_id;
            $row ??= new LabSubmission(['user_id' => $user->id, 'lab_project_id' => $work->id, 'sends' => 0]);
            $row->fill([
                'course_id' => $data['course_id'],
                'tool' => $tool,
                'exercise' => $work->exercise,
                'title' => $work->title,
                'language' => $work->language,
                'content' => $work->content,
                // Only the output of this exact code: an older run would mislead the teacher.
                'output' => $work->language === LabProject::WORKSHEET ? null : self::printed($runs->latest('id')->get(['id', 'input', 'output'])
                    ->first(fn (LabRun $run) => trim((string) (json_decode((string) $run->input, true)['code'] ?? '')) === trim($work->content))),
                'note' => $data['note'] ?? null,
                'runs' => $count,
                'status' => LabSubmission::SUBMITTED,
                'submitted_at' => now(),
                'sends' => $row->sends + 1,
            ])->save();

            return [$row, $before];
        });
        $this->tell([$before, $row->course_id]);

        return response()->json(['sent' => PracticeWorkService::sentRow($row->load('course:id,title,title_kh'))]);
    }

    /** Takes back work the teacher has not answered yet. */
    public function withdraw(Request $request, int $submission): JsonResponse
    {
        PracticeWorkService::ready();
        $row = LabSubmission::where('user_id', $request->user()->id)->findOrFail($submission);
        // Asked again in the same statement, because the teacher may be grading it at this moment.
        $gone = LabSubmission::whereKey($row->id)->where('status', LabSubmission::SUBMITTED)->delete();
        abort_unless($gone, 422, 'គ្រូបានឆ្លើយតបរួចហើយ (Your teacher has already answered).');
        $this->tell([$row->course_id]);

        return response()->json(['deleted' => true]);
    }

    /** @param list<int|null> $courseIds */
    private function tell(array $courseIds): void
    {
        Course::whereIn('id', array_filter($courseIds))->pluck('teacher_id')->filter()->unique()->each(fn ($id) => TeacherInboxService::forget((int) $id));
    }

    /** What the run printed: empty when it printed nothing, null when there was no run. */
    private static function printed(?LabRun $run): ?string
    {
        return $run ? (string) $run->output : null;
    }
}
