<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** A project of a student: a draft, waiting for the teacher, sent back for changes, or approved for the showcase. */
class PortfolioProject extends Model
{
    public const DRAFT = 'draft';

    public const SUBMITTED = 'submitted';

    public const CHANGES = 'changes';

    public const APPROVED = 'approved';

    public const MAX_FILES = 6;

    protected $fillable = ['user_id', 'course_id', 'title', 'summary', 'description', 'link_url', 'status', 'on_show', 'submitted_at', 'reviewed_at'];

    protected $attributes = ['status' => self::DRAFT, 'on_show' => true];

    protected function casts(): array
    {
        return ['on_show' => 'boolean', 'submitted_at' => 'datetime', 'reviewed_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function files(): HasMany
    {
        return $this->hasMany(PortfolioFile::class, 'project_id')->orderBy('id');
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(PortfolioReview::class, 'project_id')->orderByDesc('id');
    }

    /** Approved, and its owner lets others see it. */
    public function scopeShown(Builder $query): void
    {
        $query->where('status', self::APPROVED)->where('on_show', true);
    }

    public function editable(): bool
    {
        return in_array($this->status, [self::DRAFT, self::CHANGES], true);
    }
}
