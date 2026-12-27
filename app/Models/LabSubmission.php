<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Lab work handed in to the teacher of a course. It holds a copy, so later changes to the saved work do not touch it. */
class LabSubmission extends Model
{
    public const SUBMITTED = 'submitted';

    public const RETURNED = 'returned';

    public const GRADED = 'graded';

    protected $fillable = ['user_id', 'lab_project_id', 'course_id', 'tool', 'exercise', 'title', 'language', 'content', 'output', 'note', 'runs', 'status', 'score', 'feedback', 'graded_by', 'graded_at', 'submitted_at', 'sends'];

    protected function casts(): array
    {
        return ['score' => 'float', 'graded_at' => 'datetime', 'submitted_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }
}
