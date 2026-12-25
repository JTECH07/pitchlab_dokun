<?php

namespace App\Models;

use App\Support\MediaStorage;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class CulturalRoute extends Model
{
    use HasFactory;

    protected $fillable = [
        'title', 'slug', 'summary', 'description', 'cover_image_path',
        'duration_minutes', 'is_published', 'is_featured', 'published_at',
    ];

    protected $casts = [
        'is_published' => 'boolean',
        'is_featured' => 'boolean',
        'published_at' => 'datetime',
        'duration_minutes' => 'integer',
    ];

    protected static function booted(): void
    {
        static::creating(function (CulturalRoute $route) {
            if (empty($route->slug)) {
                $route->slug = Str::slug($route->title) . '-' . Str::lower(Str::random(6));
            }
        });
    }

    public function steps()
    {
        return $this->hasMany(CulturalRouteStep::class)->orderBy('position')->orderBy('id');
    }

    public function getCoverUrlAttribute(): string
    {
        return MediaStorage::url($this->cover_image_path, 'images/poterie_en_action.png');
    }

    public function getStepsCountAttribute(): int
    {
        return $this->steps_count ?? $this->steps()->count();
    }

    /** Durée totale : override explicite du parcours, sinon somme des étapes. */
    public function getTotalDurationMinutesAttribute(): int
    {
        if ($this->duration_minutes !== null) {
            return $this->duration_minutes;
        }

        return $this->steps->sum(
            fn (CulturalRouteStep $step) => $step->duration_minutes ?? $step->experience?->duration_minutes ?? 0
        );
    }

    /** Budget estimé : somme des prix des expériences liées aux étapes. */
    public function getEstimatedBudgetAttribute(): float
    {
        return (float) $this->steps->sum(fn (CulturalRouteStep $step) => (float) ($step->experience?->price ?? 0));
    }
}
