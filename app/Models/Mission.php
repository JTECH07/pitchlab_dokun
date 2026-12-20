<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Mission extends Model
{
    protected $guarded = [];

    protected $casts = [
        'is_active' => 'boolean',
        'target' => 'integer',
        'xp_reward' => 'integer',
        'sort_order' => 'integer',
    ];

    public function getTitleAttribute(): string
    {
        return (string) (app()->getLocale() === 'en'
            ? ($this->title_en ?? $this->title_fr)
            : $this->title_fr);
    }

    public function getDescriptionAttribute(): ?string
    {
        return app()->getLocale() === 'en'
            ? ($this->desc_en ?? $this->desc_fr)
            : $this->desc_fr;
    }
}
