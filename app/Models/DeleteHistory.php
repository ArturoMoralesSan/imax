<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Solicitud para eliminar un servicio o un gasto. Guarda una copia de los datos
 * porque el registro original se borra al aprobarla.
 */
class DeleteHistory extends Model
{
    public const PENDING = 'pendiente';

    public const APPROVED = 'aprobado';

    public const REJECTED = 'cancelado';

    protected $fillable = ['record_id', 'name', 'branch', 'type', 'value', 'reason', 'status', 'deleted_by'];

    protected $attributes = ['status' => self::PENDING];

    /**
     * El servicio o gasto que se pidió eliminar (null si ya no existe).
     */
    public function record(): Service|Expense|null
    {
        return match ($this->type) {
            'servicio' => Service::find($this->record_id),
            'gasto' => Expense::find($this->record_id),
            default => null,
        };
    }
}
