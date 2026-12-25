<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StudentGoal extends Model
{
    protected $fillable = [
        'user_id',
        'title',
        'title_km',
        'is_completed',
        'target_route',
        'goal_date',
    ];

    protected $casts = [
        'is_completed' => 'boolean',
        'goal_date'    => 'date',
    ];

    /** Goals to show for today: everything still open, plus what was finished today. */
    public function scopeForToday($query)
    {
        $todayStart = now(\App\Services\DashboardAnalyticsService::TIMEZONE)->startOfDay()->utc();

        return $query->where(fn ($q) => $q->where('is_completed', false)->orWhere('updated_at', '>=', $todayStart));
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
