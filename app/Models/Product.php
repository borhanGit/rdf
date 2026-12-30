<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class Product extends Model implements HasMedia
{
    use HasFactory, InteractsWithMedia;

    protected $fillable = [
        'category_id',
        'name',
        'slug',
        'reused_media_ids',
        'sku',
        'barcode',
        'short_description',
        'description',
        'price',
        'sale_price',
        'buying_price',
        'unit_type',
        'unit',
        'stock_qty',
        'opening_stock_qty',
        'low_stock_threshold',
        'track_stock',
        'needs_restock',
        'variant_product',
        'attributes',
        'choice_options',
        'colors',
        'is_active',
        'online',
        'todays_deal',
        'num_of_sale',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'sale_price' => 'decimal:2',
        'buying_price' => 'decimal:2',
        'stock_qty' => 'decimal:3',
        'opening_stock_qty' => 'decimal:3',
        'low_stock_threshold' => 'decimal:3',
        'track_stock' => 'boolean',
        'needs_restock' => 'boolean',
        'variant_product' => 'boolean',
        'attributes' => 'array',
        'choice_options' => 'array',
        'reused_media_ids' => 'array',
        'colors' => 'array',
        'is_active' => 'boolean',
        'online' => 'boolean',
        'todays_deal' => 'boolean',
    ];

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function wishlistedBy()
    {
        return $this->belongsToMany(User::class, 'wishlists')->withTimestamps();
    }

    public function variations(): HasMany
    {
        return $this->hasMany(ProductStock::class);
    }

    public function stocks(): HasMany
    {
        return $this->hasMany(ProductStock::class);
    }

    public function galleryMedia()
    {
        $owned = $this->getMedia('gallery');
        $reusedIds = array_values(array_filter(array_map('intval', $this->reused_media_ids ?? [])));

        if ($reusedIds === []) {
            return $owned;
        }

        $reused = Media::whereIn('id', $reusedIds)->get()->keyBy('id');
        $orderedReused = collect($reusedIds)
            ->map(fn (int $id) => $reused->get($id))
            ->filter();

        return $owned->concat($orderedReused)->unique('id')->values();
    }

    public function orderItems()
    {
        return $this->hasMany(OrderItem::class);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /** Products sold on the public storefront (online = true). */
    public function scopeOnline($query)
    {
        return $query->where('online', true);
    }

    /** Only products whose category is active (or have no category). Hides products in inactive categories storewide. */
    public function scopeCategoryActive($query)
    {
        return $query->where(function ($q) {
            $q->whereHas('category', fn ($q2) => $q2->where('is_active', true))
                ->orWhereNull('category_id');
        });
    }

    public function scopeInStock($query)
    {
        return $query->where(function ($q) {
            $q->where('track_stock', false)->orWhere('stock_qty', '>', 0);
        });
    }

    public function scopeSearch($query, string $term)
    {
        return $query->where(function ($q) use ($term) {
            $q->where('name', 'like', "%{$term}%")
                ->orWhere('sku', 'like', "%{$term}%")
                ->orWhere('short_description', 'like', "%{$term}%")
                ->orWhereHas('category', fn ($category) => $category->where('name', 'like', "%{$term}%"));
        });
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('gallery');
    }

    public function registerMediaConversions(?Media $media = null): void
    {
        $this->addMediaConversion('thumb')
            ->width(300)
            ->height(300)
            ->format('webp')
            ->sharpen(10)
            ->nonQueued();

        $this->addMediaConversion('medium')
            ->width(700)
            ->height(700)
            ->format('webp')
            ->sharpen(10)
            ->nonQueued();
    }

    public function getImageAttribute(): ?string
    {
        $media = $this->galleryMedia()->first();

        if (! $media) {
            return null;
        }

        return $media->hasGeneratedConversion('medium')
            ? $media->getUrl('medium')
            : $media->getUrl();
    }

    public function getImageThumbAttribute(): ?string
    {
        $media = $this->galleryMedia()->first();

        if (! $media) {
            return null;
        }

        return $media->hasGeneratedConversion('thumb')
            ? $media->getUrl('thumb')
            : $media->getUrl();
    }

    public function getEffectivePriceAttribute(): float
    {
        if ($this->variant_product) {
            $price = $this->price > 0 ? (float) $this->price : (float) ($this->variations->min('price') ?? 0);

            return round($price, 0);
        }

        // If a sale price is set and lower than regular price, use it
        if ($this->sale_price && (float) $this->sale_price < (float) $this->price) {
            return round((float) $this->sale_price, 0);
        }

        return round((float) $this->price, 0);
    }

    public function getDiscountedPriceAttribute(): ?float
    {
        $effective = $this->effective_price;

        return $effective < $this->price ? $effective : null;
    }

    public function getProfitAttribute(): float
    {
        // Variant products carry their own price/cost per variation row — the
        // parent product's buying_price does not apply. Report the average
        // per-unit profit across variations (0 if none are priced yet).
        if ($this->variant_product) {
            $avg = $this->variations->avg(fn ($v) => $v->effective_price - $v->buying_price);

            return round($avg ?: 0, 0);
        }

        return $this->effective_price - $this->buying_price;
    }

    public function isLowStock(): bool
    {
        if (! $this->track_stock) {
            return false;
        }

        // Variant products hold their real stock in the variations table, so the
        // parent's stock_qty (always 0) must not be used for the low-stock check.
        $stock = $this->variant_product ? $this->totalStock() : (float) $this->stock_qty;

        return $stock > 0 && $stock <= $this->low_stock_threshold;
    }

    public function isOutOfStock(): bool
    {
        if ($this->variant_product) {
            return $this->variations()->sum('qty') <= 0;
        }

        return $this->track_stock && $this->stock_qty <= 0;
    }

    public function totalStock(): float
    {
        if ($this->variant_product) {
            return (float) $this->variations()->sum('qty');
        }

        return (float) $this->stock_qty;
    }

    /**
     * Stock with unit label for display (e.g. "99.9 kg" or "10 pcs").
     */
    public function unitStock(): string
    {
        $qty = $this->totalStock();
        $unit = $this->unit ?: null;

        if (! $unit) {
            return format_quantity($qty);
        }

        return format_quantity($qty, $unit);
    }

    /**
     * The attribute models (with values) applied to this product.
     */
    public function attributeModels()
    {
        $ids = collect($this->attributes ?? [])->map(fn ($id) => (int) $id);

        return Attribute::whereIn('id', $ids)->with('values')->get();
    }

    /**
     * Resolve the colour name (or raw hex) of a colour code.
     */
    public static function colorName(string $hex): string
    {
        $color = AttributeValue::where('color_code', $hex)->first();

        return $color?->value ?: $hex;
    }
}
