<?php

namespace App\Support;

use App\Rules\Turnstile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

/** What the site really runs on, for the admin dashboard. */
class PlatformInfo
{
    public static function for(Request $request): array
    {
        $gtm = (bool) config('services.analytics.gtm');

        return [
            'database' => (string) config('database.default'),
            'cdn' => $request->headers->has('CF-Ray'),
            'ga4' => !$gtm && (bool) config('services.analytics.ga4'),
            'gtm' => $gtm,
            // true: Cloudflare judged a login with our key, false: it refused the key, null: no login checked yet.
            'turnstile' => Cache::get(Turnstile::WORKING_CACHE_KEY),
        ];
    }
}
