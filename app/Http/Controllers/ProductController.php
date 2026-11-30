<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Services\VariationService;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    public function __construct(protected VariationService $variations) {}

    public function show(string $slug)
    {
        $product = Product::where('slug', $slug)
            ->where('is_active', true)
            ->where('online', true)
            ->where(function ($q) {
                $q->whereHas('category', fn ($q2) => $q2->where('is_active', true))
                    ->orWhereNull('category_id');
            })
            ->with(['category', 'variations'])
            ->firstOrFail();

        $related = Product::active()
            ->online()
            ->categoryActive()
            ->where('category_id', $product->category_id)
            ->where('id', '!=', $product->id)
            ->latest()
            ->take(4)
            ->get();

        return view('product', compact('product', 'related'));
    }

    public function variantPrice(Request $request)
    {
        $request->validate([
            'id' => ['required', 'exists:products,id'],
        ]);

        $product = Product::with('variations')->findOrFail($request->integer('id'));

        if (! $product->variant_product) {
            return response()->json([
                'price' => $product->effective_price,
                'original_price' => $product->price,
                'discount' => $product->discounted_price ? $product->price - $product->effective_price : 0,
                'quantity' => $product->stock_qty,
                'in_stock' => ! $product->isOutOfStock(),
            ]);
        }

        $colors = $product->colors ?: [];
        $choiceOptions = collect($product->choice_options)->map(fn ($c) => [
            'values' => $c['values'] ?? [],
        ])->all();

        // Build the option arrays in the same order as saveVariations
        $optionArrays = [];
        if (! empty($colors)) {
            $optionArrays[] = array_values($colors);
        }
        foreach ($choiceOptions as $choice) {
            if (! empty($choice['values'])) {
                $optionArrays[] = array_values($choice['values']);
            }
        }

        $selected = [];

        if (! empty($colors)) {
            $selected[] = $request->input('color', $colors[0]);
        }

        foreach ($product->choice_options ?: [] as $choice) {
            $attributeId = $choice['attribute_id'];
            $selected[] = $request->input("choice_options.{$attributeId}", $choice['values'][0] ?? '');
        }

        $variant = $this->variations->combinationString($selected);

        $variation = $product->variations->firstWhere('variant', $variant);

        if (! $variation) {
            return response()->json([
                'error' => 'Selected combination is not available.',
            ], 404);
        }

        return response()->json([
            'price' => $variation->effective_price,
            'original_price' => $variation->price,
            'discount' => $variation->discounted_price ? $variation->price - $variation->effective_price : 0,
            'sku' => $variation->sku,
            'quantity' => $variation->qty,
            'variant' => $variation->variant,
            'image' => $variation->image,
            'in_stock' => $variation->qty > 0,
        ]);
    }
}
