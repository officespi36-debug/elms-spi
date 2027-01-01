<?php

namespace App\Support;

use App\Models\User;
use Inertia\Inertia;
use Inertia\Response;

/** What the browser gets right after signing in: the person's own picture and name while the dashboard loads. */
class SignedIn
{
    public static function page(User $user, bool $new = false): Response
    {
        return Inertia::render('Auth/SignedIn', ['person' => self::person($user), 'to' => self::home($user), 'isNew' => $new]);
    }

    /** @return array{name: string, name_kh: string, photo: string|null} */
    public static function person(User $user): array
    {
        return ['name' => (string) ($user->name ?: $user->name_kh), 'name_kh' => (string) ($user->name_kh ?: $user->name), 'photo' => $user->avatar_url];
    }

    public static function home(User $user): string
    {
        return match ($user->role) {
            'admin' => '/admin/dashboard',
            'teacher' => '/teacher/dashboard',
            default => '/student/dashboard',
        };
    }
}
