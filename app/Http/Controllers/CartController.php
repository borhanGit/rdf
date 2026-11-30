<?php

namespace App\Http\Controllers;

use App\Services\CartService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CartController extends Controller
{
    public function __construct(protected CartService $cart) {}

    public function index()
    {
        return view('cart', [
            'items' => $this->cart->items(),
            'subtotal' => $this->cart->subtotal(),
        ]);
    }

    public function add(Request $request): JsonResponse
    {
        $request->validate([
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'quantity' => ['nullable', 'numeric', 'min:1', 'max:999999'],
            'variant' => ['nullable', 'string', 'max:255'],
        ]);

        $this->cart->add(
            $request->integer('product_id'),
            (int) $request->input('quantity', 1),
            $request->input('variant')
        );

        return response()->json([
            'count' => $this->cart->count(),
            'message' => 'Product added to cart.',
        ]);
    }

    public function update(Request $request, string $key): JsonResponse
    {
        $request->validate([
            'quantity' => ['nullable', 'integer', 'min:0', 'max:999999'],
        ]);

        $this->cart->update($key, (int) $request->input('quantity', 1));

        return response()->json([
            'count' => $this->cart->count(),
            'subtotal' => $this->cart->subtotal(),
            'message' => 'Cart updated.',
        ]);
    }

    public function remove(string $key): JsonResponse
    {
        $this->cart->remove($key);

        return response()->json([
            'count' => $this->cart->count(),
            'subtotal' => $this->cart->subtotal(),
            'message' => 'Product removed from cart.',
        ]);
    }
}
