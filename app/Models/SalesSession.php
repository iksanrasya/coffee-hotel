<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SalesSession extends Model
{
    protected $fillable = [
        'attendant_name',
        'user_id',
        'started_at',
        'ended_at',
        'status',
        'actual_cash',
        'system_revenue',
        'total_expense',
        'cash_difference',
    ];

    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'ended_at' => 'datetime',
            'actual_cash' => 'decimal:2',
            'system_revenue' => 'decimal:2',
            'total_expense' => 'decimal:2',
            'cash_difference' => 'decimal:2',
        ];
    }

    public function sessionMenus(): HasMany
    {
        return $this->hasMany(SessionMenu::class);
    }

    public function sales(): HasMany
    {
        return $this->hasMany(Sale::class);
    }

    public function expenses(): HasMany
    {
        return $this->hasMany(Expense::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
