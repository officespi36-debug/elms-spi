<?php

namespace App\Http\Middleware;

use App\Services\EnrollmentService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

/** The first student page a student opens takes them out of old, untouched courses of other programs. */
class KeepOwnProgram
{
    public function __construct(private EnrollmentService $enrollments) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if ($user?->role === 'student' && $user->major_id) {
            $key = "own_program_kept_{$user->id}_{$user->major_id}";
            try {
                if (! Cache::has($key)) {
                    $this->enrollments->leaveOtherPrograms($user->id, before: EnrollmentService::ASKED_SINCE);
                    Cache::put($key, true, now()->addDays(30));
                }
            } catch (\Throwable $e) {
                report($e); // the page still opens; the next one tries again
            }
        }

        return $next($request);
    }
}
