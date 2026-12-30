<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Momento de venta de un evento (preventa, general...) con su precio y vigencia.
 */
class EventPhase extends Model
{
    protected $fillable = ['name', 'price', 'starts_at', 'ends_at'];

    protected function casts(): array
    {
        return ['price' => 'float', 'starts_at' => 'datetime', 'ends_at' => 'datetime'];
    }

    public function hasEnded(): bool
    {
        return $this->ends_at !== null && $this->ends_at->isPast();
    }
}
