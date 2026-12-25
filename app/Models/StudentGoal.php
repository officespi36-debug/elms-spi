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

    /** Titles the old seeders gave to accounts. No student wrote these, so no page shows them. */
    public const SEEDED_TITLES = [
        'Complete Chapter 1 on Web Development',
        'Review Unit 2: Core Methodologies in Web Dev',
        'Complete Quiz: Hotel & Hospitality Practice',
        'Submit Assignment: Tourism Marketing Plan',
    ];

    public function scopeOwn($query)
    {
        return $query->whereNotIn('title', self::SEEDED_TITLES);
    }

    /** Goals to show for today: everything still open, plus what was finished today. */
    public function scopeForToday($query)
    {
        $todayStart = now(\App\Services\DashboardAnalyticsService::TIMEZONE)->startOfDay()->utc();

        return $query->own()->where(fn ($q) => $q->where('is_completed', false)->orWhere('updated_at', '>=', $todayStart));
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
