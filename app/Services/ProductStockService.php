<?php

namespace App\Services;

use App\Models\Product;
use App\Models\ProductStock;
use Illuminate\Http\Request;

class ProductStockService
{
    /**
     * Sync product stocks without delete-and-recreate.
     *
     * - Updates existing stocks in place (preserving their media)
     * - Creates new stocks for new combinations
     * - Deletes stocks for removed combinations
     * - Always creates at least one stock entry (even for non-variant products)
     */
    public function store(Product $product, Request $request): void
    {
        $combinations = $this->getCombinations($product, $request);

        if ($combinations) {
            $product->variant_product = 1;
            $product->save();

            $this->syncVariantStocks($product, $request, $combinations);
        } else {
            $product->variant_product = 0;
            $product->save();

            $this->syncSingleStock($product, $request);
        }
    }

    /**
     * Get cartesian combinations for variant products.
     */
    protected function getCombinations(Product $product, Request $request): array
    {
        $colors = $request->input('colors', []) ?: [];
        $choiceOptions = collect($product->choice_options ?? [])->map(fn ($c) => [
            'values' => $c['values'] ?? [],
        ])->all();

        // Build option arrays preserving attribute ordering (colors first)
        $optionArrays = [];
        if (! empty($colors)) {
            $optionArrays[] = array_values($colors);
        }
        foreach ($choiceOptions as $choice) {
            if (! empty($choice['values'])) {
                $optionArrays[] = array_values($choice['values']);
            }
        }

        return $optionArrays
            ? app(CombinationService::class)->generateCombination($optionArrays)
            : [];
    }

    /**
     * Sync variant stocks: update existing, create new, delete removed.
     *
     * Existing stocks keep their media files intact.
     */
    protected function syncVariantStocks(Product $product, Request $request, array $combinations): void
    {
        $variationService = app(VariationService::class);
        $skuBarcodeService = app(SkuBarcodeService::class);
        $existingStocks = $product->stocks->keyBy('variant');
        $handledVariants = [];

        foreach ($combinations as $combination) {
            $variant = $variationService->combinationString($combination);
            $key = str_replace('.', '_', $variant);
            $handledVariants[] = $variant;

            if (isset($existingStocks[$variant])) {
                $stock = $existingStocks[$variant];
                $stock->update([
                    'price' => (float) $request->input("price_{$key}", $product->price),
                    'sale_price' => $request->input("sale_price_{$key}")
                        ? (float) $request->input("sale_price_{$key}")
                        : null,
                    'buying_price' => (float) $request->input("buying_price_{$key}", 0),
                    'qty' => (int) $request->input("qty_{$key}", 0),
                ]);
            } else {
                $stock = $product->stocks()->create([
                    'variant' => $variant,
                    'sku' => $skuBarcodeService->generateVariantSku($product, $variant),
                    'barcode' => $skuBarcodeService->generateVariantBarcode(),
                    'price' => (float) $request->input("price_{$key}", $product->price),
                    'sale_price' => $request->input("sale_price_{$key}")
                        ? (float) $request->input("sale_price_{$key}")
                        : null,
                    'buying_price' => (float) $request->input("buying_price_{$key}", 0),
                    'qty' => (int) $request->input("qty_{$key}", 0),
                ]);
            }

            // Handle image upload (only if a new file was provided)
            if ($request->hasFile("img_{$key}")) {
                $this->saveStockImage($stock, $request, $key);
            }
        }

        // Delete stocks for combinations that no longer exist
        foreach ($existingStocks as $variant => $stock) {
            if (! in_array($variant, $handledVariants)) {
                $stock->delete();
            }
        }
    }

    /**
     * Sync a single (non-variant) stock entry.
     */
    protected function syncSingleStock(Product $product, Request $request): void
    {
        $stock = $product->stocks()->firstOrCreate(
            ['variant' => ''],
            [
                'sku' => $product->sku,
                'barcode' => $product->barcode,
                'price' => $product->price,
                'sale_price' => $product->sale_price,
                'buying_price' => $product->buying_price,
                'qty' => $product->stock_qty,
            ]
        );

        $stock->update([
            'sku' => $product->sku,
            'barcode' => $product->barcode,
            'price' => $product->price,
            'sale_price' => $product->sale_price,
            'buying_price' => $product->buying_price,
            'qty' => $product->stock_qty,
        ]);
    }

    /**
     * Handle variant image upload via Spatie Media Library.
     */
    protected function saveStockImage(ProductStock $stock, Request $request, string $key): void
    {
        if ($request->hasFile("img_{$key}")) {
            // Clear old image first, then add new one
            $stock->clearMediaCollection('image');

            $url = $stock->addMedia($request->file("img_{$key}"))
                ->toMediaCollection('image')
                ->getFullUrl();

            $stock->update(['image' => $url]);
        }
    }
}
