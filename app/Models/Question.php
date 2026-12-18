<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * - multiple: la contesta el participante y se califica sola.
 * - boolean: la confirma el personal al validar el folio.
 */
class Question extends Model
{
    protected $fillable = [
        'giveaway_id', 'question', 'type', 'show_user',
        'option_a', 'option_b', 'option_c', 'option_d', 'correct_option', 'order',
    ];

    protected function casts(): array
    {
        return ['show_user' => 'boolean'];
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
