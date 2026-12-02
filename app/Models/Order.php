<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    protected $fillable = [
        'order_number',
        'user_id',
        'sales_session_id',
        'pickup_at',
        'pickup_slot',
        'status',
        'payment_status',
        'total',
        'notes',
        'confirmed_at',
        'ready_at',
        'picked_up_at',
        'cancelled_at',
    ];

    protected function casts(): array
    {
        return [
            'pickup_at' => 'datetime',
            'total' => 'decimal:2',
            'confirmed_at' => 'datetime',
            'ready_at' => 'datetime',
            'picked_up_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    public function buyer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function salesSession(): BelongsTo
    {
        return $this->belongsTo(SalesSession::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function pickupSlotLabel(): string
    {
        return match ($this->pickup_slot) {
            'first_break' => 'Istirahat pertama',
            'second_break' => 'Istirahat kedua',
            default => $this->pickup_at?->format('d/m/Y H:i') ?? 'Belum ditentukan',
        };
    }
}
