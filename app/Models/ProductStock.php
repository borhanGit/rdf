<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

class ProductStock extends Model implements HasMedia
{
    use HasFactory, InteractsWithMedia;

    protected static function booted(): void
    {
        static::deleting(fn (self $stock) => $stock->clearMediaCollection('image'));
    }

    protected $fillable = [
        'product_id',
        'variant',
        'sku',
        'barcode',
        'price',
        'sale_price',
        'buying_price',
        'qty',
        'opening_stock_qty',
        'image',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'sale_price' => 'decimal:2',
        'buying_price' => 'decimal:2',
        'qty' => 'decimal:3',
        'opening_stock_qty' => 'decimal:3',
    ];

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('image')->singleFile();
    }

    /**
     * The variant image URL, stored on the `image` column via Media Library
     * (mirrors ProofSell's logo pattern: addMedia(...)->toMediaCollection()->getFullUrl()).
     */
    public function getImageAttribute(?string $value): ?string
    {
        return $value;
    }

    public function getEffectivePriceAttribute(): float
    {
        if ($this->sale_price && (float) $this->sale_price < (float) $this->price) {
            return round((float) $this->sale_price, 0);
        }

        return round((float) $this->price, 0);
    }

    public function getDiscountedPriceAttribute(): ?float
    {
        if ($this->sale_price && (float) $this->sale_price < (float) $this->price) {
            return (float) $this->sale_price;
        }

        return null;
    }

    public function getPriceAttribute($value): float
    {
        return (float) $value;
    }
}
