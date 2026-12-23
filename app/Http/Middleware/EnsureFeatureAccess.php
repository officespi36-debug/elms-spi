<?php

namespace App\Http\Middleware;

use App\Support\AccessDenied;
use App\Support\FeatureAccess;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Stops anyone at features closed to them on Roles & Permissions. EnsureRole runs it for every
 * role route; an administrator with full access always passes.
 */
class EnsureFeatureAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        return FeatureAccess::allows($request) ? $next($request) : AccessDenied::respond($request, AccessDenied::FEATURE);
    }
}
