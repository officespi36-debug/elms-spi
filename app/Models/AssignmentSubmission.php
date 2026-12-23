<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AssignmentSubmission extends Model
{
    protected $fillable = [
        'user_id',
        'quiz_id',
        'course_id',
        'title',
        'notes',
        'link_url',
        'teacher_message',
        'file_path',
        'file_name',
        'file_size',
        'score',
        'feedback',
        'status',
        'submitted_at',
        'graded_at',
    ];

    protected $casts = [
        'score'        => 'decimal:2',
        'submitted_at' => 'datetime',
        'graded_at'    => 'datetime',
    ];

    /** Handed in and not graded yet. Drafts and work without an assignment are left out. */
    public function scopeWaiting(Builder $query): Builder
    {
        return $query->where('status', 'submitted')->whereNull('score')->whereNull('graded_at');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function quiz(): BelongsTo
    {
        return $this->belongsTo(Quiz::class);
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }
}
