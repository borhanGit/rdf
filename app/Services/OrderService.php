<?php

namespace App\Services;

use App\Models\MoneyTransaction;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderPayment;
use App\Models\Product;
use App\Models\ProductStock;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class OrderService
{
    public function createFromCart(array $customer, Collection $items, array $options = []): Order
    {
        // §10.3 + owner pre-approval: order + items + stock + ledger row are
        // ONE atomic unit — a ledger failure fails the sale so Available Cash
        // can never silently drift from reality.
        return DB::transaction(fn () => $this->storeOrder($customer, $items, $options));
    }

    private function storeOrder(array $customer, Collection $items, array $options): Order
    {
        $userId = $customer['user_id'] ?? null;
        $wasStar = $userId ? app(StarCustomerService::class)->isStar($userId, 0) : false;

        $subtotal = 0;
        $prepared = [];

        foreach ($items as $item) {
            // Support both array and object cart items
            $isObj = is_object($item);
            $cartVariation = $isObj ? ($item->cart_variation ?? null) : ($item['cart_variation'] ?? null);
            $effectivePrice = $isObj ? $item->effective_price : ($item['effective_price'] ?? 0);
            $cartQuantity = $isObj ? $item->cart_quantity : ($item['cart_quantity'] ?? 0);
            $unitPrice = round($cartVariation ? $cartVariation->effective_price : $effectivePrice, 0);
            $lineTotal = round($unitPrice * $cartQuantity, 0);
            $subtotal += $lineTotal;

            $prepared[] = [
                'product' => $item,
                'variation' => $cartVariation,
                'quantity' => $cartQuantity,
                'unit_price' => $unitPrice,
                'line_total' => $lineTotal,
            ];
        }

        $discount = round((float) ($options['discount'] ?? 0), 0);
        $codCharge = round((float) ($options['cod_charge'] ?? 0), 0);
        $isDeliveryFree = (bool) ($options['is_delivery_free'] ?? false);
        $total = round($subtotal - $discount + ($isDeliveryFree ? 0 : $codCharge), 0);

        $orderType = $options['order_type'] ?? Order::TYPE_ONLINE;
        $paidAmount = round((float) ($options['paid_amount'] ?? 0), 0);

        // Online prepaid (gateway) orders are paid in full at checkout when no
        // explicit paid_amount is supplied. Defaulting to the total keeps the
        // order's paid_amount / due_amount consistent with its 'paid' status.
        // COD / manual orders stay unpaid (paid_amount 0) and are collected
        // later. SSLCommerz also stays unpaid at birth: it is only marked paid
        // after the gateway's validation API confirms the payment (verify-first),
        // via SslCommerzService::settleFromValId().
        if ($paidAmount == 0 && $orderType === Order::TYPE_ONLINE
            && ! in_array($options['payment_method'] ?? 'cod', ['cod', 'manual', 'sslcommerz'])) {
            $paidAmount = $total;
        }

        $dueAmount = round(max(0, $total - $paidAmount), 0);

        $paymentStatus = $options['payment_status']
            ?? ($orderType === Order::TYPE_POS
                ? ($dueAmount <= 0 ? Order::PAYMENT_CASH : Order::PAYMENT_DUE)
                : (in_array($options['payment_method'] ?? 'cod', ['cod', 'manual', 'sslcommerz'])
                    ? Order::PAYMENT_UNPAID
                    : Order::PAYMENT_PAID));

        // A POS sale is completed in-person: it is always "delivered" (the
        // customer walked away with the goods). Payment collection is tracked
        // separately via payment_status / due_amount. Online orders keep the
        // normal pending -> shipped -> delivered progression. (Phase 2 §2.3)
        if ($orderType === Order::TYPE_POS) {
            $status = Order::STATUS_DELIVERED;
        } else {
            $status = $options['status'] ?? Order::STATUS_PENDING;
        }

        // Fully settled at birth (POS cash, prepaid online gateway) books its
        // profit on the creation day; due/partial orders get paid_at set when
        // the last taka is collected (applyDuePayment / updatePayment).
        $paidAt = in_array($paymentStatus, [Order::PAYMENT_PAID, Order::PAYMENT_CASH], true)
            ? now()
            : null;

        $order = Order::create([
            'order_number' => Order::generateOrderNumber(),
            'user_id' => $customer['user_id'] ?? null,
            'customer_name' => $customer['name'],
            'customer_email' => $customer['email'] ?? null,
            'customer_phone' => $customer['phone'] ?? null,
            'shipping_address' => $customer['address'] ?? null,
            'district_id' => $customer['district_id'] ?? null,
            'division_id' => $customer['division_id'] ?? null,
            'delivery_area' => $options['delivery_area'] ?? null,
            'is_delivery_free' => $options['is_delivery_free'] ?? false,
            'note' => $customer['note'] ?? null,
            'subtotal' => $subtotal,
            'discount' => $discount,
            'cod_charge' => $codCharge,
            'total' => $total,
            'paid_amount' => $paidAmount,
            'due_amount' => $dueAmount,
            'payment_method' => $options['payment_method'] ?? 'cash',
            'payment_status' => $paymentStatus,
            'paid_at' => $paidAt,
            'status' => $status,
            'source' => $options['source'] ?? 'admin',
            'order_type' => $orderType,
            'transaction_id' => $options['transaction_id'] ?? null,
        ]);

        foreach ($prepared as $line) {
            $variation = $line['variation'];
            $product = $line['product'];
            $isObj = is_object($product);

            // Snapshot buying_price at time of sale for accurate COGS (§14.3).
            $buyingPrice = $variation
                ? (float) $variation->buying_price
                : (float) ($isObj ? $product->buying_price : ($product['buying_price'] ?? 0));

            OrderItem::create([
                'order_id' => $order->id,
                'product_id' => $isObj ? $product->id : $product['id'],
                'variation_id' => $variation?->id,
                'product_name' => $isObj ? $product->name : $product['name'],
                'product_sku' => $variation?->sku ?? ($isObj ? $product->sku : ($product['sku'] ?? null)),
                'variant' => $variation?->variant,
                'unit_price' => $line['unit_price'],
                'quantity' => $line['quantity'],
                'line_total' => $line['line_total'],
                'buying_price' => $buyingPrice,
            ]);

            Product::whereKey($isObj ? $product->getKey() : $product['id'])->increment('num_of_sale', $line['quantity']);

            $this->decrementStock($isObj ? $product : Product::find($product['id']), $line['quantity'], $variation);
        }

        // Available Cash is the physical cashbox: only POS sales land cash in
        // it. Online orders (prepaid gateway or COD) settle outside the till,
        // so they must never touch the ledger (business rule: cashbox = POS).
        // Hook A still runs inside the order's DB transaction (§9.1).
        if ($paidAmount > 0 && $order->isPos()) {
            app(MoneyService::class)->record(
                MoneyTransaction::TYPE_SALE_PAYMENT,
                $paidAmount,
                now(),
                $order,
                "Payment for order {$order->order_number}"
            );
        }

        if ($userId) {
            $star = app(StarCustomerService::class);
            app(OrderNotificationService::class)->newOrder($order);

            if ($star->isStar($userId, 0) && ! $wasStar) {
                app(OrderNotificationService::class)->becameStar($order->user, $order);
            }
        }

        return $order;
    }

    public function decrementStock(Product $product, float $quantity, ?ProductStock $variation = null): void
    {
        if (! $product->track_stock) {
            return;
        }

        if ($variation) {
            ProductStock::whereKey($variation->getKey())->update([
                'qty' => DB::raw('GREATEST(qty - '.(float) $quantity.', 0)'),
            ]);

            return;
        }

        Product::whereKey($product->getKey())->update([
            'stock_qty' => DB::raw('GREATEST(stock_qty - '.(float) $quantity.', 0)'),
        ]);
    }

    public function incrementStock(Product $product, float $quantity, ?ProductStock $variation = null): void
    {
        if (! $product->track_stock) {
            return;
        }

        if ($variation) {
            ProductStock::whereKey($variation->getKey())->increment('qty', (float) $quantity);

            return;
        }

        Product::whereKey($product->getKey())->increment('stock_qty', (float) $quantity);
    }

    /**
     * Absolute stock set (inventory corrections). The only place outside
     * increment/decrement that writes stock quantities. track_stock is
     * respected and negative inputs are clamped to 0.
     */
    public function setStock(Product $product, float $quantity, ?ProductStock $variation = null): void
    {
        if (! $product->track_stock) {
            return;
        }

        $quantity = max(0, (float) $quantity);

        if ($variation) {
            ProductStock::whereKey($variation->getKey())->update(['qty' => $quantity]);

            return;
        }

        Product::whereKey($product->getKey())->update(['stock_qty' => $quantity]);
    }

    public function collectDuePayment(Order $order, float $amount, ?string $note, int $adminId): Order
    {
        if ($amount <= 0) {
            throw new \InvalidArgumentException('Payment amount must be greater than zero.');
        }

        if ($order->due_amount <= 0) {
            throw new \InvalidArgumentException('This order has no outstanding due balance.');
        }

        // §10.3: order_payments row + order update + ledger row commit together.
        return DB::transaction(fn () => $this->applyDuePayment($order, $amount, $note, $adminId));
    }

    /**
     * Spread one collection amount across a customer's due debts,
     * oldest first — the cash-side twin of PurchaseService::paySupplierAcross().
     * Carry-over previous due clears FIRST (oldest debt), then due orders FIFO.
     * Backdated via $date (null = now, matching collectDuePayment callers).
     *
     * $customer is only passed by the spread flow (Collect Cash); the
     * single-order flows (Record Cash Payment / payDue) never touch it and
     * keep clearing only their routed order.
     */
    public function collectCashAcross(Collection $orders, float $amount, int $adminId, ?Carbon $date = null, ?string $note = null, ?User $customer = null): array
    {
        if ($amount <= 0) {
            throw new \InvalidArgumentException('Payment amount must be greater than zero.');
        }

        // §10.3: the whole distribution is one atomic operation — a failure
        // mid-loop must not leave earlier orders collected and later ones not.
        return DB::transaction(function () use ($orders, $amount, $adminId, $date, $note, $customer) {
            $remaining = round($amount, 0);
            $results = [];

            // Previous due first (oldest debt). The cash did move, so it must
            // hit the ledger (§10.1) even though no order row changes.
            if ($customer !== null && $remaining > 0 && (float) $customer->previous_due > 0) {
                $absorbed = min($remaining, (float) $customer->previous_due);

                $customer->decrement('previous_due', $absorbed);

                app(MoneyService::class)->record(
                    MoneyTransaction::TYPE_CUSTOMER_PAYMENT,
                    $absorbed,
                    $date,
                    $customer,
                    $note ?? "Previous due settled for {$customer->name}"
                );

                $remaining = round($remaining - $absorbed, 0);
            }

            foreach ($orders as $order) {
                if ($remaining <= 0) {
                    break;
                }

                $due = (float) $order->due_amount;
                if ($due <= 0) {
                    continue;
                }

                $pay = min($remaining, $due);
                $results[] = $this->applyDuePayment($order, $pay, $note, $adminId, $date);
                $remaining = round($remaining - $pay, 0);
            }

            return $results;
        });
    }

    private function applyDuePayment(Order $order, float $amount, ?string $note, int $adminId, ?Carbon $date = null): Order
    {
        $wasStar = $order->user_id ? app(StarCustomerService::class)->isStar($order->user_id, 0) : false;

        $actualAmount = min($amount, (float) $order->due_amount);

        OrderPayment::create([
            'order_id' => $order->id,
            'amount' => $actualAmount,
            'paid_at' => $date ?? now(),
            'note' => $note,
            'created_by' => $adminId,
        ]);

        $order->increment('paid_amount', $actualAmount);

        $newDue = max(0, (float) $order->total - (float) $order->fresh()->paid_amount);

        $order->update([
            'due_amount' => $newDue,
            'payment_status' => $newDue <= 0 ? Order::PAYMENT_CASH : Order::PAYMENT_PARTIAL,
            // Profit books on the day the LAST taka lands (fully settled only) —
            // partial collections keep paid_at null until the due clears.
            // A backdated full settlement books on $date, not today.
            'paid_at' => $newDue <= 0 ? ($date ?? now()) : $order->paid_at,
        ]);

        // A partial/due payment can push the customer over the star threshold,
        // so notify them the moment they cross into star status.
        if ($order->user_id) {
            app(OrderNotificationService::class)->checkStarCrossing($order->user, $order, $wasStar);
        }

        // Only POS (in-shop credit) due collections land in the cashbox.
        // Online COD due collections settle outside the physical till and must
        // not touch Available Cash. Hook B still runs inside the payment's DB
        // transaction (§9.1).
        if ($order->isPos()) {
            app(MoneyService::class)->record(
                MoneyTransaction::TYPE_CUSTOMER_PAYMENT,
                $actualAmount,
                $date ?? now(),
                $order,
                "Due payment collected for order {$order->order_number}"
            );
        }

        return $order->fresh();
    }
}
