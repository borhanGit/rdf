<?php

namespace App\Observers;

use App\Models\Product;
use Illuminate\Support\Facades\Cache;

class ProductObserver
{
    public function saved(Product $product): void
    {
        // wasChanged() is false on create (Laravel only syncs changes on
        // update), so newly created products must bust the cache explicitly.
        if ($product->wasRecentlyCreated || $product->wasChanged([
            'name', 'price', 'sale_price', 'image', 'online',
            'is_active', 'todays_deal', 'category_id',
        ])) {
            Cache::forget('homepage_v2');
        }
    }

    public function deleted(Product $product): void
    {
        Cache::forget('homepage_v2');
    }
}
