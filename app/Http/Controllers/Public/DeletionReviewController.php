<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\DeleteHistory;
use App\Services\DeletionService;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Botón "Autorizar" del correo: con un clic elimina el registro y muestra el resultado.
 */
class DeletionReviewController extends Controller
{
    public function __invoke(Request $request, DeleteHistory $deletion, DeletionService $deletions): Response
    {
        // Laravel atiende HEAD con esta misma ruta: una comprobación del enlace no autoriza.
        if ($request->isMethod('GET') && $deletion->status === DeleteHistory::PENDING) {
            try {
                $deletions->approve($deletion);
            } catch (ValidationException) {
                // Otra persona la atendió al mismo tiempo: se muestra cómo quedó.
                $deletion->refresh();
            }
        }

        return Inertia::render('public/DeletionReview', [
            'deletion' => $deletion->only(['record_id', 'name', 'branch', 'type', 'value', 'reason', 'status', 'deleted_by']),
        ]);
    }
}
