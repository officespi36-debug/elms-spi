<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A goal the student set; how far it is comes from the real records, never from here. */
class LearningGoal extends Model
{
    /** kind => [smallest, largest]. The first three count for one week, the score is the average. */
    public const KINDS = ['minutes' => [30, 3600], 'lessons' => [1, 50], 'tasks' => [1, 50], 'score' => [50, 100]];

    protected $fillable = ['user_id', 'kind', 'target'];

    protected $casts = ['target' => 'integer'];
}
