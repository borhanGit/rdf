<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Business extends Model
{
    use HasFactory;

    protected $fillable = ['name'];

    public function suppliers()
    {
        return $this->hasMany(Supplier::class);
    }

    public function purchases()
    {
        return $this->hasMany(Purchase::class);
    }

    public function expenses()
    {
        return $this->hasMany(Expense::class);
    }

    public function moneyTransactions()
    {
        return $this->hasMany(MoneyTransaction::class);
    }

    public function monthlyClosings()
    {
        return $this->hasMany(MonthlyClosing::class);
    }

    /**
     * The single business this shop tracks. Phase 3 is single-vendor, so a
     * single row is auto-created on first use if the seeder hasn't run yet.
     */
    public static function forCurrent(): self
    {
        return static::query()->firstOrCreate(
            ['id' => 1],
            ['name' => setting('site_name', 'My Store')]
        );
    }
}
