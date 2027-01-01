<?php

namespace App\Support;

use App\Models\User;
use App\Services\OnboardingService;
use App\Services\TelegramProfile;
use Inertia\Inertia;
use Inertia\Response;

/** What the browser gets right after signing in: the person's own picture and name while the dashboard loads. */
class SignedIn
{
    public static function page(User $user, bool $new = false): Response
    {
        return Inertia::render('Auth/SignedIn', ['person' => self::person($user), 'to' => self::home($user), 'isNew' => $new]);
    }

    /** @return array{name: string, name_kh: string, photo: string|null, username: string|null} */
    public static function person(User $user): array
    {
        $name = fn (?string $first, ?string $second) => TelegramProfile::isPlaceholder($first ?: $second) ? '' : (string) ($first ?: $second);
        $username = ltrim((string) $user->telegram_username, '@');

        return [
            'name' => $name($user->name, $user->name_kh),
            'name_kh' => $name($user->name_kh, $user->name),
            'photo' => $user->avatar_url,
            // Shown only when the person has one in Telegram, and not twice when it is also the name.
            'username' => $username !== '' && $username !== $user->name ? $username : null,
        ];
    }

    /** Where this person goes on: straight to the first questions when they are due, without a detour over the dashboard. */
    public static function home(User $user): string
    {
        $request = request();
        if ($request->user()?->is($user) && $request->hasSession() && rescue(fn () => app(OnboardingService::class)->due($request, $user->role), false)) {
            return route('welcome', absolute: false);
        }

        return match ($user->role) {
            'admin' => '/admin/dashboard',
            'teacher' => '/teacher/dashboard',
            default => '/student/dashboard',
        };
    }
}
