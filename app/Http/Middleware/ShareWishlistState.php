<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;

class ShareWishlistState
{
    public function handle(Request $request, Closure $next): mixed
    {
        View::share('wishlistedIds', $request->user()
            ? $request->user()->wishlist()->pluck('products.id')->all()
            : []);

        return $next($request);
    }
}
