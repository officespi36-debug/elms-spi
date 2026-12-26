<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Security headers for every page. X-Frame-Options and X-Content-Type-Options come from nginx.
 *
 * The content policy only covers framing and <base>. Limiting scripts and pictures as well needs a
 * complete list of the outside services in use (login providers, videos, analytics, storage).
 */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        $headers = $response->headers;

        foreach ([
            'Referrer-Policy' => 'strict-origin-when-cross-origin',
            'Permissions-Policy' => 'camera=(self), microphone=(self), geolocation=()',
            'Content-Security-Policy' => "frame-ancestors 'self'; base-uri 'self'",
        ] as $name => $value) {
            if (! $headers->has($name)) {
                $headers->set($name, $value);
            }
        }

        // Only over HTTPS: a local server on plain HTTP must stay reachable.
        if ($request->isSecure()) {
            $headers->set('Strict-Transport-Security', 'max-age=15552000');
        }

        return $response;
    }
}
