<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\SkillExercise;
use App\Services\SkillPracticeService;
use App\Services\StartPlanService;
use App\Services\TerminalLabService;
use App\Support\FeatureAccess;
use App\Support\Programs;
use Illuminate\Http\Request;
use Inertia\Inertia;

class SkillPracticeController extends Controller
{
    public function __construct(private SkillPracticeService $practice)
    {
    }

    public function index(Request $request, TerminalLabService $terminal, StartPlanService $start)
    {
        return Inertia::render('Student/SkillPractice/Index', $this->practice->catalogue($request->user()) + [
            'planned' => (object) ($request->user()->role === 'student' ? $start->reasons($request->user(), 'skill') : []),
            // The terminal belongs to the IT labs, like in the practice hub.
            'terminal' => in_array(Programs::of($request->user()), [null, 'IT'], true) && FeatureAccess::grants('student', ['Use Practice Lab']) ? $terminal->card($request->user()) : null,
        ]);
    }

    public function show(Request $request, string $slug)
    {
        return Inertia::render('Student/SkillPractice/Player', $this->practice->exercise($request->user(), $this->find($slug), $request->integer('try') ?: null));
    }

    public function save(Request $request, string $slug)
    {
        $data = $this->work($request);
        $attempt = $this->practice->save($request->user(), $this->find($slug), $data['answers'], $data['seconds']);

        return response()->json(['attempt' => $attempt->id]);
    }

    public function hint(Request $request, string $slug)
    {
        $data = $request->validate(['no' => ['required', 'integer'], 'seconds' => ['required', 'integer', 'min:0']]);

        return response()->json($this->practice->hint($request->user(), $this->find($slug), $data['no'], $data['seconds']));
    }

    public function check(Request $request, string $slug)
    {
        $data = $request->validate(['no' => ['required', 'integer'], 'answer' => ['present']]);

        return response()->json($this->practice->check($this->find($slug), $data['no'], $data['answer']));
    }

    public function steps(Request $request, string $slug)
    {
        $data = $request->validate(['no' => ['required', 'integer'], 'answer' => ['required', 'string']]);

        return response()->json($this->practice->steps($this->find($slug), $data['no'], $data['answer']));
    }

    public function submit(Request $request, string $slug)
    {
        $data = $this->work($request) + $request->validate(['attempt' => ['nullable', 'integer']]);

        return response()->json($this->practice->submit($request->user(), $this->find($slug), $data['attempt'] ?? null, $data['answers'], $data['seconds']));
    }

    private function work(Request $request): array
    {
        return $request->validate(['answers' => ['present', 'array', 'max:50'], 'seconds' => ['required', 'integer', 'min:0']]);
    }

    private function find(string $slug): SkillExercise
    {
        SkillPracticeService::ready();

        return SkillExercise::query()->with('items')->where('slug', $slug)->whereNotNull('program')->where('is_published', true)->firstOrFail();
    }
}
