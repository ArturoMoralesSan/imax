<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Branch extends Model
{
    protected $fillable = ['name', 'key_name', 'ending'];

    protected function casts(): array
    {
        // ending: la sucursal entra en el cierre automático del día.
        return ['ending' => 'boolean'];
    }

    public function services(): HasMany
    {
        return $this->hasMany(Service::class);
    }

    public function expenses(): HasMany
    {
        return $this->hasMany(Expense::class);
    }

    public function registers(): HasMany
    {
        return $this->hasMany(RaceRegistration::class);
    }

    public function doctors(): HasMany
    {
        return $this->hasMany(Doctor::class);
    }

    public function closures(): HasMany
    {
        return $this->hasMany(DailyClosure::class);
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }
}
