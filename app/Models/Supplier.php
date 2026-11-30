<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Supplier extends Model
{
    use HasFactory;

    protected $fillable = ['business_id', 'name', 'phone', 'address', 'previous_payable'];

    public function business()
    {
        return $this->belongsTo(Business::class);
    }

    public function purchases()
    {
        return $this->hasMany(Purchase::class);
    }

    /**
     * Outstanding balance owed to this supplier across all purchases,
     * plus any carried-over previous payable (column, not cash — §10.1).
     */
    public function payableBalance(): float
    {
        return round(
            (float) $this->previous_payable
                + (float) $this->purchases()->where('due_amount', '>', 0)->sum('due_amount'),
            0
        );
    }
}
