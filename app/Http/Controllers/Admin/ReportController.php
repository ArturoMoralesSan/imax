<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\DailyClosure;
use App\Models\Doctor;
use App\Models\Expense;
use App\Models\RaceRegistration;
use App\Models\Service;
use App\Models\TypeExpense;
use App\Support\BranchAccess;
use App\Support\DoctorActivity;
use App\Support\Period;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use Luecano\NumeroALetras\NumeroALetras;

/**
 * Reportes PDF y nota de venta, con los mismos formatos del sistema anterior.
 */
class ReportController extends Controller
{
    /** Ingresos y gastos de una sucursal. */
    public function branch(Request $request, Branch $branch): Response
    {
        BranchAccess::ensure($request->user(), $branch->id);
        $period = Period::fromRequest($request);

        $services = $branch->services()
            ->with(['studies:id,name', 'payments:id,name,key_name'])
            ->whereBetween('date', $period->range())
            ->orderBy('date')
            ->orderBy('id')
            ->get();

        $payments = $services->flatMap(fn (Service $s) => $s->payments);
        $sumByName = fn (Collection $items) => $items->groupBy('name')->map(fn ($group) => $group->sum('pivot.cost'));

        return $this->pdf('pdf.index', [
            'services' => $services,
            'expenses' => $this->expensesOf($branch, $period),
            'servicesPerPayments' => $sumByName($payments),
            // Lo que no es efectivo no forma parte del dinero a entregar.
            'serviceswithinCash' => $sumByName($payments->where('key_name', '!=', 'efectivo')),
            ...$period->forPdf(),
        ], 'reporte-ingresos-sucursal.pdf');
    }

    /** Gastos de una sucursal. */
    public function branchExpenses(Request $request, Branch $branch): Response
    {
        BranchAccess::ensure($request->user(), $branch->id);
        $period = Period::fromRequest($request);

        return $this->pdf('pdf.indexExpenses', [
            'expenses' => $this->expensesOf($branch, $period),
            ...$period->forPdf(),
        ], 'reporte-gastos-sucursal.pdf');
    }

    /** Un tipo de gasto, agrupado por sucursal. */
    public function typeExpense(Request $request, TypeExpense $type): Response
    {
        $period = Period::fromRequest($request, daysBack: 5);

        $expenses = BranchAccess::scope(Expense::query(), BranchAccess::filterId($request))
            ->with(['typeExpense', 'branch'])
            ->where('type_expense_id', $type->id)
            ->whereBetween('date', $period->range())
            ->orderBy('date')
            ->get();

        return $this->pdf('pdf.indexGastos', [
            'groupedExpenses' => $expenses->groupBy('branch.name'),
            ...$period->forPdf(),
        ], 'reporte-gastos-recurrentes.pdf');
    }

    /** Listado de doctores con los filtros de la pantalla. */
    public function doctors(Request $request): Response
    {
        $activity = new DoctorActivity($request);
        $doctors = $activity->query()->get()->each(function (Doctor $d) {
            $d->services_total = (int) $d->count_services;
            $d->last_service_human = DoctorActivity::human($d->last_service_date);
        });
        [$with, $without] = $doctors->partition(fn (Doctor $d) => $d->services_total > 0);

        return $this->pdf('pdf.exportdoctors', [
            'withServices' => $with,
            'withoutServices' => $without,
            'search' => $activity->search,
            'sort_by' => $activity->sort,
            'sort_dir' => $activity->dir,
            ...$this->dates($activity->period),
        ], 'reporte_doctores.pdf');
    }

    /** Historial de un doctor (todo, o el periodo elegido). */
    public function doctor(Request $request, Doctor $doctor): Response
    {
        BranchAccess::ensureDoctor($request->user(), $doctor);
        $period = Period::optional($request);

        return $this->pdf('pdf.doctorservice', [
            ...$this->doctorData($doctor, $period, BranchAccess::filterId($request)),
            ...$this->dates($period),
        ], 'reporte-doctor.pdf');
    }

