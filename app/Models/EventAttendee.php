<?php

namespace App\Models;

use App\Support\QrPng;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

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
        return ['amount' => 'float', 'follow_up_on' => 'date', 'hold_until' => 'datetime', 'emailed_at' => 'datetime', 'checked_in_at' => 'datetime'];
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

    /**
     * Al quedar pagada, la compra recibe su folio y el token de su QR, sin importar si se cobró en línea o en el panel.
     */
    public function save(array $options = []): bool
    {
        if ($this->status !== 'paid' || $this->folio) {
            return parent::save($options);
        }

        return DB::transaction(function () use ($options) {
            $this->folio = $this->nextFolio();
            $this->token ??= (string) Str::uuid();

            return parent::save($options);
        });
    }

    /**
     * Iniciales del evento y consecutivo: CO-0001. El evento se bloquea para que dos compras no tomen el mismo.
     */
    private function nextFolio(): string
    {
        $event = Event::query()->lockForUpdate()->findOrFail($this->event_id);

        // Otro proceso pudo asignarlo mientras se esperaba el bloqueo.
        if ($this->exists && $folio = static::query()->whereKey($this->id)->lockForUpdate()->value('folio')) {
            return $folio;
        }

        $event->folio_prefix ??= $event->newFolioPrefix();
        $event->last_folio++;
        $event->save();

        return sprintf('%s-%04d', $event->folio_prefix, $event->last_folio);
    }

    /**
     * Contenido del QR: la dirección de la compra. Lleva el token y no el folio, que se podría adivinar.
     */
    public function qrPng(): ?string
    {
        return $this->status === 'paid' && $this->token ? QrPng::make(route('public-events.result', $this->token)) : null;
    }

    public function addNote(string $note): void
    {
        if (! str_contains((string) $this->notes, $note)) {
            $this->notes = trim($this->notes."\n".$note);
        }
    }
}
