<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Cloudflare Turnstile check at login.
 *
 * A login is refused only when Cloudflare says the visitor's token is bad. When Cloudflare
 * cannot be reached or our secret key is wrong, students can still sign in and it is logged.
 */
class Turnstile implements ValidationRule
{
    /** true once Cloudflare has judged a token with our key, false when it refused the key. */
    public const WORKING_CACHE_KEY = 'turnstile_working';

    /** A token works once, so a passed check also covers retyping a wrong password. */
    private const REMEMBER_MINUTES = 15;

    private const BAD_TOKEN = ['missing-input-response', 'invalid-input-response', 'timeout-or-duplicate'];

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (app()->environment(['local', 'testing'])) {
            return;
        }

        $verifiedAt = session('turnstile_verified_at');
        if (is_int($verifiedAt) && $verifiedAt > now()->subMinutes(self::REMEMBER_MINUTES)->timestamp) {
            return;
        }

        if (!is_string($value) || $value === '') {
            $fail('សូមបំពេញការផ្ទៀងផ្ទាត់សុវត្ថិភាព Cloudflare (Turnstile) ជាមុនសិន។');
            return;
        }

        try {
            $result = Http::asForm()->timeout(4)->connectTimeout(2)
                ->post('https://challenges.cloudflare.com/turnstile/v0/siteverify', [
                    'secret' => (string) config('services.turnstile.secret'),
                    'response' => $value,
                ])->json();
        } catch (\Throwable $e) {
            Log::warning('Turnstile could not be reached: ' . $e->getMessage());
            return;
        }

        if (($result['success'] ?? false) === true) {
            session(['turnstile_verified_at' => now()->timestamp]);
            Cache::forever(self::WORKING_CACHE_KEY, true);
            return;
        }

        $codes = (array) ($result['error-codes'] ?? []);
        if (array_intersect(['invalid-input-secret', 'missing-input-secret'], $codes)) {
            Cache::forever(self::WORKING_CACHE_KEY, false);
            Log::error('Turnstile secret key is not valid, logins are not checked. Set TURNSTILE_SECRET_KEY.');
            return;
        }

        if (array_intersect(self::BAD_TOKEN, $codes)) {
            Cache::forever(self::WORKING_CACHE_KEY, true);
            $fail('ការផ្ទៀងផ្ទាត់សុវត្ថិភាពបានផុតកំណត់។ សូមផ្ទៀងផ្ទាត់ម្តងទៀត។');
            return;
        }

        Log::warning('Turnstile gave no clear answer', ['codes' => $codes]);
    }
}
