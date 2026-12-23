<?php

namespace App\Support;

use App\Models\Faculty;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Facades\Cache;

/**
 * What each administrator may do. An administrator has full access until a full administrator gives
 * them a role (a custom role from Roles & Permissions), a faculty, or both.
 *
 * Kept in the "admin_access" setting: user id => ['role' => name or null, 'faculty_id' => id or null].
 */
class AdminAccess
{
    public const KEY = 'admin_access';
    private const CACHE = 'settings.admin_access_map';

    /** Setting keys that decide who may do what; only the Roles & Permissions page writes them. */
    public static function guardsKey(string $key): bool
    {
        $key = strtolower(trim($key));

        // The database may treat an odd spelling as the same key, so only plain names pass.
        return ! preg_match('/^[a-z0-9_.\-]+$/', $key) || $key === self::KEY || $key === 'custom_roles' || str_starts_with($key, 'role_permissions_');
    }

    public static function forget(): void
    {
        Cache::store(config('cache.default'))->forget(self::CACHE);
    }

    /** @return array{full: bool, role: ?string, permissions: ?list<string>, faculty_id: ?int} */
    public static function of(?User $user): array
    {
        $none = ['full' => false, 'role' => null, 'permissions' => [], 'faculty_id' => null];
        if ($user?->role !== 'admin') {
            return $none;
        }

        // The configured store by name: a faculty administrator's pages run on a private one.
        $saved = Cache::store(config('cache.default'))->remember(self::CACHE, 600, fn () => [
            'admins' => (array) Setting::get(self::KEY, []),
            'roles' => self::roles(),
        ]);

        $entry = $saved['admins'][$user->id] ?? null;
        $role = $entry['role'] ?? null;
        $faculty = isset($entry['faculty_id']) ? (int) $entry['faculty_id'] : null;
        if ($role === null && $faculty === null) {
            return ['full' => true, 'permissions' => null] + $none;
        }

        return [
            'full' => false,
            'role' => $role,
            // null: every permission. A role that was removed or disabled allows nothing.
            'permissions' => $role === null ? null : ($saved['roles'][$role] ?? []),
            'faculty_id' => $faculty,
        ];
    }

    public static function facultyName(User $user): ?string
    {
        $id = self::of($user)['faculty_id'];

        return $id === null ? null : Cache::store(config('cache.default'))
            ->remember("admin.faculty.{$id}.name", 600, fn () => Faculty::whereKey($id)->value('name') ?? '—');
    }

    public static function isFull(?User $user): bool
    {
        return self::of($user)['full'];
    }

    public static function can(?User $user, string $permission): bool
    {
        if ($user?->role !== 'admin') {
            return false;
        }
        $granted = self::of($user)['permissions'];

        return $granted === null || in_array($permission, $granted, true);
    }

    /** Active custom roles => the permissions they give. */
    private static function roles(): array
    {
        $roles = [];
        foreach ((array) Setting::get('custom_roles', []) as $role) {
            if (empty($role['name']) || ($role['status'] ?? 'Active') !== 'Active') {
                continue;
            }
            $granted = Setting::get('role_permissions_'.$role['name'], $role['permissions'] ?? []);
            $roles[$role['name']] = is_array($granted) ? array_values($granted) : [];
        }

        return $roles;
    }
}
