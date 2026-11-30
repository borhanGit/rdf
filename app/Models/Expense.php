<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Expense extends Model
{
    use HasFactory;

    public static $categories = [
        'Shop Rent',
        'Electricity',
        'Internet',
        'Transport',
        'Packaging',
        'Staff Salary',
        'Marketing',
        'Maintenance',
        'Other',
    ];

    protected $fillable = ['business_id', 'category', 'amount', 'expense_date', 'description', 'staff_id'];

    protected $casts = [
        'amount' => 'decimal:2',
        'expense_date' => 'date',
    ];

    public function business()
    {
        return $this->belongsTo(Business::class);
    }

    public function moneyTransactions()
    {
        return $this->morphMany(MoneyTransaction::class, 'reference');
    }

    public function staff()
    {
        return $this->belongsTo(Staff::class);
    }
}
