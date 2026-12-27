<?php

namespace App\Http\Controllers;

use App\Models\PortfolioFile;
use App\Models\PortfolioProject;
use App\Services\PracticeWorkService;
use App\Services\StoredFiles;
use Illuminate\Http\Request;

/** Files of a portfolio project: for its student, the teacher who reads it, and everyone once it is in the showcase. */
class PortfolioFileController extends Controller
{
    public function show(Request $request, int $file)
    {
        PracticeWorkService::ready();
        $found = PortfolioFile::with('project.course:id,teacher_id')->findOrFail($file);
        $project = $found->project;
        $user = $request->user();
        $staff = $user->role === 'admin' || ($user->role === 'teacher' && (int) $project->course?->teacher_id === (int) $user->id);
        $shown = $project->status === PortfolioProject::APPROVED && $project->on_show;
        abort_unless((int) $project->user_id === (int) $user->id || $shown || ($staff && $project->status !== PortfolioProject::DRAFT), 404);

        return StoredFiles::stream($found->slot(), $found->name, ! $request->boolean('download'));
    }
}
