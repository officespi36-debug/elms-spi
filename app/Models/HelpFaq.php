<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HelpFaq extends Model
{
    protected $fillable = ['category', 'question_km', 'question_en', 'answer_km', 'answer_en', 'position', 'published'];

    protected $casts = ['published' => 'boolean'];
}
