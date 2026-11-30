<?php

namespace App\Services;

use App\Models\Business;
use App\Models\MoneyTransaction;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\PurchaseItem;
use App\Models\Supplier;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class PurchaseService
{
    public function __construct(
        protected MoneyService $money,
    ) {}

    /**
     * @param  int|null  $supplierId  Null for a cash purchase with no supplier on record.
     * @param  array  $items  [[ 'product' => Product, 'product_stock' => ?ProductStock, 'quantity' => float, 'unit' => ?string, 'unit_cost' => float ], ...]
     */
    public function createFromItems(?int $supplierId, array $items, float $paidAmount, ?Carbon $date = null, ?string $note = null, string $type = Purchase::TYPE_NORMAL): Purchase
    {
        // §10.3: purchase + items + ledger row must commit or roll back
        // together — never partially. (No stock writes: purchases are a
        // supplier-ledger event, inventory is managed manually — §1.5.5.)
        return DB::transaction(fn () => $this->storePurchase($supplierId, $items, $paidAmount, $date, $note, $type));
    }

    private function storePurchase(?int $supplierId, array $items, float $paidAmount, ?Carbon $date, ?string $note, string $type): Purchase
    {
        $total = round(collect($items)->sum(
            fn ($item) => round((float) $item['quantity'] * (float) $item['unit_cost'], 0)
        ), 0);
        $paidAmount = round($paidAmount, 0);
        $due = round(max(0, $total - $paidAmount), 0);

        $purchase = Purchase::create([
            'business_id' => Business::forCurrent()->id,
            'supplier_id' => $supplierId,
            'type' => $type,
            'purchase_number' => Purchase::generatePurchaseNumber(),
            'total_amount' => $total,
            'paid_amount' => $paidAmount,
            'due_amount' => $due,
            'payment_status' => $paidAmount <= 0
                ? Purchase::PAYMENT_UNPAID
                : ($due <= 0 ? Purchase::PAYMENT_PAID : Purchase::PAYMENT_PARTIAL),
            'purchase_date' => $date?->toDateString() ?? today()->toDateString(),
            'note' => $note,
        ]);

        foreach ($items as $item) {
            $product = $item['product'] ?? null;
            $variation = $item['product_stock'] ?? null;

            if ($type === Purchase::TYPE_CUSTOM) {
                PurchaseItem::create([
                    'purchase_id' => $purchase->id,
                    'product_id' => null,
                    'product_stock_id' => null,
                    'product_name' => $item['product_name'] ?? 'Unknown item',
                    'variant' => null,
                    'quantity' => $item['quantity'],
                    'unit' => $item['unit'] ?? null,
                    'unit_cost' => $item['unit_cost'],
                ]);
            } else {
                $product = $product instanceof Product ? $product : Product::find($product['id']);

                PurchaseItem::create([
                    'purchase_id' => $purchase->id,
                    'product_id' => $product?->getKey(),
                    'product_stock_id' => $variation?->getKey(),
                    'product_name' => $product?->name ?? 'Unknown product',
                    'variant' => $variation?->variant,
                    'quantity' => $item['quantity'],
                    'unit' => $item['unit'] ?? null,
                    'unit_cost' => $item['unit_cost'],
                ]);
            }

            // Business Rule §1.5.5: purchases are a supplier-ledger event.
            // They do NOT touch inventory — stock is managed manually via
            // Inventory (setStock/adjust). A purchase never moves stock.
        }

        if ($paidAmount > 0) {
            $this->money->record(
                MoneyTransaction::TYPE_PURCHASE_PAYMENT,
                $paidAmount,
                $date,
                $purchase,
                "Payment for purchase {$purchase->purchase_number}"
            );
        }

        return $purchase;
    }

    public function paySupplier(Purchase $purchase, float $amount, ?Carbon $date = null, ?string $note = null): Purchase
    {
        if ($amount <= 0) {
            throw new \InvalidArgumentException('Payment amount must be greater than zero.');
        }

        if (! $purchase->hasDue()) {
            throw new \InvalidArgumentException('This purchase has no outstanding due balance.');
        }

        // §10.3: paid/due/status update + ledger row commit together.
        return DB::transaction(fn () => $this->applySupplierPayment($purchase, $amount, $date, $note));
    }

    private function applySupplierPayment(Purchase $purchase, float $amount, ?Carbon $date, ?string $note): Purchase
    {
        $actualAmount = min($amount, (float) $purchase->due_amount);

        $purchase->increment('paid_amount', $actualAmount);

        $newDue = max(0, (float) $purchase->total_amount - (float) $purchase->fresh()->paid_amount);

        $purchase->update([
            'due_amount' => $newDue,
            'payment_status' => $newDue <= 0 ? Purchase::PAYMENT_PAID : Purchase::PAYMENT_PARTIAL,
        ]);

        $this->money->record(
            MoneyTransaction::TYPE_SUPPLIER_PAYMENT,
            $actualAmount,
            $date,
            $purchase,
            $note ?? "Payment to supplier for purchase {$purchase->purchase_number}"
        );

        return $purchase->fresh();
    }

    /**
     * Spread one payment across the balance of several due purchases,
     * oldest first — a supplier_payment ledger row per purchase, plus one for
     * the carried-over previous payable it clears first (oldest debt).
     *
     * $supplier is only passed by the spread flow (Pay Supplier); the
     * single-purchase payment never touches it and keeps clearing only its
     * routed purchase.
     *
     * @param  Collection<int, Purchase>  $purchases
     */
    public function paySupplierAcross(Collection $purchases, float $amount, ?Carbon $date = null, ?string $note = null, ?Supplier $supplier = null): array
    {
        // §10.3: the whole distribution is one atomic operation — a failure
        // mid-loop must not leave earlier purchases paid and later ones not.
        return DB::transaction(function () use ($purchases, $amount, $date, $note, $supplier) {
            $remaining = round($amount, 0);
            $results = [];

            // Previous payable first (oldest debt). The cash did move, so it
            // must hit the ledger (§10.1) even though no purchase row changes.
            if ($supplier !== null && $remaining > 0 && (float) $supplier->previous_payable > 0) {
                $absorbed = min($remaining, (float) $supplier->previous_payable);

                $supplier->decrement('previous_payable', $absorbed);

                $this->money->record(
                    MoneyTransaction::TYPE_SUPPLIER_PAYMENT,
                    $absorbed,
                    $date,
                    $supplier,
                    $note ?? "Previous payable settled for {$supplier->name}"
                );

                $remaining = round($remaining - $absorbed, 0);
            }

            foreach ($purchases as $purchase) {
                if ($remaining <= 0) {
                    break;
                }

                $due = (float) $purchase->due_amount;
                if ($due <= 0) {
                    continue;
                }

                $pay = min($remaining, $due);
                $results[] = $this->paySupplier($purchase, $pay, $date, $note);
                $remaining = round($remaining - $pay, 0);
            }

            return $results;
        });
    }
}
