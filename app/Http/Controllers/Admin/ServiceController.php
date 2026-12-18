<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Doctor;
use App\Models\Payment;
use App\Models\Service;
use App\Models\Study;
use App\Services\DeletionService;
use App\Services\ServiceRegistrar;
use App\Support\BranchAccess;
use App\Support\Months;
use App\Support\Toast;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class ServiceController extends Controller
{
    public function __construct(private ServiceRegistrar $registrar) {}

    public function index(Request $request): Response
    {
        $data = $request->validate([
            'search' => ['nullable', 'string', 'max:160'],
            'month' => ['nullable', 'integer', 'between:1,12'],
            'year' => ['nullable', 'integer', 'between:2000,2100'],
            'branch_id' => ['nullable', 'integer'],
        ]);

        $filters = [
            'search' => $data['search'] ?? '',
            'month' => (int) ($data['month'] ?? now()->month),
            'year' => (int) ($data['year'] ?? now()->year),
            'branch_id' => BranchAccess::filterId($request),
        ];

        $services = BranchAccess::scope(Service::query(), $filters['branch_id'])
            ->with(['branch:id,name', 'doctor:id,name,last_name', 'studies:id,name', 'payments:id,name'])
            ->where('year', $filters['year'])
            ->where('month', $filters['month'])
            ->when($filters['search'] !== '', fn ($q) => $q->where('patient', 'like', "%{$filters['search']}%"))
            ->orderByDesc('date')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString()
            ->through(fn (Service $s) => [
                'id' => $s->id,
                'folio' => $s->folio,
                'date' => $s->date?->format('Y-m-d'),
                'hour' => $s->created_at?->format('H:i'),
                'branch' => $s->branch->name,
                'patient' => $s->patient,
                'doctor' => $s->doctor?->full_name ?? 'Sin doctor',
                'studies' => $s->studies->pluck('name'),
                'cost' => $s->cost,
                'print' => $s->print,
                'no_rx' => $s->no_rx,
                'delete_requested' => $s->delete_requested,
            ]);

        return Inertia::render('admin/services/Index', [
            'services' => $services,
            'filters' => $filters,
            'months' => Months::options(),
            'years' => Months::years(),
            'branches' => BranchAccess::branches($request->user()),
        ]);
    }

    public function create(Request $request): Response
    {
        return $this->form($request);
    }

    public function store(Request $request): RedirectResponse
    {
        $service = $this->registrar->create($this->validated($request));
        Toast::success("Servicio registrado con folio {$service->folio}.");

        return to_route('admin.services.index');
    }

    public function edit(Request $request, Service $service): Response
    {
        BranchAccess::ensure($request->user(), $service->branch_id);
        $service->load(['studies', 'payments']);

        return $this->form($request, [
            'id' => $service->id,
            'folio' => $service->folio,
            'date' => $service->date?->format('Y-m-d'),
            'branch_id' => $service->branch_id,
            'rx_prev' => $service->last_rx,
            'patient' => $service->patient,
            'doctor_id' => $service->doctor_id,
            'studies' => $service->studies->pluck('id'),
            'payments' => $service->payments->map(fn ($p) => ['id' => $p->id, 'cost' => $p->pivot->cost]),
            'print' => $service->print,
            'no_rx' => $service->no_rx,
        ]);
    }

    public function update(Request $request, Service $service): RedirectResponse
    {
        BranchAccess::ensure($request->user(), $service->branch_id);
        $this->registrar->update($service, $this->validated($request));
        Toast::success('Servicio actualizado.');

        return to_route('admin.services.index');
    }

    public function destroy(Request $request, Service $service, DeletionService $deletions): RedirectResponse
    {
        BranchAccess::ensure($request->user(), $service->branch_id);
        $deletions->delete($service);
        Toast::success('Servicio eliminado.');

        return back();
    }

    /**
     * Placas RX que le quedan a la sucursal, para el formulario.
     */
    public function rx(Request $request, int $branch): JsonResponse
    {
        BranchAccess::ensure($request->user(), $branch);

        return response()->json(['rx' => $this->registrar->remainingRx($branch)]);
    }

    private function form(Request $request, ?array $service = null): Response
    {
        return Inertia::render('admin/services/Form', [
            'service' => $service,
            'branches' => BranchAccess::branches($request->user()),
            'doctors' => Doctor::query()->orderBy('name')->orderBy('last_name')->get(['id', 'name', 'last_name'])
                ->map(fn (Doctor $d) => ['id' => $d->id, 'name' => $d->full_name]),
            'studies' => Study::query()->orderBy('name')->get(['id', 'name']),
            'payments' => Payment::query()->orderBy('id')->get(['id', 'name']),
            'today' => today()->toDateString(),
        ]);
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'branch_id' => ['required', 'integer', 'exists:branches,id'],
            'rx_prev' => ['nullable', 'integer', 'between:0,1000000'],
            'patient' => ['required', 'string', 'max:160'],
            'doctor_id' => ['nullable', 'integer', 'exists:doctors,id'],
            'studies' => ['required', 'array', 'between:1,4'],
            'studies.*' => ['required', 'integer', 'exists:studies,id'],
            'payments' => ['required', 'array', 'between:1,3'],
            'payments.*.id' => ['required', 'integer', 'distinct', 'exists:payments,id'],
            'payments.*.cost' => ['required', 'numeric', 'between:0,999999.99'],
            'print' => ['required', Rule::in(['Sí', 'No'])],
            'no_rx' => ['nullable', 'required_if:print,Sí', 'integer', 'between:0,1000000'],
        ], [
            'payments.*.id.distinct' => 'No repitas la misma forma de pago.',
            'no_rx.required_if' => 'Indica cuántas placas se imprimieron.',
        ], [
            'branch_id' => 'sucursal',
            'patient' => 'paciente',
            'doctor_id' => 'doctor',
            'studies' => 'estudios',
            'studies.*' => 'estudio',
            'payments' => 'pagos',
            'payments.*.id' => 'forma de pago',
            'payments.*.cost' => 'costo',
            'rx_prev' => 'placas RX',
            'no_rx' => 'número de RX',
            'print' => 'impresa',
        ]);

        BranchAccess::ensure($request->user(), (int) $data['branch_id']);

        return $data;
    }
}
