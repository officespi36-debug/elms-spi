<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\LabProject;
use App\Support\LabTools;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Inertia\Inertia;

class PracticeLabController extends Controller
{
    public function index(Request $request)
    {
        $tab = $request->query('tab', 'it');
        return Inertia::render('Student/PracticeLab/Index', [
            'activeTab' => $tab,
            'tools' => LabTools::open(),
        ]);
    }

    public function it(Request $request)
    {
        // Parts of this page an administrator has not closed.
        $open = array_column(LabTools::open(), 'code');
        $has = fn (string ...$codes) => (bool) array_intersect($codes, $open);
        $languages = [
            ...($has('LAB-01', 'LAB-04') ? ['python', 'c', 'php', 'javascript'] : []),
            ...($has('LAB-05') ? ['sql'] : []),
            ...($has('LAB-06', 'LAB-07') ? ['mermaid'] : []),
        ];
        abort_if($languages === [], 404);

        return Inertia::render('Student/PracticeLab/ItLab', [
            'languages' => $languages,
            'projects' => Schema::hasTable('lab_projects')
                ? LabProject::where('user_id', $request->user()->id)
                    ->whereIn('language', $languages)
                    ->orderByDesc('updated_at')
                    ->get(['id', 'title', 'language', 'in_portfolio'])
                : [],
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
            'projects' => Schema::hasColumn('lab_projects', 'tool')
                ? LabProject::where('user_id', $request->user()->id)->where('tool', $tool)
                    ->orderByDesc('updated_at')->get(['id', 'title', 'in_portfolio'])
                : [],
        ]);
    }

    public function tourism(Request $request)
    {
        return Inertia::render('Student/PracticeLab/TourismLab');
    }

    public function english(Request $request)
    {
        return Inertia::render('Student/PracticeLab/EnglishLab');
    }

    public function agronomy(Request $request)
    {
        return Inertia::render('Student/PracticeLab/AgronomyLab');
    }

    public function socialWork(Request $request)
    {
        return Inertia::render('Student/PracticeLab/SocialWorkLab');
    }
}