    /** Servicios de un doctor en el periodo del panel, global o de una sucursal. */
    public function doctorPeriod(Request $request, Doctor $doctor): Response
    {
        BranchAccess::ensureDoctor($request->user(), $doctor);
        $period = Period::fromRequest($request);
        $branchId = BranchAccess::filterId($request);

        return $this->pdf('pdf.doctorservices', [
            ...$this->doctorData($doctor, $period, $branchId),
            'branchName' => $branchId ? Branch::query()->whereKey($branchId)->value('name') : null,
            ...$period->forPdf(),
        ], 'reporte-doctor.pdf');
    }

    /** Participantes de carrera de una sucursal. */
    public function registrations(Request $request, Branch $branch): Response
    {
        BranchAccess::ensure($request->user(), $branch->id);

        return $this->pdf('pdf.race', [
            'registers' => RaceRegistration::query()->where('branch_id', $branch->id)->orderBy('id')->get(),
        ], 'reporte-carrera-sucursal.pdf');
    }

    /** Corte general de un día. */
    public function closures(Request $request, string $date): Response
    {
        $closures = BranchAccess::scope(DailyClosure::query(), BranchAccess::filterId($request))
            ->with('branch')
            ->whereDate('date', $date)
            ->orderBy('branch_id')
            ->get();
        abort_if($closures->isEmpty(), 404);

        return $this->pdf('pdf.daily-closures', ['closures' => $closures, 'date' => $date], "cierre-{$date}.pdf");
    }

    /** Nota de venta en ticket térmico de 80 mm. */
    public function note(Request $request, Service $service): View
    {
        BranchAccess::ensure($request->user(), $service->branch_id);

        $service->load(['branch:id,name', 'doctor:id,name,last_name', 'studies:id,name', 'payments:id,name']);

        $formatter = new NumeroALetras;
        $formatter->conector = 'Y';

        return view('notes.ticket', [
            'service' => $service,
            'appName' => config('app.name'),
            // El servicio no guarda quién lo capturó: vendedor es quien imprime la nota.
            'seller' => $request->user()->name,
            'letter' => $formatter->toMoney($service->cost, 2, 'pesos', 'centavos'),
        ]);
    }

    private function expensesOf(Branch $branch, Period $period): Collection
    {
        return $branch->expenses()->with('typeExpense')->whereBetween('date', $period->range())->orderBy('date')->get();
    }

    private function dates(?Period $period): array
    {
        return $period?->forPdf() ?? ['start_date' => null, 'end_date' => null];
    }

    private function doctorData(Doctor $doctor, ?Period $period, ?int $branchId): array
    {
        $services = BranchAccess::scope(Service::query(), $branchId)
            ->with(['studies:id,name', 'branch:id,name'])
            ->where('doctor_id', $doctor->id)
            ->when($period, fn ($q) => $q->whereBetween('date', $period->range()))
            ->orderBy('id')
            ->get();

        // Un renglón por estudio.
        $patients = $services->toBase()->flatMap(fn (Service $s) => $s->studies->toBase()->map(fn ($study) => [
            'patient_name' => $s->patient,
            'study_name' => $study->name,
            'branch_name' => $s->branch->name,
        ]));
        $last = $services->sortByDesc('date')->first();

        return [
            'doctorName' => $doctor->full_name,
            'totalServices' => $services->count(),
            'patients' => $patients,
            'studiesCount' => $patients->groupBy('study_name')
                ->map(fn ($group, $name) => ['study_name' => $name, 'count' => $group->count()])
                ->sortByDesc('count')
                ->values(),
            'branchesCount' => $patients->groupBy('branch_name')
                ->map(fn ($group, $name) => ['branch_name' => $name, 'count' => $group->unique('patient_name')->count()])
                ->values(),
            'lastPatientDate' => $last?->date?->format('d/m/Y') ?? 'N/A',
            'lastPatientBranch' => $last?->branch->name ?? 'N/A',
        ];
    }

    private function pdf(string $view, array $data, string $filename): Response
    {
        // Los reportes de periodos largos tienen miles de renglones.
        ini_set('memory_limit', '1024M');
        set_time_limit(300);

        return Pdf::loadView($view, $data)->setPaper('letter', 'portrait')->stream($filename);
    }
}
