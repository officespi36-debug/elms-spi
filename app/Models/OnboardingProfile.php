<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** What a person answered to the first questions. The major itself stays on the user's record. */
class OnboardingProfile extends Model
{
    protected $fillable = ['user_id', 'role', 'answers', 'completed_at', 'plan'];

    protected $casts = ['answers' => 'array', 'plan' => 'array', 'completed_at' => 'datetime'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
