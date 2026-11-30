<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

class MoneyTransaction extends Model
{
    use HasFactory;

    const TYPE_OPENING_CASH = 'opening_cash';

    const TYPE_SALE_PAYMENT = 'sale_payment';

    const TYPE_CUSTOMER_PAYMENT = 'customer_payment';

    const TYPE_SALE_REFUND = 'sale_refund';

    const TYPE_OWNER_ADDED_MONEY = 'owner_added_money';

    const TYPE_OTHER_CASH_IN = 'other_cash_in';

    const TYPE_PURCHASE_PAYMENT = 'purchase_payment';

    const TYPE_SUPPLIER_PAYMENT = 'supplier_payment';

    const TYPE_BUSINESS_EXPENSE = 'business_expense';

    const TYPE_OWNER_WITHDRAWAL = 'owner_withdrawal';

    const TYPE_OTHER_CASH_OUT = 'other_cash_out';

    const DIRECTION_IN = 'in';

    const DIRECTION_OUT = 'out';

    /**
     * Single source of truth for which direction each transaction type moves.
     */
    public static $directionMap = [
        self::TYPE_OPENING_CASH => self::DIRECTION_IN,
        self::TYPE_SALE_PAYMENT => self::DIRECTION_IN,
        self::TYPE_CUSTOMER_PAYMENT => self::DIRECTION_IN,
        self::TYPE_SALE_REFUND => self::DIRECTION_OUT,
        self::TYPE_OWNER_ADDED_MONEY => self::DIRECTION_IN,
        self::TYPE_OTHER_CASH_IN => self::DIRECTION_IN,
        self::TYPE_PURCHASE_PAYMENT => self::DIRECTION_OUT,
        self::TYPE_SUPPLIER_PAYMENT => self::DIRECTION_OUT,
        self::TYPE_BUSINESS_EXPENSE => self::DIRECTION_OUT,
        self::TYPE_OWNER_WITHDRAWAL => self::DIRECTION_OUT,
        self::TYPE_OTHER_CASH_OUT => self::DIRECTION_OUT,
    ];

    protected $fillable = [
        'business_id',
        'type',
        'amount',
        'direction',
        'transaction_date',
        'reference_type',
        'reference_id',
        'description',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'transaction_date' => 'date',
    ];

    protected static function booted(): void
    {
        // Direction integrity guard: direction is denormalized from type for
        // fast summing, so it is always re-derived on save and never trusted
        // from input — a direct MoneyTransaction::create can't desync the ledger.
        static::saving(function (self $transaction) {
            $transaction->direction = self::directionFor($transaction->type);
        });
    }

    public static function directionFor(string $type): string
    {
        return self::$directionMap[$type] ?? self::DIRECTION_OUT;
    }

    public static function labelFor(string $type): string
    {
        return match ($type) {
            self::TYPE_OPENING_CASH => 'Opening Cash',
            self::TYPE_SALE_PAYMENT => 'Sale Payment',
            self::TYPE_CUSTOMER_PAYMENT => 'Due Collection',
            self::TYPE_SALE_REFUND => 'Sale Refund',
            self::TYPE_OWNER_ADDED_MONEY => 'Owner Added Money',
            self::TYPE_OTHER_CASH_IN => 'Cash In',
            self::TYPE_PURCHASE_PAYMENT => 'Purchase Payment',
            self::TYPE_SUPPLIER_PAYMENT => 'Supplier Payment',
            self::TYPE_BUSINESS_EXPENSE => 'Business Expense',
            self::TYPE_OWNER_WITHDRAWAL => 'Owner Withdrawal',
            self::TYPE_OTHER_CASH_OUT => 'Cash Out',
            default => ucwords(str_replace('_', ' ', $type)),
        };
    }

    public function business()
    {
        return $this->belongsTo(Business::class);
    }

    public function reference()
    {
        return $this->morphTo();
    }

    public function scopeCashIn($query)
    {
        return $query->where('direction', self::DIRECTION_IN);
    }

    public function scopeCashOut($query)
    {
        return $query->where('direction', self::DIRECTION_OUT);
    }

    public function scopeForDate($query, $date)
    {
        return $query->whereDate('transaction_date', $date);
    }

    public function scopeSince($query, Carbon $since)
    {
        return $query->whereDate('transaction_date', '>=', $since);
    }
}
