<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DailyClosure extends Model
{
    protected $fillable = [
        'branch_id', 'date', 'cash_total', 'card_total', 'transfer_total',
        'expenses', 'total', 'total_delivery', 'closed_at',
    ];

    protected function casts(): array
    {
        return ['date' => 'date:Y-m-d', 'closed_at' => 'datetime'];
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }
}
