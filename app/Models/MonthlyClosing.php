<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MonthlyClosing extends Model
{
    use HasFactory;

    const STATUS_CLOSED = 'closed';

    protected $fillable = [
        'business_id',
        'period_start',
        'period_end',
        'opening_stock_value',
        'purchases_value',
        'closing_stock_value',
        'cost_of_products_sold',
        'total_sales',
        'gross_profit',
        'total_expenses',
        'estimated_profit',
        'customer_due',
        'supplier_payable',
        'closing_cash',
        'status',
        'closed_at',
    ];

    protected $casts = [
        'period_start' => 'date',
        'period_end' => 'date',
        'opening_stock_value' => 'decimal:2',
        'purchases_value' => 'decimal:2',
        'closing_stock_value' => 'decimal:2',
        'cost_of_products_sold' => 'decimal:2',
        'total_sales' => 'decimal:2',
        'gross_profit' => 'decimal:2',
        'total_expenses' => 'decimal:2',
        'estimated_profit' => 'decimal:2',
        'customer_due' => 'decimal:2',
        'supplier_payable' => 'decimal:2',
        'closing_cash' => 'decimal:2',
        'closed_at' => 'datetime',
    ];

    public function business()
    {
        return $this->belongsTo(Business::class);
    }

    public function isClosed(): bool
    {
        return $this->status === self::STATUS_CLOSED;
    }
}
