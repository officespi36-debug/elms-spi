<?php

namespace App\Http\Middleware;

use Illuminate\Routing\Middleware\ThrottleRequests;

/**
 * "throttle:5,1" counts each route on its own for a signed-in user. Laravel keeps one count per user for
 * all such routes, so searching or reading a few topics used up the five support requests a minute.
 * Guests keep Laravel's shared count per address, which protects the sign-in pages.
 */
class ThrottleEachRoute extends ThrottleRequests
{
    protected function resolveRequestSignature($request)
    {
        $signature = parent::resolveRequestSignature($request);
        $route = $request->route();

        return $request->user() && $route
            ? $signature.':'.sha1(implode('|', $route->methods()).' '.$route->uri())
            : $signature;
    }
}
