<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DeleteHistory;
use App\Support\BranchAccess;
use App\Support\DoctorActivity;
use App\Support\Period;
use Carbon\CarbonPeriod;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Panel: el administrador ve todas las sucursales; una sucursal ve solo lo suyo,
 * con un resumen sencillo (totales, formas de pago y sus reportes).
 */
class DashboardController extends Controller
{
    private Period $period;

    private ?int $branchId;

    public function index(Request $request): Response
    {
        $user = $request->user();

        // Usuarios sin acceso a servicios (por ejemplo, el de sorteos): solo la bienvenida.
        if (! $user->can('services.view')) {
            return Inertia::render('admin/Welcome');
        }

        $this->period = Period::fromRequest($request);
        $this->branchId = BranchAccess::filterId($request);
        $all = BranchAccess::all($user);

        return Inertia::render('admin/Dashboard', [
            'filters' => [...$this->period->toArray(), 'branch_id' => $all ? $this->branchId : null],
            'hasBranch' => $all || $user->branch_id !== null,
            'canAllBranches' => $all,
            'branches' => BranchAccess::branches($user),
            'totals' => $this->totals($this->period),
            'today' => $all ? $this->totals(new Period(today()->toDateString(), today()->toDateString())) : null,
            'chart' => $all ? $this->perDay() : [],
            'byPayment' => $this->byPayment(),
            'studies' => $all ? $this->studies() : [],
            'perBranch' => $all ? $this->perBranch() : [],
            'expensesByType' => $all ? $this->expensesByType() : [],
            'topDoctors' => $all ? $this->topDoctors() : [],
            'topDoctorsByBranch' => $all ? $this->topDoctorsByBranch() : [],
            'inactiveDoctors' => $all ? $this->inactiveDoctors() : [],
            'pendingDeletions' => $user->can('delete-requests.approve')
                ? DeleteHistory::query()->where('status', DeleteHistory::PENDING)->count()
                : 0,
        ]);
    }

    private function services(?Period $period = null): Builder
    {
        return DB::table('services')
            ->whereBetween('services.date', ($period ?? $this->period)->range())
            ->when($this->branchId !== null, fn ($q) => $q->where('services.branch_id', $this->branchId));
    }

    private function paid(?Period $period = null): Builder
    {
        return $this->services($period)->join('payment_service', 'services.id', '=', 'payment_service.service_id');
    }

    private function expenses(?Period $period = null): Builder
    {
        return DB::table('expenses')
            ->whereBetween('expenses.date', ($period ?? $this->period)->range())
            ->when($this->branchId !== null, fn ($q) => $q->where('expenses.branch_id', $this->branchId));
    }

    private function totals(Period $period): array
    {
        $income = (float) $this->paid($period)->sum('payment_service.cost');
        $expenses = (float) $this->expenses($period)->sum('amount');

        return [
            'services' => $this->services($period)->count(),
            'income' => $income,
            'expenses' => $expenses,
            'net' => $income - $expenses,
        ];
    }

    /**
     * Ingresos por día. Los días sin servicios aparecen en cero, salvo en periodos muy largos.
     * Con un solo día elegido se muestran los 15 que terminan en él, para que haya con qué comparar.
     */
    private function perDay(): array
    {
        $period = $this->period->from === $this->period->to
            ? new Period(Date::parse($this->period->to)->subDays(14)->toDateString(), $this->period->to)
            : $this->period;
        $rows = $this->services($period)
            ->leftJoin('payment_service', 'services.id', '=', 'payment_service.service_id')
            ->groupBy('services.date')
            ->orderBy('services.date')
            ->selectRaw('services.date, COUNT(DISTINCT services.id) as services, COALESCE(SUM(payment_service.cost), 0) as total')
            ->get()
            ->keyBy(fn ($r) => substr((string) $r->date, 0, 10));

        $days = CarbonPeriod::create($period->from, $period->to);
        $keys = $days->count() <= 92 ? collect($days)->map->toDateString() : $rows->keys();

        return $keys->map(fn (string $day) => [
            'label' => Date::parse($day)->translatedFormat('d M'),
            'services' => (int) ($rows[$day]->services ?? 0),
            'total' => (float) ($rows[$day]->total ?? 0),
        ])->values()->all();
    }

    private function byPayment(): array
    {
        return $this->paid()
            ->join('payments', 'payments.id', '=', 'payment_service.payment_id')
            ->groupBy('payments.id', 'payments.name', 'payments.key_name')
            ->selectRaw('payments.name, payments.key_name as code, COUNT(*) as count, SUM(payment_service.cost) as total')
            ->orderByDesc('total')
            ->get()
            ->map(fn ($r) => ['name' => $r->name, 'code' => $r->code, 'count' => (int) $r->count, 'total' => (float) $r->total])
            ->all();
    }

