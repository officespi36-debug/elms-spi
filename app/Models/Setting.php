<?php

namespace App\Models;

use App\Support\AdminAccess;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

/**
 * @property int $id
 * @property string $key
 * @property string|null $value
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 */
class Setting extends Model
{
    protected $fillable = ['key', 'value'];

    protected static function booted(): void
    {
        static::saved(function (Setting $setting) {
            if (str_starts_with($setting->key, 'role_permissions_')) {
                Cache::forget('settings.'.strtolower($setting->key));
            }
            if (AdminAccess::guardsKey($setting->key)) {
                AdminAccess::forget();
            }
        });
    }

    /** What the Admin allows a role to do (Roles & Permissions page); null when never saved. */
    public static function rolePermissions(string $role): ?array
    {
        return Cache::remember('settings.role_permissions_'.strtolower($role), 600, function () use ($role) {
            $saved = static::get('role_permissions_'.ucfirst($role));

            return ['list' => is_array($saved) ? array_values($saved) : null];
        })['list'];
    }

    /** For what is asked on every page. A change through set() is seen at once. */
    public static function cached(string $key): mixed
    {
        return Cache::remember("settings.value.{$key}", 600, fn () => ['is' => static::get($key)])['is'];
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        $setting = static::where('key', $key)->first();
        if (!$setting || is_null($setting->value)) {
            return $default;
        }

        $value = $setting->value;
        if ($value === 'true' || $value === '1') return true;
        if ($value === 'false' || $value === '0') return false;

        $decoded = json_decode($value, true);
        return json_last_error() === JSON_ERROR_NONE ? $decoded : $value;
    }

    public static function set(string $key, mixed $value): void
    {
        $val = is_array($value) || is_object($value) 
            ? json_encode($value) 
            : (is_bool($value) ? ($value ? '1' : '0') : (string) $value);

        static::updateOrCreate(
            ['key' => $key],
            ['value' => $val]
        );
        Cache::forget("settings.value.{$key}");
    }
}
