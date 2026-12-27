<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** One time a student ran a lab: what went in and what came out. */
class LabRun extends Model
{
    /** Older runs of the same lab make room for new ones. */
    public const KEPT = 50;

    protected $fillable = ['user_id', 'tool', 'exercise', 'ok', 'summary', 'input', 'output', 'ms'];

    protected function casts(): array
    {
        return ['ok' => 'boolean', 'summary' => 'array'];
    }
}
