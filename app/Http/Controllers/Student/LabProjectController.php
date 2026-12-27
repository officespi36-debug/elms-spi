<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\LabProject;
use App\Services\PracticeWorkService;
use App\Support\LabExercises;
use App\Support\LabTools;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** The student's saved lab work. Every query starts from the student, so nobody reaches another's. */
class LabProjectController extends Controller
{
    private const MAX_PROJECTS = 100;

    public function show(Request $request, int $project): JsonResponse
    {
        return response()->json(['project' => $this->own($request)->findOrFail($project)]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $this->validated($request);
        if ($this->own($request)->count() >= self::MAX_PROJECTS) {
            return response()->json(['message' => 'អ្នកមានគម្រោងរក្សាទុក '.self::MAX_PROJECTS.' រួចហើយ សូមលុបខ្លះជាមុនសិន (You have reached the limit of saved projects).'], 422);
        }

        $project = new LabProject($data);
        $project->user_id = $request->user()->id;
        $project->save();

        return response()->json(['project' => $project], 201);
    }

    public function update(Request $request, int $project): JsonResponse
    {
        $saved = $this->own($request)->findOrFail($project);
        $saved->update($this->validated($request));

        return response()->json(['project' => $saved]);
    }

    public function destroy(Request $request, int $project): JsonResponse
    {
        $this->own($request)->findOrFail($project)->delete();

        return response()->json(['deleted' => true]);
    }

    private function own(Request $request)
    {
        return LabProject::where('user_id', $request->user()->id);
    }

    private function validated(Request $request): array
    {
        PracticeWorkService::ready();
        $data = $request->validate([
            'title' => ['required', 'string', 'max:120'],
            'language' => ['required', Rule::in(LabProject::LANGUAGES)],
            'tool' => ['nullable', 'required_if:language,'.LabProject::WORKSHEET, Rule::in(LabTools::codes())],
            'exercise' => ['nullable', 'string', 'max:40'],
            'content' => ['required', 'string', 'max:60000'],
            'in_portfolio' => ['boolean'],
        ]);
        $code = $data['tool'] ?? LabTools::ofLanguage($data['language']);
        $data['exercise'] = LabExercises::known($code, $data['exercise'] ?? null)
            ?? ($data['language'] === 'mermaid' ? LabExercises::known('LAB-07', $data['exercise'] ?? null) : null);

        return $data;
    }
}
