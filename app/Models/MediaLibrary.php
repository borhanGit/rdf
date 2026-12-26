<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class MediaLibrary extends Model implements HasMedia
{
    use InteractsWithMedia;

    protected $table = 'settings';

    protected $fillable = ['key', 'value'];

    /**
     * Retrieve the single central MediaLibrary anchor row in `settings`
     * so standalone uploads live in Spatie's `media` table without creating
     * a duplicate media table.
     */
    public static function central(): self
    {
        return static::firstOrCreate(
            ['key' => 'global_media'],
            ['value' => 'Central Media Library']
        );
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('library');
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
            ->width(800)
            ->height(800)
            ->format('webp')
            ->sharpen(10)
            ->nonQueued();
    }
}
