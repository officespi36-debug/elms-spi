<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LearningActivity extends Model
{
    protected $fillable = [
        'session_id', 'user_id', 'course_id', 'lesson_id', 'activity_type',
        'activity_date', 'duration_seconds', 'last_recorded_at',
    ];

    protected $casts = [
        'activity_date' => 'date:Y-m-d',
        'duration_seconds' => 'integer',
        'last_recorded_at' => 'datetime',
    ];

    public function session(): BelongsTo
    {
        return $this->belongsTo(LearningSession::class, 'session_id');
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function lesson(): BelongsTo
    {
        return $this->belongsTo(Lesson::class);
    }
}
