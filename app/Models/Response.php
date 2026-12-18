<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Response extends Model
{
    protected $fillable = ['participant_id', 'question_id', 'answer', 'is_correct', 'verified', 'verified_by', 'verified_at'];

    protected function casts(): array
    {
        return ['is_correct' => 'boolean', 'verified' => 'boolean', 'verified_at' => 'datetime'];
    }

    public function participant(): BelongsTo
    {
        return $this->belongsTo(Participant::class);
    }

    public function question(): BelongsTo
    {
        return $this->belongsTo(Question::class);
    }
}
