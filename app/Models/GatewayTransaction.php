<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GatewayTransaction extends Model
{
    const STATUS_PENDING = 'pending';

    const STATUS_VALID = 'valid';

    const STATUS_INVALID = 'invalid';

    const STATUS_FAILED = 'failed';

    protected $table = 'gateway_transactions';

    protected $fillable = [
        'order_id',
        'method',
        'tran_id',
        'bank_tran_id',
        'val_id',
        'amount',
        'currency',
        'status',
        'payload',
        'validated_at',
    ];

    protected $casts = [
        'amount' => 'float',
        'payload' => 'array',
        'validated_at' => 'datetime',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}
