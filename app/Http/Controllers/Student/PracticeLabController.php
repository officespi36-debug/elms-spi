<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\LabProject;
use App\Models\LabRun;
use App\Services\PracticeWorkService;
use App\Services\SensorService;
use App\Services\StartPlanService;
use App\Support\LabExercises;
use App\Support\LabTools;
use App\Support\Programs;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Inertia\Inertia;

/** The Virtual Practice Hub: five programs, their labs, and the workspace of each lab. */
class PracticeLabController extends Controller
{
    public function index(Request $request)
    {
        return $this->hub($request, null);
    }

    public function tourism(Request $request)
    {
        return $this->hub($request, 'TUM');
    }

    public function english(Request $request)
    {
        return $this->hub($request, 'ENG');
    }

    public function agronomy(Request $request)
    {
        return $this->hub($request, 'AG');
    }

    public function socialWork(Request $request)
    {
        return $this->hub($request, 'SW');
    }

    /** The IT labs, or the shared page for code, SQL and diagrams when the address names one. */
    public function it(Request $request)
    {
        if (! $request->hasAny(['tool', 'project', 'diagram'])) {
            return $this->hub($request, 'IT');
        }
        // Parts of this page an administrator has not closed.
        $open = array_column(LabTools::open(), 'code');
        $has = fn (string ...$codes) => (bool) array_intersect($codes, $open);
        $languages = [
            ...($has('LAB-01', 'LAB-04') ? ['python', 'c', 'php', 'javascript'] : []),
            ...($has('LAB-05') ? ['sql'] : []),
            ...($has('LAB-06', 'LAB-07') ? ['mermaid'] : []),
        ];
        abort_if($languages === [], 404);
        $codes = array_values(array_intersect(['LAB-01', 'LAB-04', 'LAB-05', 'LAB-06', 'LAB-07'], $open));

        return Inertia::render('Student/PracticeLab/ItLab', [
            'languages' => $languages,
            'exercises' => collect($codes)->flatMap(fn (string $code) => array_map(fn (array $row) => $row + ['tool' => $code], LabExercises::of($code)))->values(),
            'projects' => Schema::hasTable('lab_projects')
                ? LabProject::where('user_id', $request->user()->id)
                    ->whereIn('language', $languages)
                    ->orderByDesc('updated_at')
                    ->get(['id', 'title', 'language', 'in_portfolio'])
                : [],
            'work' => PracticeWorkService::workspace($request->user(), ['LAB-01', 'LAB-04', 'LAB-05', 'LAB-06', 'LAB-07']),
        ]);
    }

    /** One tool of the practice hub, with the student's own saved work for it. */
    public function tool(Request $request, string $tool)
    {
        $found = LabTools::find($tool);
        abort_unless($found && $found['open'], 404);
        if (! str_starts_with($found['href'], '/student/practice-lab/tools/')) {
            return redirect($found['href']);
        }

        return Inertia::render('Student/PracticeLab/Tool', [
            'tool' => $found,
            // The exercise on field readings waits until the school has a field sensor.
            'exercises' => array_values(array_filter(LabExercises::of($tool), fn (array $row) => $row['id'] !== 'real-field' || SensorService::any())),
            'projects' => Schema::hasColumn('lab_projects', 'tool')
                ? LabProject::where('user_id', $request->user()->id)->where('tool', $tool)
                    ->orderByDesc('updated_at')->get(['id', 'title', 'in_portfolio'])
                : [],
            'work' => PracticeWorkService::workspace($request->user(), [$tool]),
        ]);
    }

    private function hub(Request $request, ?string $program)
    {
        PracticeWorkService::ready();
        $student = $request->user();
        $own = $student->role === 'student' ? Programs::of($student) : null;
        // The address of another program (an old link) leads to the student's own one.
        if ($own && $program && $program !== $own) {
            return redirect()->route('student.practice-lab');
        }
        $runs = LabRun::where('user_id', $student->id)->groupBy('tool')->selectRaw('tool, COUNT(*) as times, MAX(created_at) as last_at')->get()->keyBy('tool');

        return Inertia::render('Student/PracticeLab/Index', [
            'program' => $own ?? $program,
            'own' => $own !== null,
            'planned' => (object) ($own ? app(StartPlanService::class)->reasons($student, 'lab') : []),
            // Names of labs of an earlier program, for the history.
            'others' => $own ? array_values(array_map(fn (array $tool) => ['code' => $tool['code'], 'km' => $tool['km'], 'en' => $tool['en']],
                array_filter(LabTools::all(), fn (array $tool) => $tool['program'] !== $own))) : [],
            'labs' => array_values(array_map(fn (array $tool) => [
                'code' => $tool['code'],
                'program' => $tool['program'],
                'km' => $tool['km'],
                'en' => $tool['en'],
                'href' => $tool['href'],
                'exercises' => array_column(LabExercises::of($tool['code']), 'title'),
                'runs' => (int) ($runs[$tool['code']]->times ?? 0),
            ], array_filter(LabTools::open(), fn (array $tool) => ! $own || $tool['program'] === $own))),
            'runs' => PracticeWorkService::runs($student, [], 40),
            'sent' => PracticeWorkService::sent($student),
        ]);
    }
}
