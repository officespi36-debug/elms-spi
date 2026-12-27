<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One student's work on one task of the terminal lab. */
class TerminalLabRun extends Model
{
    protected $fillable = ['user_id', 'task', 'world', 'answers', 'results', 'history', 'checks', 'hints', 'seconds', 'solution_seen', 'xp', 'passed_at'];

    protected function casts(): array
    {
        return ['answers' => 'array', 'results' => 'array', 'history' => 'array', 'solution_seen' => 'boolean', 'passed_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
