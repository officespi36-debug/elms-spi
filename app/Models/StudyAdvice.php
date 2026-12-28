<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A student's answer to one recommendation, and how it went. Unanswered ones are not stored. */
class StudyAdvice extends Model
{
    public const ACCEPTED = 'accepted';

    public const DISMISSED = 'dismissed';

    public const DONE = 'done';

    protected $table = 'study_advice';

    protected $fillable = ['user_id', 'key', 'status', 'plan_on', 'card', 'answered_at', 'done_at'];

    protected $casts = ['card' => 'array', 'plan_on' => 'date:Y-m-d', 'answered_at' => 'datetime', 'done_at' => 'datetime'];
}
