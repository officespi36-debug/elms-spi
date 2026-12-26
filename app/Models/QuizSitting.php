<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * One student and one quiz: the try that is open now, if any, and the extra tries a teacher allowed.
 * A finished try is a QuizAttempt.
 *
 * @property int $id
 * @property int $quiz_id
 * @property int $user_id
 * @property int $extra_tries
 * @property string|null $client_uuid
 * @property array|null $answers
 * @property \Illuminate\Support\Carbon|null $started_at
 * @property \Illuminate\Support\Carbon|null $ends_at
 * @property-read Quiz|null $quiz
 * @property-read User|null $user
 */
class QuizSitting extends Model
{
    protected $fillable = ['quiz_id', 'user_id', 'extra_tries', 'client_uuid', 'answers', 'started_at', 'ends_at'];

    protected $casts = ['answers' => 'array', 'extra_tries' => 'integer', 'started_at' => 'datetime', 'ends_at' => 'datetime'];

    public function quiz()
    {
        return $this->belongsTo(Quiz::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
