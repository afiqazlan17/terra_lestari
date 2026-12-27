<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DailySaleUpdate extends Model
{
    protected $fillable = ['daily_sale_id', 'user_id', 'status', 'cash_sales', 'qr_sales'];

    protected $casts = [
        'cash_sales' => 'decimal:2',
        'qr_sales' => 'decimal:2',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function total(): float
    {
        return (float) $this->cash_sales + (float) $this->qr_sales;
    }
}
