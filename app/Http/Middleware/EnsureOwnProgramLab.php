<?php

namespace App\Http\Middleware;

use App\Support\LabTools;
use App\Support\Programs;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Keeps a student to the labs of the program on their own record. The program is read from the database,
 * never from the browser. Labs of an earlier program stay open when they hold the student's work.
 */
class EnsureOwnProgramLab
{
    public function handle(Request $request, Closure $next): Response
    {
        $program = $this->programOf($request);
        if (! $program || Programs::mayPractise($request->user(), $program)) {
            return $next($request);
        }

        $message = 'បន្ទប់អនុវត្តនេះសម្រាប់ជំនាញផ្សេង។ (This lab belongs to another program.)';

        return $request->expectsJson() && ! $request->header('X-Inertia')
            ? response()->json(['message' => $message], 403)
            : redirect()->route('student.practice-lab')->with('info', $message);
    }

    private function programOf(Request $request): ?string
    {
        $area = explode('/', (string) $request->route()?->uri())[2] ?? '';
        $code = match ($area) {
            'tools' => $request->route('tool'),
            'runs', 'submissions', 'projects' => $request->isMethod('POST') ? $request->input('tool') : null,
            default => null,
        };
        if (is_string($code)) {
            return LabTools::find($code)['program'] ?? null;
        }

        return match (true) {
            $area === 'terminal' => 'IT',
            $area === 'sensors' => 'AG',
            // The shared page for code; without one of these it is the list of labs, which the hub answers.
            $area === 'it' && $request->hasAny(['tool', 'project', 'diagram']) => 'IT',
            $area === 'projects' && $request->isMethod('POST') => 'IT', // code without a lab of its own
            default => null,
        };
    }
}
