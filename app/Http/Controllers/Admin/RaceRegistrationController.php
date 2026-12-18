<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Race;
use App\Models\RaceRegistration;
use App\Rules\MixedCase;
use App\Support\BranchAccess;
use App\Support\Toast;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Participantes de las carreras.
 */
class RaceRegistrationController extends Controller
{
    public function index(Request $request): Response
    {
        $branchId = BranchAccess::filterId($request);

        return Inertia::render('admin/registrations/Index', [
            'registers' => BranchAccess::scope(RaceRegistration::query(), $branchId)
                ->with(['race:id,name', 'branch:id,name'])
                ->orderByDesc('created_at')
                ->orderByDesc('id')
                ->paginate(20)
                ->withQueryString()
                ->through(fn (RaceRegistration $r) => [
                    ...$r->only(['id', 'name', 'age', 'sex', 'size', 'cellphone', 'type', 'cost']),
                    'race' => $r->race?->name,
                    'branch' => $r->branch?->name,
                    'created_at' => $r->created_at?->format('d/m/Y'),
                ]),
            'filters' => ['branch_id' => $branchId],
            'branches' => BranchAccess::branches($request->user()),
        ]);
    }

    public function stats(Request $request): Response
    {
        $registers = BranchAccess::scope(RaceRegistration::query(), BranchAccess::filterId($request))
            ->with('branch:id,name')
            ->get();

        $count = fn (string $column, array $labels = []) => $registers
            ->groupBy($column)
            ->map(fn ($group, $key) => ['name' => $labels[$key] ?? ($key ?: 'Sin dato'), 'total' => $group->count()])
            ->sortByDesc('total')
            ->values();

        return Inertia::render('admin/registrations/Stats', [
            'count' => $registers->count(),
            'amount' => (float) $registers->sum('cost'),
            'byType' => $count('type', RaceRegistration::TYPES),
            'bySize' => $count('size'),
            'bySex' => $count('sex', RaceRegistration::SEXES),
            'byBranch' => $registers->groupBy('branch_id')->map(fn ($group, $id) => [
                'id' => $id,
                'name' => $group->first()->branch?->name ?? 'Sin sucursal',
                'count' => $group->count(),
                'amount' => (float) $group->sum('cost'),
            ])->values(),
        ]);
    }

    public function create(Request $request): Response
    {
        return $this->form($request);
    }

    public function store(Request $request): RedirectResponse
    {
        RaceRegistration::create($this->validated($request));
        Toast::success('Se ha agregado un participante.');

        return to_route('admin.registrations.index');
    }

    public function edit(Request $request, RaceRegistration $registration): Response
    {
        BranchAccess::ensure($request->user(), $registration->branch_id);

        return $this->form($request, $registration);
    }

    public function update(Request $request, RaceRegistration $registration): RedirectResponse
    {
        BranchAccess::ensure($request->user(), $registration->branch_id);
        $registration->update($this->validated($request));
        Toast::success('Se ha actualizado un participante.');

        return to_route('admin.registrations.index');
    }

    public function destroy(Request $request, RaceRegistration $registration): RedirectResponse
    {
        BranchAccess::ensure($request->user(), $registration->branch_id);
        $registration->delete();
        Toast::success('Participante eliminado.');

        return back();
    }

    private function form(Request $request, ?RaceRegistration $registration = null): Response
    {
        return Inertia::render('admin/registrations/Form', [
            'registration' => $registration?->only(['id', 'race_id', 'branch_id', 'name', 'age', 'sex', 'size', 'cellphone', 'type', 'cost']),
            'races' => Race::query()->orderByDesc('id')->get(['id', 'name']),
            'branches' => BranchAccess::branches($request->user()),
            'sexes' => RaceRegistration::SEXES,
            'sizes' => RaceRegistration::SIZES,
            'types' => RaceRegistration::TYPES,
        ]);
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'race_id' => ['required', 'integer', 'exists:races,id'],
            'branch_id' => ['required', 'integer', 'exists:branches,id'],
            'name' => ['required', 'string', 'max:100', new MixedCase],
            'age' => ['nullable', 'integer', 'between:1,120'],
            'sex' => ['required', Rule::in(array_keys(RaceRegistration::SEXES))],
            'size' => ['required', Rule::in(RaceRegistration::SIZES)],
            'cellphone' => ['nullable', 'string', 'max:20'],
            'type' => ['required', Rule::in(array_keys(RaceRegistration::TYPES))],
            'cost' => ['required', 'integer', 'between:0,1000000'],
        ], [], [
            'race_id' => 'carrera',
            'branch_id' => 'sucursal',
            'name' => 'nombre',
            'age' => 'edad',
            'sex' => 'sexo',
            'size' => 'talla',
            'cellphone' => 'celular',
            'type' => 'tipo de carrera',
            'cost' => 'costo',
        ]);

        BranchAccess::ensure($request->user(), (int) $data['branch_id']);

        return $data;
    }
}
