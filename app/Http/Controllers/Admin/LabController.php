<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuthLog;
use App\Models\LabProject;
use App\Models\Setting;
use App\Support\InstitutionSetup;
use App\Support\LabTools;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/** Which tools of the Virtual Practice Hub students can use. */
class LabController extends Controller
{
    public function index(): Response
    {
        $saved = Schema::hasColumn('lab_projects', 'tool')
            ? LabProject::whereNotNull('tool')->groupBy('tool')
                ->selectRaw('tool, COUNT(*) as works, COUNT(DISTINCT user_id) as students')->get()->keyBy('tool')
            : collect();

        return Inertia::render('Admin/Labs/Index', [
            'programs' => InstitutionSetup::has('labs') ? InstitutionSetup::get()['programs'] : [],
            'tools' => array_map(fn (array $tool) => $tool + [
                'works' => (int) ($saved[$tool['code']]->works ?? 0),
                'students' => (int) ($saved[$tool['code']]->students ?? 0),
            ], LabTools::all()),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'codes' => ['required', 'array'],
            'codes.*' => [Rule::in(LabTools::codes())],
            'open' => ['required', 'boolean'],
        ]);

        $closed = array_column(array_filter(LabTools::all(), fn (array $tool) => $tool['closed']), 'code');
        Setting::set(LabTools::CLOSED, array_values($data['open'] ? array_diff($closed, $data['codes']) : array_unique([...$closed, ...$data['codes']])));

        AuthLog::create([
            'user_id' => $request->user()->id,
            'email' => $request->user()->email,
            'ip_address' => $request->ip(),
            'status' => 'audit',
            'device' => 'Virtual Labs',
            'browser' => mb_substr(($data['open'] ? 'Opened: ' : 'Closed: ').implode(', ', $data['codes']), 0, 250),
        ]);

        return back();
    }
}
