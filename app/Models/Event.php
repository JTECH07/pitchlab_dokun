<?php

namespace App\Models;

use App\Support\MediaStorage;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Event extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id', 'title', 'slug', 'description', 'category', 'location_name',
        'city', 'address', 'start_at', 'end_at', 'price', 'currency', 'capacity',
        'image_path', 'status', 'is_featured',
    ];

    protected $casts = [
        'start_at' => 'datetime',
        'end_at' => 'datetime',
        'price' => 'decimal:2',
        'capacity' => 'integer',
        'is_featured' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::creating(function (Event $event) {
            if (empty($event->slug)) {
                $event->slug = Str::slug($event->title) . '-' . Str::lower(Str::random(6));
            }
        });
    }

    public function organizer()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function registrations()
    {
        return $this->hasMany(EventRegistration::class);
    }

    public function getImageUrlAttribute(): string
    {
        return MediaStorage::url($this->image_path, 'images/cabane_des_arts.png');
    }

    public function getStatusLabelAttribute(): string
    {
        return [
            'pending' => 'En attente de validation',
            'published' => 'Publié',
            'rejected' => 'Rejeté',
        ][$this->status] ?? $this->status;
    }

    public function getIsUpcomingAttribute(): bool
    {
        return $this->start_at && $this->start_at->isFuture();
    }

    public function getRegisteredCountAttribute(): int
    {
        return $this->registrations_sum_quantity
            ?? (int) $this->registrations()->where('status', 'confirmed')->sum('quantity');
    }

    public function getRemainingSeatsAttribute(): ?int
    {
        if ($this->capacity === null) {
            return null;
        }

        return max(0, $this->capacity - $this->registered_count);
    }
}
