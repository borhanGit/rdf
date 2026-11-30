<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    use HasFactory;

    const STATUS_PENDING = 'pending';

    const STATUS_CONFIRMED = 'confirmed';

    const STATUS_PICKED_UP = 'picked_up';

    const STATUS_ON_THE_WAY = 'on_the_way';

    const STATUS_DELIVERED = 'delivered';

    const STATUS_CANCELLED = 'cancelled';

    const PAYMENT_UNPAID = 'unpaid';

    const PAYMENT_PAID = 'paid';

    const PAYMENT_CASH = 'cash';

    const PAYMENT_DUE = 'due';

    const PAYMENT_PARTIAL = 'partial';

    const TYPE_ONLINE = 'online';

    const TYPE_POS = 'pos';

    public static $statuses = [
        self::STATUS_PENDING,
        self::STATUS_CONFIRMED,
        self::STATUS_PICKED_UP,
        self::STATUS_ON_THE_WAY,
        self::STATUS_DELIVERED,
        self::STATUS_CANCELLED,
    ];

    protected $fillable = [
        'order_number',
        'user_id',
        'customer_name',
        'customer_email',
        'customer_phone',
        'shipping_address',
        'delivery_area',
        'is_delivery_free',
        'district_id',
        'division_id',
        'note',
        'subtotal',
        'discount',
        'cod_charge',
        'total',
        'payment_method',
        'payment_status',
        'status',
        'source',
        'order_type',
        'paid_amount',
        'due_amount',
        'transaction_id',
        'tracking_code',
        'viewed_at',
        'paid_at',
        'courier_collected_at',
    ];

    protected $casts = [
        'is_delivery_free' => 'boolean',
        'subtotal' => 'decimal:2',
        'discount' => 'decimal:2',
        'cod_charge' => 'decimal:2',
        'total' => 'decimal:2',
        'paid_amount' => 'decimal:2',
        'due_amount' => 'decimal:2',
        'paid_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function items()
    {
        return $this->hasMany(OrderItem::class);
    }

    public function payments()
    {
        return $this->hasMany(OrderPayment::class);
    }

    public function district()
    {
        return $this->belongsTo(District::class);
    }

    public function division()
    {
        return $this->belongsTo(Division::class);
    }

    public function isPos(): bool
    {
        return $this->order_type === self::TYPE_POS;
    }

    public function hasDue(): bool
    {
        return in_array($this->payment_status, [self::PAYMENT_DUE, self::PAYMENT_PARTIAL]);
    }

    protected static function booted(): void
    {
        /**
         * Invariant: an order is fully settled (payment_status paid/cash)
         * exactly when paid_at is set. Every write path — OrderService,
         * controllers, and direct writes in tests — lands on this rule:
         *  - becomes paid/cash → paid_at = creation moment (settled at birth)
         *  - becomes unpaid/due/partial → paid_at = null (not yet realized)
         */
        static::saving(function (Order $order) {
            $settled = in_array($order->payment_status, [self::PAYMENT_PAID, self::PAYMENT_CASH], true);

            if ($settled && ! $order->paid_at) {
                $order->paid_at = $order->created_at ?? now();
            } elseif (! $settled) {
                $order->paid_at = null;
            }
        });
    }

    /**
     * Whether this order is fully settled (paid in full).
     *
     * Both online and POS orders: payment_status paid (prepaid gateway /
     * marked paid) or cash (POS paid at till / due fully collected) —
     * due and partial are NOT fully paid.
     */
    public function isPaid(): bool
    {
        return in_array($this->payment_status, [self::PAYMENT_PAID, self::PAYMENT_CASH], true);
    }

    /**
     * Realized-sales filter used by every profit / sales calculation:
     * status != cancelled AND payment_status IN (paid, cash) — i.e. the order
     * is fully settled, regardless of online or POS.
     *
     * The date window is always `paid_at` (the moment full payment landed),
     * applied separately by each caller — profit is attributed to the day the
     * payment was received, not the day the order was placed.
     *
     * Returns a closure usable as:
     *   Order::query()->where(Order::realized())            (direct)
     *   ->whereHas('order', Order::realized())              (relationship)
     *   OrderItem::join(...)->where(Order::realized('orders')) (joined, with table name)
     */
    public static function realized(string $table = ''): \Closure
    {
        return function ($query) use ($table) {
            $prefix = $table === '' ? '' : $table.'.';
            $query->where("{$prefix}status", '!=', self::STATUS_CANCELLED)
                ->whereIn("{$prefix}payment_status", [self::PAYMENT_PAID, self::PAYMENT_CASH]);
        };
    }

    public static function generateOrderNumber(): string
    {
        return 'ORD-'.strtoupper(uniqid());
    }

    /**
     * Courier cost the business absorbed for free-delivery orders.
     * When is_delivery_free = true and order_type = online, the business
     * pays the courier the same rate that would have been charged as cod_charge.
     * POS orders never have delivery costs.
     *
     * Uses the same realized-sales filter and paid_at dating as profit
     * calculations (see Order::realized()).
     */
    public static function totalDeliveryCost(Carbon $from, Carbon $to): float
    {
        return (float) static::query()
            ->where(static::realized())
            ->where('is_delivery_free', true)
            ->where('order_type', self::TYPE_ONLINE)
            ->whereBetween('paid_at', [$from, $to])
            ->sum('cod_charge');
    }
}
