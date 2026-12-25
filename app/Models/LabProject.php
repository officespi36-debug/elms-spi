<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A program or diagram a student saved in the IT practice lab. */
class LabProject extends Model
{
    public const LANGUAGES = ['python', 'c', 'php', 'javascript', 'sql', 'mermaid'];

    protected $fillable = ['title', 'language', 'content', 'in_portfolio'];

    protected $casts = ['in_portfolio' => 'boolean'];
}
