<?php

namespace App\Services;

use App\Models\Category;
use App\Models\MediaLibrary;
use App\Models\Product;
use App\Models\Setting;
use Illuminate\Support\Str;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class MediaLibraryService
{
    /**
     * Resolve the path relative to `storage/app/public` so it can be stored in
     * `site_logo`, `site_icon`, etc. and rendered via `asset('storage/' . $path)`.
     */
    public function relativePublicPath(Media $media): string
    {
        $publicRoot = rtrim(storage_path('app/public'), DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR;
        $fullPath = $media->getPath();

        if (Str::startsWith($fullPath, $publicRoot)) {
            return ltrim(Str::after($fullPath, $publicRoot), '/\\');
        }

        return $media->id.'/'.$media->file_name;
    }

    /**
     * Transform a Spatie Media record for the Media Gallery & Picker Modal JSON API.
     */
    public function formatMedia(Media $media): array
    {
        $thumbUrl = $media->hasGeneratedConversion('thumb')
            ? $media->getUrl('thumb')
            : $media->getUrl();

        $sourceLabel = match ($media->model_type) {
            MediaLibrary::class => 'Media Library',
            Product::class => 'Product',
            Category::class => 'Category',
            Setting::class => 'Banner / Setting',
            default => class_basename((string) $media->model_type) ?: 'Media',
        };

        return [
            'id' => $media->id,
            'name' => $media->name,
            'file_name' => $media->file_name,
            'mime_type' => $media->mime_type,
            'size' => $media->size,
            'human_size' => $media->human_readable_size,
            'url' => $media->getUrl(),
            'thumb_url' => $thumbUrl,
            'relative_path' => $this->relativePublicPath($media),
            'collection_name' => $media->collection_name,
            'source_label' => $sourceLabel,
            'created_at' => $media->created_at?->format('M d, Y'),
        ];
    }

    /**
     * Find all places where a Media record is referenced (settings, banners,
     * categories, products) besides its own default model_id.
     *
     * @return array<int, string>
     */
    public function findUsages(Media $media): array
    {
        $usages = [];
        $relativePath = $this->relativePublicPath($media);

        // 1. Settings: site_logo & site_icon (stored by relative path)
        if ($relativePath !== '' && Setting::get('site_logo') === $relativePath) {
            $usages[] = 'Store Logo (Settings)';
        }
        if ($relativePath !== '' && Setting::get('site_icon') === $relativePath) {
            $usages[] = 'Site Favicon (Settings)';
        }
        if ($relativePath !== '' && Setting::get('footer_logo') === $relativePath) {
            $usages[] = 'Footer Logo (Settings)';
        }

        // 2. Hero Banners (stored as JSON array of {id, name, image: media_id})
        $banners = json_decode((string) Setting::get('hero_slides', '[]'), true) ?: [];
        foreach ($banners as $banner) {
            if ((int) ($banner['image'] ?? 0) === (int) $media->id) {
                $label = trim((string) ($banner['name'] ?? '')) ?: ($banner['id'] ?? 'Slide');
                $usages[] = "Hero Banner: {$label}";
            }
        }

        // 3. Today's Deal Banner (stored as JSON {image: media_id})
        $todaysDeal = json_decode((string) Setting::get('todays_deal_banner', ''), true) ?: [];
        if ((int) ($todaysDeal['image'] ?? 0) === (int) $media->id) {
            $usages[] = "Today's Deal Banner (Settings)";
        }

        // 4. Categories (reused via categories.media_id)
        Category::where('media_id', $media->id)
            ->pluck('name')
            ->each(function (string $name) use (&$usages) {
                $usages[] = "Category: {$name}";
            });

        // 5. Products (reused via products.reused_media_ids JSON)
        Product::whereJsonContains('reused_media_ids', $media->id)
            ->pluck('name')
            ->each(function (string $name) use (&$usages) {
                $usages[] = "Product: {$name}";
            });

        return array_values(array_unique($usages));
    }

    /**
     * Clean up any soft references to a media item before force-deleting it.
     */
    public function detachReferences(Media $media): void
    {
        $relativePath = $this->relativePublicPath($media);

        if ($relativePath !== '' && Setting::get('site_logo') === $relativePath) {
            Setting::set('site_logo', '');
        }
        if ($relativePath !== '' && Setting::get('site_icon') === $relativePath) {
            Setting::set('site_icon', '');
        }
        if ($relativePath !== '' && Setting::get('footer_logo') === $relativePath) {
            Setting::set('footer_logo', '');
        }

        $banners = json_decode((string) Setting::get('hero_slides', '[]'), true) ?: [];
        $bannersChanged = false;
        foreach ($banners as &$banner) {
            if ((int) ($banner['image'] ?? 0) === (int) $media->id) {
                $banner['image'] = null;
                $bannersChanged = true;
            }
        }
        if ($bannersChanged) {
            Setting::set('hero_slides', json_encode($banners));
        }

        $todaysDeal = json_decode((string) Setting::get('todays_deal_banner', ''), true) ?: [];
        if ((int) ($todaysDeal['image'] ?? 0) === (int) $media->id) {
            $todaysDeal['image'] = null;
            Setting::set('todays_deal_banner', json_encode($todaysDeal));
        }

        Category::where('media_id', $media->id)->update(['media_id' => null]);

        Product::whereJsonContains('reused_media_ids', $media->id)
            ->get()
            ->each(function (Product $product) use ($media) {
                $ids = array_values(array_filter(
                    $product->reused_media_ids ?? [],
                    fn ($id) => (int) $id !== (int) $media->id
                ));
                $product->update(['reused_media_ids' => $ids ?: null]);
            });
    }
}
