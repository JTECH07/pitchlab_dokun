<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class NewsPost extends Model
{
    protected $guarded = [];

    protected $casts = [
        'is_active' => 'boolean',
        'published_at' => 'datetime',
        'sort_order' => 'integer',
    ];

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true)
            ->where(fn (Builder $q) => $q->whereNull('published_at')->orWhere('published_at', '<=', now()));
    }

    public function getTitleAttribute(): string
    {
        return (string) (app()->getLocale() === 'en'
            ? ($this->title_en ?? $this->title_fr)
            : $this->title_fr);
    }

    public function getExcerptAttribute(): ?string
    {
        $value = app()->getLocale() === 'en'
            ? ($this->excerpt_en ?? $this->excerpt_fr)
            : $this->excerpt_fr;

        return $value !== null ? (string) $value : null;
    }

    public function getImageUrlAttribute(): string
    {
        return media_url($this->image_path);
    }

    public function getLinkAttribute(): string
    {
        if (!$this->url) {
            return route('home');
        }

        return str_starts_with($this->url, 'http') ? $this->url : url($this->url);
    }
}
