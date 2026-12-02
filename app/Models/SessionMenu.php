<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SessionMenu extends Model
{
    protected $fillable = [
        'sales_session_id',
        'menu_id',
        'menu_name',
        'price',
        'initial_stock',
        'sold_quantity',
        'remaining_stock',
    ];

    protected function casts(): array
    {
        return [
            'sales_session_id' => 'integer',
            'menu_id' => 'integer',
            'price' => 'decimal:2',
            'initial_stock' => 'integer',
            'sold_quantity' => 'integer',
            'remaining_stock' => 'integer',
        ];
    }

    public function salesSession(): BelongsTo
    {
        return $this->belongsTo(SalesSession::class);
    }

    public function menu(): BelongsTo
    {
        return $this->belongsTo(Menu::class);
    }

    public function sales(): HasMany
    {
        return $this->hasMany(Sale::class);
    }
}
