<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SkillExercise extends Model
{
    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    protected $fillable = [
        'major_id', 'created_by', 'title', 'slug', 'description', 'exercise_type',
        'difficulty', 'estimated_minutes', 'xp_reward', 'passing_percent', 'is_published',
        'program', 'title_en', 'description_en', 'content_hash',
    ];

    protected function casts(): array
    {
        return ['is_published' => 'boolean'];
    }

    public function major(): BelongsTo
    {
        return $this->belongsTo(Major::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(SkillExerciseItem::class, 'exercise_id')->orderBy('item_order');
    }

    public function attempts(): HasMany
    {
        return $this->hasMany(SkillAttempt::class, 'exercise_id');
    }
}
