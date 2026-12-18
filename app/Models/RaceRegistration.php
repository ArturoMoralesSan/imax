<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RaceRegistration extends Model
{
    public const SEXES = ['M' => 'Masculino', 'F' => 'Femenino'];

    public const SIZES = ['XS', 'S', 'M', 'L', 'XL'];

    public const TYPES = ['5KM' => '5 KM', '10KM' => '10 KM'];

    protected $fillable = ['race_id', 'name', 'folio', 'age', 'sex', 'size', 'cellphone', 'type', 'cost', 'branch_id'];

    protected function casts(): array
    {
        return ['cost' => 'float'];
    }

    public function race(): BelongsTo
    {
        return $this->belongsTo(Race::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }
}
