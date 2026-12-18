<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Giveaway extends Model
{
    protected $fillable = ['name', 'description', 'starts_at', 'ends_at', 'active'];

    protected function casts(): array
    {
        return ['active' => 'boolean', 'starts_at' => 'datetime', 'ends_at' => 'datetime'];
    }

    public function questions(): HasMany
    {
        return $this->hasMany(Question::class)->orderBy('order')->orderBy('id');
    }

    public function participants(): HasMany
    {
        return $this->hasMany(Participant::class);
    }
}
