<?php

namespace App\Support;

use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

/** One answer for every refused page: JSON for scripts, back to the page for forms, a page otherwise. */
class AccessDenied
{
    public const FEATURE = 'feature';
    public const COURSE = 'course';

    public static function respond(Request $request, string $reason): Response
    {
        $en = app()->getLocale() === 'en';
        $message = $reason === self::COURSE
            ? ($en ? 'This course is not assigned to you.' : 'វគ្គសិក្សានេះមិនមែនជារបស់អ្នកទេ។')
            : ($en ? 'The administrator has turned this feature off for your role.' : 'អ្នកគ្រប់គ្រងប្រព័ន្ធបានបិទមុខងារនេះសម្រាប់តួនាទីរបស់អ្នក។');

        if (!$request->header('X-Inertia') && ($request->expectsJson() || $request->is('api/*'))) {
            return response()->json(['success' => false, 'message' => $message], 403);
        }

        // A form sent from an open page returns to that page; it has no page of its own to show.
        if (!$request->isMethod('GET')) {
            return back(303)->with('error', $message);
        }

        $page = $request->user()?->role === 'teacher' ? 'Teacher/AccessDenied' : 'Student/AccessDenied';

        return Inertia::render($page, ['reason' => $reason])->toResponse($request)->setStatusCode(403);
    }
}
