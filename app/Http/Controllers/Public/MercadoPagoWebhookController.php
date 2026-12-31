<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Services\MercadoPago;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;

/**
 * Aviso de Mercado Pago. Del aviso solo se usa el número de pago; el estado y el
 * monto se consultan con ellos, así que un aviso falso no puede marcar nada como pagado.
 */
class MercadoPagoWebhookController extends Controller
{
    public function __invoke(Request $request, MercadoPago $mercadoPago): Response
    {
        // PHP convierte "data.id" de la URL en "data_id".
        $id = $request->input('data.id') ?? $request->query('data_id');

        if (! $this->signed($request)) {
            Log::warning('Aviso de Mercado Pago con firma inválida', ['id' => is_scalar($id) ? (string) $id : null]);

            abort(401);
        }

        if ($request->input('type') === 'payment' && is_scalar($id) && ctype_digit((string) $id) && $mercadoPago->enabled()) {
            // Si la consulta falla responde 500 y Mercado Pago vuelve a avisar.
            $mercadoPago->sync((string) $id);
        }

        return response()->noContent(200);
    }

    /**
     * Firma de Mercado Pago: x-signature trae "ts=...,v1=..." calculado con la clave secreta.
     */
    private function signed(Request $request): bool
    {
        $secret = trim((string) config('services.mercadopago.webhook_secret'));

        if ($secret === '') {
            return true;
        }

        preg_match('/(?:^|,)\s*ts=([^,\s]+)/', (string) $request->header('x-signature'), $ts);
        preg_match('/(?:^|,)\s*v1=([^,\s]+)/', (string) $request->header('x-signature'), $v1);

        if (! $ts || ! $v1) {
            return false;
        }

        // Se firma el número que viene en la URL; lo que el aviso no trae se omite.
        $id = $request->query('data_id') ?? $request->input('data.id');
        $manifest = (is_scalar($id) ? 'id:'.strtolower((string) $id).';' : '')
            .($request->hasHeader('x-request-id') ? "request-id:{$request->header('x-request-id')};" : '')
            ."ts:{$ts[1]};";

        return hash_equals(hash_hmac('sha256', $manifest, $secret), $v1[1]);
    }
}
