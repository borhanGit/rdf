<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Purchase extends Model
{
    use HasFactory;

    const PAYMENT_UNPAID = 'unpaid';

    const PAYMENT_PARTIAL = 'partial';

    const PAYMENT_PAID = 'paid';

    const TYPE_NORMAL = 'normal';

    const TYPE_CUSTOM = 'custom';

    public static $paymentStatuses = [
        self::PAYMENT_UNPAID,
        self::PAYMENT_PARTIAL,
        self::PAYMENT_PAID,
    ];

    protected $fillable = [
        'business_id',
        'supplier_id',
        'type',
        'purchase_number',
        'total_amount',
        'paid_amount',
        'due_amount',
        'payment_status',
        'purchase_date',
        'note',
    ];

    protected $casts = [
        'total_amount' => 'decimal:2',
        'paid_amount' => 'decimal:2',
        'due_amount' => 'decimal:2',
        'purchase_date' => 'date',
    ];

    public function business()
    {
        return $this->belongsTo(Business::class);
    }

    public function supplier()
    {
        return $this->belongsTo(Supplier::class);
    }

    public function items()
    {
        return $this->hasMany(PurchaseItem::class);
    }

    public function moneyTransactions()
    {
        return $this->morphMany(MoneyTransaction::class, 'reference');
    }

    public function hasDue(): bool
    {
        return (float) $this->due_amount > 0;
    }

    public static function generatePurchaseNumber(): string
    {
        return 'PUR-'.strtoupper(uniqid());
    }
}
