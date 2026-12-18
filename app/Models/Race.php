<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Race extends Model
{
    protected $fillable = ['name', 'slug'];

    public function registers(): HasMany
    {
        return $this->hasMany(RaceRegistration::class);
    }
}
