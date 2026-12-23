<?php

namespace App\Support;

use App\Http\Middleware\GuardAdmin;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

/** One answer for every refused page: JSON for scripts, back to the page for forms, a page otherwise. */
class AccessDenied
{
    public const FEATURE = 'feature';
    public const COURSE = 'course';
    public const FULL_ADMIN = 'full_admin';
    public const FACULTY = 'faculty';
    public const FACULTY_WIDE = 'faculty_wide';

    private const MESSAGES = [
        self::FEATURE => ['The administrator has turned this feature off for your role.', 'អ្នកគ្រប់គ្រងប្រព័ន្ធបានបិទមុខងារនេះសម្រាប់តួនាទីរបស់អ្នក។'],
        self::COURSE => ['This course is not assigned to you.', 'វគ្គសិក្សានេះមិនមែនជារបស់អ្នកទេ។'],
        self::FULL_ADMIN => ['Only an administrator with full access can change administrator accounts.', 'មានតែអ្នកគ្រប់គ្រងដែលមានសិទ្ធិពេញលេញទេ ទើបអាចកែគណនីអ្នកគ្រប់គ្រងបាន។'],
        self::FACULTY => ['This record belongs to another faculty.', 'ទិន្នន័យនេះជារបស់មហាវិទ្យាល័យផ្សេង។'],
        self::FACULTY_WIDE => ['This affects the whole institution; your access covers one faculty.', 'មុខងារនេះប៉ះពាល់វិទ្យាស្ថានទាំងមូល ប៉ុន្តែសិទ្ធិរបស់អ្នកគ្របដណ្ដប់តែមហាវិទ្យាល័យមួយ។'],
    ];

    public static function respond(Request $request, string $reason): Response
    {
        $message = self::MESSAGES[$reason][app()->getLocale() === 'en' ? 0 : 1];
        $user = $request->user();
        if ($user?->role === 'admin') {
            GuardAdmin::log($request, $user, 'Access Denied');
        }

        if (!$request->header('X-Inertia') && ($request->expectsJson() || $request->is('api/*'))) {
            return response()->json(['success' => false, 'message' => $message], 403);
        }

        // A form sent from an open page returns to that page; it has no page of its own to show.
        if (!$request->isMethod('GET')) {
            return back(303)->with('error', $message);
        }

        $page = match ($user?->role) {
            'admin' => 'Admin/AccessDenied',
            'teacher' => 'Teacher/AccessDenied',
            default => 'Student/AccessDenied',
        };

        return Inertia::render($page, ['reason' => $reason])->toResponse($request)->setStatusCode(403);
    }
}
