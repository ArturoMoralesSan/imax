<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Doctor;
use App\Rules\MixedCase;
use App\Support\BranchAccess;
use App\Support\DoctorActivity;
use App\Support\Toast;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DoctorController extends Controller
{
    public function index(Request $request): Response
    {
        $activity = new DoctorActivity($request);

        return Inertia::render('admin/doctors/Index', [
            'doctors' => $activity->query()->paginate(100)->withQueryString()->through(fn (Doctor $d) => [
                ...$d->only(['id', 'name', 'last_name', 'address', 'cp', 'email', 'tel']),
                'count_services' => (int) $d->count_services,
                'last_service' => DoctorActivity::human($d->last_service_date),
                'branch' => $d->branch?->name ?? 'No asignado',
                'can_delete' => BranchAccess::canDeleteDoctor($request->user(), $d),
            ]),
            'filters' => $activity->filters(),
        ]);
    }

    public function create(Request $request): Response
    {
        return $this->form($request);
    }

    public function store(Request $request): RedirectResponse
    {
        Doctor::create([...$this->validated($request), 'branch_id' => $request->user()->branch_id]);
        Toast::success('Se ha agregado un doctor.');

        return to_route('admin.doctors.index');
    }

    public function edit(Request $request, Doctor $doctor): Response
    {
        BranchAccess::ensureDoctor($request->user(), $doctor);

        return $this->form($request, $doctor);
    }

    public function update(Request $request, Doctor $doctor): RedirectResponse
    {
        BranchAccess::ensureDoctor($request->user(), $doctor);
        $data = $this->validated($request);

        // La sucursal que dio de alta al doctor solo se asigna si no tenía.
        if ($doctor->branch_id === null) {
            $data += $request->validate(['branch_id' => ['nullable', 'integer', 'exists:branches,id']]);

            if (! empty($data['branch_id'])) {
                BranchAccess::ensure($request->user(), (int) $data['branch_id']);
            }
        }

        $doctor->update($data);
        Toast::success('Se ha actualizado un doctor.');

        return to_route('admin.doctors.index');
    }

    public function destroy(Request $request, Doctor $doctor): RedirectResponse
    {
        abort_unless(BranchAccess::canDeleteDoctor($request->user(), $doctor), 403, 'Este doctor también es de otra sucursal.');
        $doctor->delete();
        Toast::success('Doctor eliminado. Sus servicios se conservan sin doctor.');

        return back();
    }

    private function form(Request $request, ?Doctor $doctor = null): Response
    {
        return Inertia::render('admin/doctors/Form', [
            'doctor' => $doctor?->only(['id', 'name', 'last_name', 'address', 'cp', 'email', 'tel', 'branch_id']),
            'branches' => BranchAccess::branches($request->user()),
        ]);
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:100', new MixedCase],
            'last_name' => ['required', 'string', 'max:100', new MixedCase],
            'address' => ['required', 'string', 'max:100'],
            'cp' => ['required', 'string', 'max:10'],
            'email' => ['required', 'email', 'max:100'],
            'tel' => ['required', 'string', 'max:12'],
        ], [], [
            'name' => 'nombre',
            'last_name' => 'apellido',
            'address' => 'dirección',
            'cp' => 'código postal',
            'email' => 'correo',
            'tel' => 'teléfono',
        ]);
    }
}
