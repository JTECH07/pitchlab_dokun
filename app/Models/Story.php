<?php

namespace App\Models;

use App\Support\MediaStorage;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Story extends Model
{
    use HasFactory;

    protected $fillable = [
        'title', 'slug', 'summary', 'cover_image_path', 'artisan_id',
        'savoir_faire_id', 'language', 'is_published', 'is_featured', 'published_at',
    ];

    protected $casts = [
        'is_published' => 'boolean',
        'is_featured' => 'boolean',
        'published_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (Story $story) {
            if (empty($story->slug)) {
                $story->slug = Str::slug($story->title) . '-' . Str::lower(Str::random(6));
            }
        });
    }

    public function scenes()
    {
        return $this->hasMany(StoryScene::class)->orderBy('position')->orderBy('id');
    }

    public function artisan()
    {
        return $this->belongsTo(Artisan::class);
    }

    public function savoirFaire()
    {
        return $this->belongsTo(SavoirFaire::class);
    }

    public function progress()
    {
        return $this->hasMany(StoryProgress::class);
    }

    public function getCoverUrlAttribute(): string
    {
        return MediaStorage::url($this->cover_image_path, $this->artisan?->image_url ?? 'images/poterie_en_action.png');
    }

    public function getScenesCountAttribute(): int
    {
        return $this->scenes_count ?? $this->scenes()->count();
    }
}
