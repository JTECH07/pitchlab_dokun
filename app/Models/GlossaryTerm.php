<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Terme du glossaire culturel ƉƆKUN (cahier des charges §7.5) :
 * terme local → signification → prononciation → contexte → traduction.
 */
class GlossaryTerm extends Model
{
    protected $guarded = [];

    protected $casts = [
        'is_active' => 'boolean',
        'sort_order' => 'integer',
    ];

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function getDefinitionAttribute(): string
    {
        return (string) (app()->getLocale() === 'en'
            ? ($this->definition_en ?? $this->definition_fr)
            : $this->definition_fr);
    }

    public function getContextAttribute(): ?string
    {
        $value = app()->getLocale() === 'en'
            ? ($this->context_en ?? $this->context_fr)
            : $this->context_fr;

        return $value !== null ? (string) $value : null;
    }

    public function getExampleAttribute(): ?string
    {
        $value = app()->getLocale() === 'en'
            ? ($this->example_en ?? $this->example_fr)
            : $this->example_fr;

        return $value !== null ? (string) $value : null;
    }
}
