<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\File;

/**
 * Partner de un evento: su logo y el enlace a su sitio.
 */
class EventPartner extends Model
{
    protected $fillable = ['name', 'url', 'logo'];

    /**
     * Ruta en disco del logo, si existe. Se guarda junto a los carteles.
     */
    public function logoFile(): ?string
    {
        $path = config('imax.events_path').DIRECTORY_SEPARATOR.$this->logo;

        return $this->logo && File::isFile($path) ? $path : null;
    }

    public function logoUrl(string $route = 'admin.events.partners.logo'): string
    {
        return route($route, ['event' => $this->event_id, 'partner' => $this->id, 'v' => md5($this->logo)], false);
    }
}
