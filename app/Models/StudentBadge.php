<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A badge the student has earned. What each one asks for is in BadgeService. */
class StudentBadge extends Model
{
    public $timestamps = false;

    protected $fillable = ['user_id', 'badge', 'earned_at'];

    protected $casts = ['earned_at' => 'datetime'];
}