    private function studies(): array
    {
        return $this->services()
            ->join('service_study', 'service_study.service_id', '=', 'services.id')
            ->join('studies', 'studies.id', '=', 'service_study.study_id')
            ->groupBy('studies.id', 'studies.name')
            ->selectRaw('studies.id, studies.name, COUNT(*) as count')
            ->orderByDesc('count')
            ->get()
            ->all();
    }

    private function perBranch(): array
    {
        $income = $this->services()
            ->leftJoin('payment_service', 'services.id', '=', 'payment_service.service_id')
            ->groupBy('services.branch_id')
            ->selectRaw('services.branch_id, COUNT(DISTINCT services.id) as services, COALESCE(SUM(payment_service.cost), 0) as income')
            ->get()
            ->keyBy('branch_id');
        $expenses = $this->expenses()->groupBy('branch_id')->selectRaw('branch_id, SUM(amount) as total')->pluck('total', 'branch_id');

        return DB::table('branches')
            ->when($this->branchId !== null, fn ($q) => $q->where('id', $this->branchId))
            ->orderBy('id')
            ->get(['id', 'name'])
            ->map(fn ($b) => [
                'id' => $b->id,
                'name' => $b->name,
                'services' => (int) ($income[$b->id]->services ?? 0),
                'income' => (float) ($income[$b->id]->income ?? 0),
                'expenses' => (float) ($expenses[$b->id] ?? 0),
            ])
            ->all();
    }

    private function expensesByType(): array
    {
        return $this->expenses()
            ->join('type_expenses', 'type_expenses.id', '=', 'expenses.type_expense_id')
            ->groupBy('type_expenses.id', 'type_expenses.name')
            ->selectRaw('type_expenses.id, type_expenses.name, SUM(expenses.amount) as total')
            ->orderByDesc('total')
            ->get()
            ->map(fn ($r) => ['id' => $r->id, 'name' => $r->name, 'total' => (float) $r->total])
            ->all();
    }

    private function withDoctor(): Builder
    {
        return $this->services()
            ->join('doctors', 'doctors.id', '=', 'services.doctor_id')
            ->orderByDesc('services')
            ->orderBy('doctors.id');
    }

    private function topDoctors(): array
    {
        return $this->withDoctor()
            ->groupBy('doctors.id', 'doctors.name', 'doctors.last_name')
            ->selectRaw('doctors.id, doctors.name, doctors.last_name, COUNT(services.id) as services')
            ->limit(30)
            ->get()
            ->map($this->doctorRow(...))
            ->all();
    }

    private function topDoctorsByBranch(): array
    {
        return $this->withDoctor()
            ->join('branches', 'branches.id', '=', 'services.branch_id')
            ->groupBy('branches.id', 'branches.name', 'doctors.id', 'doctors.name', 'doctors.last_name')
            ->selectRaw('branches.id as branch_id, branches.name as branch, doctors.id, doctors.name, doctors.last_name, COUNT(services.id) as services')
            ->get()
            ->groupBy('branch_id')
            ->sortKeys()
            ->map(fn ($rows, $id) => [
                'id' => $id,
                'name' => $rows->first()->branch,
                'doctors' => $rows->map($this->doctorRow(...))->values(),
            ])
            ->values()
            ->all();
    }

    private function doctorRow(object $row): array
    {
        return ['id' => $row->id, 'name' => trim("{$row->name} {$row->last_name}"), 'services' => (int) $row->services];
    }

    /**
     * Los 60 doctores con más tiempo sin enviar pacientes (primero los que nunca han enviado).
     */
    private function inactiveDoctors(): array
    {
        return DB::table('doctors')
            ->leftJoin('services', 'doctors.id', '=', 'services.doctor_id')
            ->groupBy('doctors.id', 'doctors.name', 'doctors.last_name')
            ->selectRaw('doctors.id, doctors.name, doctors.last_name, MAX(services.date) as last_date')
            ->orderByRaw('CASE WHEN MAX(services.date) IS NULL THEN 0 ELSE 1 END')
            ->orderBy('last_date')
            ->orderBy('doctors.id')
            ->limit(60)
            ->get()
            ->map(fn ($d) => [
                'id' => $d->id,
                'name' => trim("{$d->name} {$d->last_name}"),
                'last_service' => DoctorActivity::human($d->last_date),
            ])
            ->all();
    }
}
