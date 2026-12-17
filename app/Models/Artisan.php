<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Artisan extends Model
{
    use HasFactory;
    protected $guarded = [];
    protected $casts = [
        'pending_profile_data' => 'array',
    ];

    public function savoirFaires()
    {
        return $this->belongsToMany(SavoirFaire::class, 'artisan_savoir_faire');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function media()
    {
        return $this->hasMany(Media::class);
    }

    public function experiences()
    {
        return $this->hasMany(Experience::class);
    }

    public function products()
    {
        return $this->hasMany(Product::class);
    }

    public function reservations()
    {
        return $this->hasMany(ReservationRequest::class);
    }

    public function reviews()
    {
        return $this->hasMany(Review::class);
    }

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function getImageUrlAttribute(): string
    {
        if ($this->photo_path) {
            return media_url($this->photo_path);
        }
        $firstMedia = $this->media()->where('type', 'image')->first();
        if ($firstMedia) {
            return $firstMedia->url;
        }
        return asset('images/dokun_logo_final.jpeg');
    }
}
