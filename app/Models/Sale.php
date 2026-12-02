<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Sale extends Model
{
    protected $fillable = [
        'sales_session_id',
        'session_menu_id',
        'order_item_id',
        'quantity',
        'price',
        'subtotal',
        'sold_at',
    ];

    protected function casts(): array
    {
        return [
            'sales_session_id' => 'integer',
            'session_menu_id' => 'integer',
            'quantity' => 'integer',
            'price' => 'decimal:2',
            'subtotal' => 'decimal:2',
            'sold_at' => 'datetime',
        ];
    }

    public function salesSession(): BelongsTo
    {
        return $this->belongsTo(SalesSession::class);
    }

    public function sessionMenu(): BelongsTo
    {
        return $this->belongsTo(SessionMenu::class);
    }

    public function orderItem(): BelongsTo
    {
        return $this->belongsTo(OrderItem::class);
    }
}
