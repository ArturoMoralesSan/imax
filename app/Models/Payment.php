<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Payment extends Model
{
    protected $fillable = ['name', 'key_name'];

    public function services(): BelongsToMany
    {
        return $this->belongsToMany(Service::class);
    }
}
