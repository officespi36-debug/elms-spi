<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A program, diagram or worksheet a student saved in the practice labs. */
class LabProject extends Model
{
    public const LANGUAGES = ['python', 'c', 'php', 'javascript', 'sql', 'mermaid', self::WORKSHEET];

    /** Work of a practice hub tool (App\Support\LabTools): JSON with the state of the tool and a readable report. */
    public const WORKSHEET = 'worksheet';

    protected $fillable = ['title', 'language', 'tool', 'exercise', 'content', 'in_portfolio'];

    protected $casts = ['in_portfolio' => 'boolean'];
}
