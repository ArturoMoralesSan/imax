<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Participant extends Model
{
    protected $fillable = ['giveaway_id', 'name', 'instagram', 'folio', 'status', 'prize_type', 'prize_delivered'];

    protected function casts(): array
    {
        return ['prize_delivered' => 'boolean'];
    }

    public function giveaway(): BelongsTo
    {
        return $this->belongsTo(Giveaway::class);
    }

    public function responses(): HasMany
    {
        return $this->hasMany(Response::class);
    }
}
