<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Services\DailyCloseService;
use Illuminate\Http\Response;

/**
 * Cierre automático del día: lo llama el cron del servidor.
 */
class AutoCloseController extends Controller
{
    public function __invoke(string $token, DailyCloseService $service): Response
    {
        $expected = (string) config('imax.auto_close_token');
        abort_unless($expected !== '' && hash_equals($expected, $token), 403);

        if (now()->hour < config('imax.auto_close_hour')) {
            return response('Aún no es hora de cierre');
        }

        if (! Branch::query()->where('ending', 1)->exists()) {
            return response('No hay sucursales para cerrar');
        }

        $service->close(today());

        return response('Cierre automático ejecutado correctamente');
    }
}
