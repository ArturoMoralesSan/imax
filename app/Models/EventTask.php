<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Tarea del checklist de un evento.
 */
class EventTask extends Model
{
    public const STATUSES = ['pending' => 'Pendiente', 'in_progress' => 'En proceso', 'done' => 'Completada'];

    protected $fillable = ['name', 'status'];

    protected $attributes = ['status' => 'pending'];
}
