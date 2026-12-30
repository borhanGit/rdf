<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class Category extends Model implements HasMedia
{
    use HasFactory, InteractsWithMedia;

    protected $fillable = ['parent_id', 'name', 'code', 'slug', 'media_id', 'is_active', 'is_featured', 'is_curated'];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function parent()
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children()
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('id');
    }

    public function activeChildren()
    {
        return $this->hasMany(self::class, 'parent_id')->where('is_active', true)->orderBy('id');
    }

    public function scopeTopLevel($query)
    {
        return $query->whereNull('parent_id');
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Return this category's ID along with all active descendant IDs so
     * visiting a parent category also shows products in its sub-categories.
     *
     * @return array<int>
     */
    public function descendantAndSelfIds(): array
    {
        $ids = [$this->id];
        $children = $this->activeChildren()->get();

        foreach ($children as $child) {
            $ids[] = $child->id;
            foreach ($child->activeChildren()->pluck('id') as $grandChildId) {
                $ids[] = $grandChildId;
            }
        }

        return array_values(array_unique($ids));
    }

    public function products()
    {
        return $this->hasMany(Product::class);
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('image')->singleFile();
    }

    public function registerMediaConversions(?Media $media = null): void
    {
        $this->addMediaConversion('thumb')
            ->width(150)
            ->height(150)
            ->format('webp')
            ->sharpen(10)
            ->nonQueued();

        $this->addMediaConversion('medium')
            ->width(400)
            ->height(400)
            ->format('webp')
            ->sharpen(10)
            ->nonQueued();
    }

    public function reusedMedia()
    {
        return $this->belongsTo(Media::class, 'media_id');
    }

    public function getImageAttribute(): ?string
    {
        $media = $this->getFirstMedia('image') ?: $this->reusedMedia;

        if (! $media) {
            return null;
        }

        return $media->hasGeneratedConversion('medium')
            ? $media->getUrl('medium')
            : $media->getUrl();
    }

    public function getImageThumbAttribute(): ?string
    {
        $media = $this->getFirstMedia('image') ?: $this->reusedMedia;

        if (! $media) {
            return null;
        }

        return $media->hasGeneratedConversion('thumb')
            ? $media->getUrl('thumb')
            : $media->getUrl();
    }
}
