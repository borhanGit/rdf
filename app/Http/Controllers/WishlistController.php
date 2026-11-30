<?php

namespace App\Http\Controllers;

use App\Http\Requests\WishlistToggleRequest;
use App\Models\Product;

class WishlistController extends Controller
{
    public function index()
    {
        $products = auth()->user()->wishlist()
            ->with('variations')
            ->latest('wishlists.created_at')
            ->paginate(12)
            ->withQueryString();

        return view('account.wishlist', compact('products'));
    }

    public function toggle(WishlistToggleRequest $request)
    {
        $user = auth()->user();
        $product = Product::findOrFail($request->validated('product_id'));
        $attached = $user->wishlist()->where('products.id', $product->id)->exists();

        if ($attached) {
            $user->wishlist()->detach($product->id);
            $message = 'Removed from wishlist.';
        } else {
            $user->wishlist()->syncWithoutDetaching([$product->id]);
            $message = 'Added to wishlist.';
        }

        if (request()->expectsJson()) {
            return response()->json([
                'wishlisted' => ! $attached,
                'count' => $user->wishlist()->count(),
                'message' => $message,
            ]);
        }

        return back()->with('success', $message);
    }
}
