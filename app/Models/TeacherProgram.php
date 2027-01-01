<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A program the office gave a teacher. */
class TeacherProgram extends Model
{
    protected $fillable = ['user_id', 'program', 'assigned_by'];
}
