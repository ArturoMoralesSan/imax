<?php

namespace App\Models;

use App\Models\Concerns\FillsPeriodFromDate;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Service extends Model
{
    use FillsPeriodFromDate;

    protected $fillable = [
        'folio', 'last_rx', 'branch_id', 'print', 'no_rx', 'date', 'patient', 'doctor_id', 'delete_requested',
    ];

    protected function casts(): array
    {
        return ['date' => 'date:Y-m-d', 'delete_requested' => 'boolean', 'delete_approved' => 'boolean'];
    }

    /** Importe del servicio: la suma de sus pagos. */
    public function getCostAttribute(): float
    {
        return round((float) $this->payments->sum('pivot.cost'), 2);
    }

    public function getListStudiesAttribute(): string
    {
        return $this->studies->implode('name', ', ');
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function doctor(): BelongsTo
    {
        return $this->belongsTo(Doctor::class);
    }

    public function studies(): BelongsToMany
    {
        return $this->belongsToMany(Study::class);
    }

    public function payments(): BelongsToMany
    {
        return $this->belongsToMany(Payment::class)->withPivot('cost');
    }
}
