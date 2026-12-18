<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TypeExpense extends Model
{
    protected $fillable = ['name', 'key_name'];

    public function expenses(): HasMany
    {
        return $this->hasMany(Expense::class);
    }
}
