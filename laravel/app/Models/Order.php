<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Order extends Model
{
    protected $fillable = [
        'customer_id',
        'farm_id',
        'total_amount',
        'status',
        'delivery_address',
        'payment_status',
        'payment_method',
        'payment_phone',
        'delivery_fee',
        'delivery_mode',
        'delivery_fee_quoted_at',
        'delivery_fee_accepted_at',
        'manual_payment_reference',
        'manual_payment_submitted_at',
        'manual_payment_confirmed_at',
        'courier_name',
        'tracking_number',
        'estimated_delivery_at',
    ];

    protected function casts(): array
    {
        return [
            'total_amount' => 'decimal:2',
            'delivery_fee' => 'decimal:2',
            'delivery_fee_quoted_at' => 'datetime',
            'delivery_fee_accepted_at' => 'datetime',
            'manual_payment_submitted_at' => 'datetime',
            'manual_payment_confirmed_at' => 'datetime',
            'estimated_delivery_at' => 'datetime',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    public function farm(): BelongsTo
    {
        return $this->belongsTo(Farm::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function serviceReview(): HasOne
    {
        return $this->hasOne(ServiceReview::class);
    }
}
