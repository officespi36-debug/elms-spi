<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StudentSkillStat extends Model
{
    protected $table = 'student_skill_stats';

    protected $fillable = [
        'student_id', 'major_id', 'completed_count', 'avg_percent', 'total_xp',
        'current_streak_days', 'last_practiced_at',
    ];

    protected function casts(): array
    {
        return ['avg_percent' => 'decimal:2', 'last_practiced_at' => 'datetime'];
    }
}
