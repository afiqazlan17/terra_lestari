<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DailySale extends Model
{
    public const STATUS_OPEN = 'open';

    public const STATUS_CLOSED = 'closed';

    public const STATUS_HOLIDAY = 'holiday';

    protected $fillable = [
        'project_id', 'business_date', 'status', 'opening_float', 'drawer_cash',
        'cash_taken', 'cash_sales', 'qr_sales', 'updated_by', 'report_sent_at',
    ];

    protected $casts = [
        'business_date' => 'date:Y-m-d',
        'opening_float' => 'decimal:2',
        'drawer_cash' => 'decimal:2',
        'cash_taken' => 'decimal:2',
        'cash_sales' => 'decimal:2',
        'qr_sales' => 'decimal:2',
        'report_sent_at' => 'datetime',
    ];

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function updates(): HasMany
    {
        return $this->hasMany(DailySaleUpdate::class)->latest('id');
    }

    public function isClosed(): bool
    {
        return $this->status === self::STATUS_CLOSED;
    }

    public function isHoliday(): bool
    {
        return $this->status === self::STATUS_HOLIDAY;
    }

    public function total(): float
    {
        return (float) $this->cash_sales + (float) $this->qr_sales;
    }
}
