<?php

namespace App\Models;

use App\Models\Concerns\FillsPeriodFromDate;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Expense extends Model
{
    use FillsPeriodFromDate;

    protected $fillable = ['type_expense_id', 'branch_id', 'person_name', 'amount', 'date', 'delete_requested'];

    protected function casts(): array
    {
        return ['date' => 'date:Y-m-d', 'amount' => 'float', 'delete_requested' => 'boolean', 'delete_approved' => 'boolean'];
    }

    /** Concepto para los reportes: las comisiones llevan el nombre de la persona. */
    public function getConceptAttribute(): string
    {
        return $this->typeExpense?->key_name === 'comisiones'
            ? "{$this->typeExpense->name} ({$this->person_name})"
            : (string) $this->typeExpense?->name;
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function typeExpense(): BelongsTo
    {
        return $this->belongsTo(TypeExpense::class);
    }
}
