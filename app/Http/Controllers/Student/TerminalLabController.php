<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Services\TerminalLabService;
use App\Support\TerminalCatalogue;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpKernel\Exception\HttpException;

class TerminalLabController extends Controller
{
    public function __construct(private TerminalLabService $lab)
    {
    }

    public function index(Request $request)
    {
        return Inertia::render('Student/TerminalLab/Index', $this->lab->index($request->user()));
    }

    public function show(Request $request, string $slug)
    {
        try {
            return Inertia::render('Student/TerminalLab/Task', $this->lab->show($request->user(), $this->find($slug)));
        } catch (HttpException $error) {
            // A task that is still locked: back to the list, where the student sees which one comes first.
            throw_unless($error->getStatusCode() === 403, $error);

            return redirect()->route('student.practice-lab.terminal');
        }
    }

    public function save(Request $request, string $slug)
    {
        $this->lab->save($request->user(), $this->find($slug), ...$this->work($request));

        return response()->json(['saved' => true]);
    }

    public function check(Request $request, string $slug)
    {
        return response()->json($this->lab->check($request->user(), $this->find($slug), ...$this->work($request)));
    }

    public function hint(Request $request, string $slug)
    {
        return response()->json($this->lab->hint($request->user(), $this->find($slug)));
    }

    public function solution(Request $request, string $slug)
    {
        return response()->json($this->lab->solution($request->user(), $this->find($slug)));
    }

    public function done(Request $request, string $slug)
    {
        return response()->json($this->lab->finish($request->user(), $this->find($slug)));
    }

    public function restart(Request $request, string $slug)
    {
        return response()->json($this->lab->restart($request->user(), $this->find($slug)));
    }

    /** @return array{world: string, answers: array, seconds: int} */
    private function work(Request $request): array
    {
        $data = $request->validate([
            'world' => ['required', 'string', 'max:400000'],
            'answers' => ['present', 'array', 'max:10'],
            'answers.*' => ['nullable', 'string', 'max:200'],
            'seconds' => ['required', 'integer', 'min:0'],
        ]);

        return ['world' => $data['world'], 'answers' => $data['answers'], 'seconds' => $data['seconds']];
    }

    private function find(string $slug): array
    {
        return TerminalCatalogue::find($slug) ?? abort(404);
    }
}
