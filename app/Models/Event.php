<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class Event extends Model
{
    protected $fillable = ['name', 'description', 'location', 'starts_at', 'ends_at', 'price', 'capacity', 'image', 'image_mobile', 'is_public'];

    protected function casts(): array
    {
        return ['starts_at' => 'datetime', 'ends_at' => 'datetime', 'price' => 'float', 'capacity' => 'integer', 'is_public' => 'boolean'];
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(EventTask::class)->orderBy('id');
    }

    public function attendees(): HasMany
    {
        return $this->hasMany(EventAttendee::class)->orderBy('name')->orderBy('id');
    }

    public function phases(): HasMany
    {
        return $this->hasMany(EventPhase::class)->orderBy('starts_at')->orderBy('id');
    }

    public function partners(): HasMany
    {
        return $this->hasMany(EventPartner::class)->orderBy('id');
    }

    /**
     * Iniciales del nombre para los folios: "Congreso de Ortodoncia 2027" es CO.
     * Si otro evento ya las usa, llevan un número: CO2.
     */
    public function newFolioPrefix(): string
    {
        // Solo cuentan las palabras: ni años ni conectores.
        preg_match_all('/[A-Z][A-Z0-9]*/', Str::upper(Str::ascii($this->name)), $match);
        $skip = ['A', 'AL', 'CON', 'DE', 'DEL', 'E', 'EL', 'EN', 'LA', 'LAS', 'LOS', 'O', 'PARA', 'POR', 'Y'];
        $words = array_values(array_diff($match[0], $skip));

        $initials = match (count($words)) {
            0 => 'E',
            // Con una sola palabra, una letra diría muy poco: "Congreso" es CON.
            1 => substr($words[0], 0, 3),
            default => implode('', array_map(fn (string $w) => $w[0], array_slice($words, 0, 5))),
        };

        $prefix = $initials;

        // EV era el inicio de los folios anteriores (EV-00001).
        for ($n = 2; $prefix === 'EV' || static::query()->where('folio_prefix', $prefix)->exists(); $n++) {
            $prefix = $initials.$n;
        }

        return $prefix;
    }

    /**
     * Momento de venta vigente. Si dos coinciden, aplica el que empezó después.
     */
    public function currentPhase(): ?EventPhase
    {
        return $this->phases->last(fn (EventPhase $p) => $p->starts_at->isPast() && ! $p->hasEnded());
    }

    /**
     * Precio de hoy: el del momento de venta vigente o, si no hay, el del evento.
     */
    public function currentPrice(): float
    {
        return $this->currentPhase()->price ?? (float) $this->price;
    }

    /**
     * Lugares libres; null = sin límite. Pagados y pendientes apartan lugar.
     */
    public function available(?EventAttendee $except = null): ?int
    {
        if ($this->capacity === null) {
            return null;
        }

        $occupied = EventAttendee::query()
            ->where('event_id', $this->id)
            ->whereIn('status', ['paid', 'pending'])
            ->when($except, fn ($q) => $q->whereKeyNot($except->id))
            ->count();

        return max(0, $this->capacity - $occupied);
    }

    /**
     * Ya terminó: sigue en la página pública como concluido, sin venta.
     */
    public function hasEnded(): bool
    {
        return ($this->ends_at ?? $this->starts_at)->isPast();
    }

    /**
     * Publicado y sin terminar: admite registros y pagos.
     */
    public function isListed(): bool
    {
        return $this->is_public && ! $this->hasEnded();
    }

    /**
     * Ruta en disco del cartel (o de su versión vertical), si existe.
     *
     * @param  'image'|'image_mobile'  $field
     */
    public function imageFile(string $field = 'image'): ?string
    {
        $path = config('imax.events_path').DIRECTORY_SEPARATOR.$this->{$field};

        return $this->{$field} && File::isFile($path) ? $path : null;
    }

    public function longDate(): string
    {
        return $this->starts_at->locale('es')->isoFormat('dddd D [de] MMMM [de] YYYY, hh:mm A');
    }

    /**
     * La imagen se entrega por una ruta del panel: el servidor no permite storage:link.
     */
    public function imageUrl(string $field = 'image', string $route = 'admin.events.image'): ?string
    {
        return $this->{$field}
            ? route($route, ['event' => $this->id, 'field' => $field === 'image' ? null : $field, 'v' => md5($this->{$field})], false)
            : null;
    }
}
