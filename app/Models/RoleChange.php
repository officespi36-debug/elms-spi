<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

/** One line in the history on Admin > Roles & Permissions. */
class RoleChange extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['user_id', 'actor', 'role', 'action', 'added', 'removed', 'detail', 'reason'];

    protected $casts = ['added' => 'array', 'removed' => 'array'];

    /**
     * @param list<string> $before permissions before the change
     * @param list<string> $after permissions after it
     */
    public static function record(string $role, string $action, array $before = [], array $after = [], ?string $detail = null, ?string $reason = null): void
    {
        if (! Schema::hasTable('role_changes')) {
            return;
        }

        self::create([
            'user_id' => auth()->id(),
            'actor' => mb_substr((string) (auth()->user()?->name ?? '—'), 0, 255),
            'role' => mb_substr($role, 0, 255),
            'action' => $action,
            'added' => array_values(array_diff($after, $before)),
            'removed' => array_values(array_diff($before, $after)),
            'detail' => $detail,
            'reason' => $reason,
        ]);
    }

    /** @return list<array<string, mixed>> */
    public static function recent(int $limit = 100): array
    {
        if (! Schema::hasTable('role_changes')) {
            return [];
        }

        return self::latest('id')->limit($limit)->get()->map(fn (self $change) => [
            'id' => $change->id,
            'actor' => $change->actor,
            'role' => $change->role,
            'action' => $change->action,
            'added' => $change->added ?? [],
            'removed' => $change->removed ?? [],
            'detail' => $change->detail,
            'reason' => $change->reason,
            'at' => $change->created_at?->toIso8601String(),
        ])->all();
    }
}
