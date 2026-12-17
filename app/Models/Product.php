<?php

namespace App\Models;

use App\Support\MediaStorage;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Product extends Model
{
    use HasFactory;

    protected $fillable = [
        'artisan_id', 'name', 'slug', 'description', 'category', 'price',
        'stock', 'image_path', 'is_available', 'is_featured',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'stock' => 'integer',
        'is_available' => 'boolean',
        'is_featured' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::creating(function (Product $product) {
            if (empty($product->slug)) {
                $product->slug = Str::slug($product->name) . '-' . Str::lower(Str::random(6));
            }
        });
    }

    public function artisan()
    {
        return $this->belongsTo(Artisan::class);
    }

    public function orderItems()
    {
        return $this->hasMany(OrderItem::class);
    }

    public function getImageUrlAttribute(): string
    {
        return MediaStorage::url($this->image_path, 'images/poterie_en_action.png');
    }

    public function getIsInStockAttribute(): bool
    {
        return $this->is_available && ($this->stock === null || $this->stock > 0);
    }
}
