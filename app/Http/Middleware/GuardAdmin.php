<?php

namespace App\Http\Middleware;

use App\Models\AuthLog;
use App\Models\User;
use App\Services\AdminInboxService;
use App\Support\AccessDenied;
use App\Support\AdminAccess;
use App\Support\AdminScope;
use App\Support\FeatureAccess;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * On every admin address, after EnsureRole: keeps a faculty administrator inside the faculty, stops an
 * administrator with a role from raising their own access, and records each change that went through.
 */
class GuardAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        $admin = $request->user();
        $access = AdminAccess::of($admin);

        if (! $access['full']) {
            if ($this->touchesAdministrators($request)) {
                return AccessDenied::respond($request, AccessDenied::FULL_ADMIN);
            }
            if ($this->publishesCourse($request) && ! AdminAccess::can($admin, 'Approve Courses')) {
                return AccessDenied::respond($request, AccessDenied::FEATURE);
            }
            if ($access['faculty_id'] !== null) {
                if (! FeatureAccess::facultyMay((string) $request->route()?->uri(), $request->isMethodSafe())) {
                    return AccessDenied::respond($request, AccessDenied::FACULTY_WIDE);
                }
                AdminScope::start($access['faculty_id'], $admin->id, $request->isMethodSafe());
                if (! AdminScope::covers($request)) {
                    return AccessDenied::respond($request, AccessDenied::FACULTY);
                }
            }
        }

        if ($request->isMethodSafe()) {
            return $next($request);
        }

        $logged = false;
        AuthLog::created(function () use (&$logged) { $logged = true; });
        $response = $next($request);
        if ($response->getStatusCode() < 400 && ! $this->failed($request)) {
            rescue(fn () => AdminInboxService::forget());
            if (! $logged) {
                self::log($request, $admin, 'Admin Change');
            }
        }

        return $response;
    }

    /** Who did what and to which record; never the values that were sent. */
    public static function log(Request $request, User $admin, string $kind): void
    {
        rescue(fn () => AuthLog::create([
            'user_id' => $admin->id,
            'email' => $admin->email ?? 'admin',
            'ip_address' => $request->ip(),
            'user_agent' => Str::limit((string) $request->userAgent(), 500, ''),
            'status' => 'audit',
            'device' => $kind,
            'browser' => Str::limit($request->method().' /'.$request->path(), 250, ''),
        ]));
    }

    /** Creating an administrator, or changing the account of one. */
    private function touchesAdministrators(Request $request): bool
    {
        if ($request->isMethodSafe()) {
            return false;
        }
        $user = $request->route('user');
        if ($user !== null && ! $user instanceof User) {
            $user = User::find($user);
        }

        return $user?->role === 'admin'
            || ($request->is('admin/users', 'admin/users/*') && strtolower(trim((string) $request->input('role'))) === 'admin');
    }

    private function publishesCourse(Request $request): bool
    {
        return ! $request->isMethodSafe()
            && $request->is('admin/course-module/store', 'admin/course-module/update/*')
            && $request->input('status') === 'published';
    }

    private function failed(Request $request): bool
    {
        $flash = $request->hasSession() ? (array) $request->session()->get('_flash.new', []) : [];

        return in_array('errors', $flash, true) || in_array('error', $flash, true);
    }
}
