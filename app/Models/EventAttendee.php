<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EventAttendee extends Model
{
    public const STATUSES = ['paid' => 'Pagado', 'pending' => 'Pendiente', 'interested' => 'Interesado'];

    public const PROFILES = [
        'orthodontist' => 'Ortodoncista',
        'general_dentist' => 'Dentista general',
        'specialty_student' => 'Estudiante de especialidad',
        'student' => 'Estudiante',
    ];

    /** Formas de pago que se capturan en el panel. */
    public const PANEL_METHODS = ['card' => 'Tarjeta', 'transfer' => 'Transferencia', 'cash' => 'Efectivo'];

    /** Mercado Pago solo lo asigna el sistema al confirmar un pago de la página pública. */
    public const METHODS = [...self::PANEL_METHODS, 'mercado_pago' => 'Mercado Pago'];

    protected $fillable = ['name', 'phone', 'email', 'profile', 'status', 'amount', 'payment_method', 'phase', 'follow_up_on', 'notes'];

    protected function casts(): array
    {
        return ['amount' => 'float', 'follow_up_on' => 'date', 'hold_until' => 'datetime', 'emailed_at' => 'datetime'];
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    /**
     * Quien no terminó de pagar en línea libera su lugar y queda como interesado.
     * Se llama al consultar los eventos: no depende de un cron.
     */
    public static function releaseExpired(): void
    {
        static::query()
            ->where('status', 'pending')
            ->where('hold_until', '<', now())
            ->update(['status' => 'interested', 'hold_until' => null]);
    }

    public function folio(): string
    {
        return 'EV-'.str_pad((string) $this->id, 5, '0', STR_PAD_LEFT);
    }

    public function addNote(string $note): void
    {
        if (! str_contains((string) $this->notes, $note)) {
            $this->notes = trim($this->notes."\n".$note);
        }
    }
}
