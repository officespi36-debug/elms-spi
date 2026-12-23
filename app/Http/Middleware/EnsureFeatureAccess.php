<?php

namespace App\Http\Middleware;

use App\Support\AccessDenied;
use App\Support\FeatureAccess;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Stops students and teachers at features the Admin has closed on Roles & Permissions.
 * EnsureRole runs it for every role:student and role:teacher route; admins are not affected.
 */
class EnsureFeatureAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        return FeatureAccess::allows($request) ? $next($request) : AccessDenied::respond($request, AccessDenied::FEATURE);
    }
}
