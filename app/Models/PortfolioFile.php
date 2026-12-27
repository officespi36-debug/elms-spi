<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A file of a portfolio project. Its bytes are in stored_files. */
class PortfolioFile extends Model
{
    protected $fillable = ['project_id', 'name', 'size', 'mime'];

    public function project(): BelongsTo
    {
        return $this->belongsTo(PortfolioProject::class, 'project_id');
    }

    public function slot(): string
    {
        return "portfolio:{$this->id}";
    }

    public function isPicture(): bool
    {
        return str_starts_with((string) $this->mime, 'image/');
    }
}
