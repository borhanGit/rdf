<?php

namespace App\Services;

use App\Models\Product;
use App\Models\ProductStock;
use Illuminate\Support\Collection;

class CartService
{
    protected string $sessionKey = 'cart';

    /**
     * Build a unique cart line key from product + variant.
     */
    public function key(int $productId, ?string $variant = null): string
    {
        return $variant ? "{$productId}:{$variant}" : (string) $productId;
    }

    public function add(int $productId, int $quantity = 1, ?string $variant = null): void
    {
        $cart = $this->contents();
        $quantity = max(1, $quantity);
        $key = $this->key($productId, $variant);

        if (isset($cart[$key])) {
            $cart[$key] += $quantity;
        } else {
            $cart[$key] = $quantity;
        }

        session([$this->sessionKey => $cart]);
    }

    public function update(string $key, int $quantity): void
    {
        $cart = $this->contents();

        if ($quantity <= 0) {
            $this->remove($key);

            return;
        }

        if (isset($cart[$key])) {
            $cart[$key] = $quantity;
            session([$this->sessionKey => $cart]);
        }
    }

    public function remove(string $key): void
    {
        $cart = $this->contents();
        unset($cart[$key]);
        session([$this->sessionKey => $cart]);
    }

    public function clear(): void
    {
        session()->forget($this->sessionKey);
    }

    public function contents(): array
    {
        return session($this->sessionKey, []);
    }

    public function count(): int
    {
        return array_sum($this->contents());
    }

    public function items(): Collection
    {
        $cart = $this->contents();

        if (empty($cart)) {
            return collect();
        }

        $productIds = collect(array_keys($cart))
            ->map(fn ($key) => (int) explode(':', $key)[0])
            ->unique()
            ->values();

        $products = Product::whereIn('id', $productIds)->with('category')->get()->keyBy('id');
        $variations = ProductStock::whereIn('product_id', $productIds)->get()->keyBy(
            fn ($v) => "{$v->product_id}:{$v->variant}"
        );

        $lines = [];

        foreach ($cart as $key => $quantity) {
            [$productId, $variant] = array_pad(explode(':', $key, 2), 2, null);

            $product = $products[(int) $productId] ?? null;
            if (! $product) {
                continue;
            }

            $variation = $variant ? $variations["{$productId}:{$variant}"] ?? null : null;

            $product->cart_quantity = $quantity;
            $product->cart_variant = $variant;
            $product->cart_variation = $variation;
            $product->cart_key = $key;

            $lines[] = $product;
        }

        return collect($lines)->values();
    }

    public function subtotal(): float
    {
        return $this->items()->sum(function (Product $product) {
            $price = $product->cart_variation
                ? $product->cart_variation->effective_price
                : $product->effective_price;

            return $price * $product->cart_quantity;
        });
    }
}
