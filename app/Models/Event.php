<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\File;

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
