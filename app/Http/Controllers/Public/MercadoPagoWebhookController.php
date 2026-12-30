<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Services\MercadoPago;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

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

        if ($request->input('type') === 'payment' && is_scalar($id) && ctype_digit((string) $id) && $mercadoPago->enabled()) {
            // Si la consulta falla responde 500 y Mercado Pago vuelve a avisar.
            $mercadoPago->sync((string) $id);
        }

        return response()->noContent(200);
    }
}
