<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DeleteHistory;
use App\Models\Expense;
use App\Models\Service;
use App\Services\DeletionService;
use App\Support\BranchAccess;
use App\Support\Toast;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Solicitudes para eliminar servicios y gastos.
 */
class DeletionController extends Controller
{
    public function __construct(private DeletionService $deletions) {}

    public function index(Request $request): Response
    {
        $data = $request->validate([
            'status' => ['nullable', Rule::in([DeleteHistory::PENDING, DeleteHistory::APPROVED, DeleteHistory::REJECTED])],
        ]);
        $status = $data['status'] ?? null;
        $user = $request->user();

        return Inertia::render('admin/delete-requests/Index', [
            'requests' => DeleteHistory::query()
                // La tabla guarda el nombre de la sucursal, no su id.
                ->when(! BranchAccess::all($user), fn ($q) => $q->where('branch', $user->branch?->name ?? ''))
                ->when($status, fn ($q) => $q->where('status', $status))
                ->orderByDesc('id')
                ->paginate(20)
                ->withQueryString()
                ->through(fn (DeleteHistory $r) => [
                    ...$r->only(['id', 'record_id', 'name', 'branch', 'type', 'value', 'reason', 'status', 'deleted_by']),
                    'created_at' => $r->created_at?->format('d/m/Y H:i'),
                ]),
            'filters' => ['status' => $status],
        ]);
    }

    public function service(Request $request, Service $service): RedirectResponse
    {
        return $this->request($request, $service);
    }

    public function expense(Request $request, Expense $expense): RedirectResponse
    {
        return $this->request($request, $expense);
    }

    public function approve(DeleteHistory $deletion): RedirectResponse
    {
        $this->deletions->approve($deletion);
        Toast::success("Se eliminó el {$deletion->type} de {$deletion->name}.");

        return back();
    }

    public function reject(DeleteHistory $deletion): RedirectResponse
    {
        $this->deletions->reject($deletion);
        Toast::success('Solicitud rechazada. El registro se conserva.');

        return back();
    }

    private function request(Request $request, Service|Expense $record): RedirectResponse
    {
        BranchAccess::ensure($request->user(), $record->branch_id);
        $data = $request->validate(
            ['reason' => ['required', 'string', 'max:1000']],
            [],
            ['reason' => 'motivo'],
        );

        $this->deletions->request($record, $data['reason'], $request->user());
        Toast::success('Solicitud enviada. El administrador debe autorizarla.');

        return back();
    }
}
