<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Expense extends Model
{
    protected $fillable = [
        'category_id',
        'sales_session_id',
        'description',
        'amount',
        'expense_date',
        'proof_image',
    ];

    protected function casts(): array
    {
        return [
            'category_id' => 'integer',
            'sales_session_id' => 'integer',
            'amount' => 'decimal:2',
            'expense_date' => 'date',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function salesSession(): BelongsTo
    {
        return $this->belongsTo(SalesSession::class);
    }
}
