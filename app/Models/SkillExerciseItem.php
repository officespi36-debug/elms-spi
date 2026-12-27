<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SkillExerciseItem extends Model
{
    protected $fillable = [
        'exercise_id', 'item_order', 'prompt', 'media_url', 'payload_json',
        'answer_json', 'hint_text', 'explanation_text', 'points',
        'prompt_en', 'hints_json', 'explanation_en',
    ];

    protected function casts(): array
    {
        return ['payload_json' => 'array', 'answer_json' => 'array', 'hints_json' => 'array'];
    }

    public function exercise(): BelongsTo
    {
        return $this->belongsTo(SkillExercise::class, 'exercise_id');
    }
}
