<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CulturalRouteStep extends Model
{
    use HasFactory;

    protected $fillable = [
        'cultural_route_id', 'position', 'title', 'description', 'duration_minutes',
        'experience_id', 'artisan_id', 'address', 'latitude', 'longitude',
    ];

    protected $casts = [
        'position' => 'integer',
        'duration_minutes' => 'integer',
        'latitude' => 'float',
        'longitude' => 'float',
    ];

    public function route()
    {
        return $this->belongsTo(CulturalRoute::class, 'cultural_route_id');
    }

    public function experience()
    {
        return $this->belongsTo(Experience::class);
    }

    public function artisan()
    {
        return $this->belongsTo(Artisan::class);
    }

    /** Titre affichable : titre libre, sinon expérience liée, sinon artisan lié. */
    public function getDisplayTitleAttribute(): string
    {
        if ($this->title) {
            return $this->title;
        }

        if ($this->experience) {
            return $this->experience->title;
        }

        if ($this->artisan) {
            return trim($this->artisan->first_name . ' ' . $this->artisan->last_name);
        }

        return '';
    }

    /**
     * Coordonnées [lat, lng] pour la carte : celles de l'étape, sinon celles
     * de l'artisan lié (ou de l'artisan de l'expérience liée).
     */
    public function getCoordinatesAttribute(): ?array
    {
        if ($this->latitude !== null && $this->longitude !== null) {
            return [(float) $this->latitude, (float) $this->longitude];
        }

        $artisan = $this->artisan ?? $this->experience?->artisan;

        if ($artisan && $artisan->latitude !== null && $artisan->longitude !== null) {
            return [(float) $artisan->latitude, (float) $artisan->longitude];
        }

        return null;
    }
}
