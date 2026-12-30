<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

class Setting extends Model implements HasMedia
{
    use HasFactory;
    use InteractsWithMedia;

    protected $fillable = ['key', 'value'];

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('slides');
    }

    public static function get(string $key, $default = null)
    {
        $memo = static::memo();

        // Load the (small) settings table once per application instance so
        // repeated get() calls — dozens per storefront request — do not each
        // hit the database. The memo lives in the container, so it is fresh
        // per HTTP request and per test (a new app instance is booted each
        // time); Setting::set() keeps it in sync after writes.
        if (! $memo->offsetExists('*loaded')) {
            $all = Cache::remember('all_settings', 3600, fn () => static::query()->pluck('value', 'key')->all());
            foreach ($all as $settingKey => $value) {
                $memo->offsetSet((string) $settingKey, $value);
            }
            $memo->offsetSet('*loaded', true);
        }

        return $memo->offsetExists($key) ? $memo->offsetGet($key) ?? $default : $default;
    }

    public static function set(string $key, $value): void
    {
        static::updateOrCreate(['key' => $key], ['value' => $value]);

        $memo = static::memo();
        if ($memo->offsetExists('*loaded')) {
            $memo->offsetSet($key, $value);
        }

        // The homepage payload (hero slides, banners, etc.) is built from
        // settings and cached under homepage_v2 — drop it so a saved slider
        // or banner change shows up immediately instead of after 15 minutes.
        Cache::forget('all_settings');
        Cache::forget('homepage_v2');
    }

    private static function memo(): \ArrayObject
    {
        if (! app()->bound('settings.memo')) {
            app()->instance('settings.memo', new \ArrayObject);
        }

        return app('settings.memo');
    }
}
