<?php

namespace App\Observers;

use App\Models\Category;
use Illuminate\Support\Facades\Cache;

class CategoryObserver
{
    public function saved(Category $category): void
    {
        Cache::forget('homepage_v2');
        Cache::forget('nav_categories');
    }

    public function deleted(Category $category): void
    {
        Cache::forget('homepage_v2');
        Cache::forget('nav_categories');
    }
}
