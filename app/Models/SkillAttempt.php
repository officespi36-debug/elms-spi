<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SkillAttempt extends Model
{
    protected $fillable = [
        'student_id', 'exercise_id', 'status', 'answers_json', 'score', 'max_score',
        'percent', 'xp_earned', 'hints_used', 'time_spent_seconds', 'started_at', 'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'answers_json' => 'array',
            'percent' => 'decimal:2',
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    public function exercise(): BelongsTo
    {
        return $this->belongsTo(SkillExercise::class, 'exercise_id');
    }
}
