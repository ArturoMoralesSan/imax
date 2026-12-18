<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Support\BranchAccess;
use App\Support\Months;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class StatisticsController extends Controller
{
    public function services(Request $request): Response
    {
        $filters = $this->filters($request);

        // Parte de los pagos: así el filtro por forma de pago suma solo lo pagado con ella.
        $query = DB::table('payment_service')
            ->join('services', 'services.id', '=', 'payment_service.service_id')
            ->join('branches', 'branches.id', '=', 'services.branch_id')
            ->join('payments', 'payments.id', '=', 'payment_service.payment_id')
            ->when($filters['payment_id'], fn ($q, $id) => $q->where('payments.id', $id));
        $this->apply($query, 'services', $filters);

        return Inertia::render('admin/statistics/Index', [
            ...$this->shared($request, $filters),
            'kind' => 'services',
            'payments' => Payment::query()->orderBy('id')->get(['id', 'name']),
            'total' => (float) (clone $query)->sum('payment_service.cost'),
            'count' => (clone $query)->distinct()->count('services.id'),
            'byBranch' => $this->group($query, 'branches', 'payment_service.cost'),
            'byConcept' => $this->group($query, 'payments', 'payment_service.cost'),
        ]);
    }

    public function expenses(Request $request): Response
    {
        $filters = $this->filters($request);

        $query = DB::table('expenses')
            ->join('branches', 'branches.id', '=', 'expenses.branch_id')
            ->join('type_expenses', 'type_expenses.id', '=', 'expenses.type_expense_id');
        $this->apply($query, 'expenses', $filters);

        return Inertia::render('admin/statistics/Index', [
            ...$this->shared($request, $filters),
            'kind' => 'expenses',
            'payments' => [],
            'total' => (float) (clone $query)->sum('expenses.amount'),
            'count' => (clone $query)->count(),
            'byBranch' => $this->group($query, 'branches', 'expenses.amount'),
            'byConcept' => $this->group($query, 'type_expenses', 'expenses.amount'),
        ]);
    }

    private function filters(Request $request): array
    {
        $data = $request->validate([
            'date' => ['nullable', 'date_format:Y-m-d'],
            'month' => ['nullable', 'integer', 'between:1,12'],
            'year' => ['nullable', 'integer', 'between:2000,2100'],
            'payment_id' => ['nullable', 'integer'],
            'branch_id' => ['nullable', 'integer'],
        ]);
        $int = fn (string $key) => isset($data[$key]) ? (int) $data[$key] : null;

        return [
            'date' => $data['date'] ?? null,
            'month' => $int('month'),
            'year' => $int('year'),
            'payment_id' => $int('payment_id'),
            'branch_id' => BranchAccess::filterId($request),
        ];
    }

    private function apply(Builder $query, string $table, array $filters): void
    {
        // branch_id 0 = usuario sin sucursal: no ve nada.
        foreach (['date', 'month', 'year', 'branch_id'] as $column) {
            if ($filters[$column] !== null) {
                $query->where("{$table}.{$column}", $filters[$column]);
            }
        }
    }

    private function group(Builder $query, string $table, string $amount): array
    {
        return (clone $query)
            ->groupBy("{$table}.id", "{$table}.name")
            ->selectRaw("{$table}.id, {$table}.name, SUM({$amount}) as total")
            ->orderByDesc('total')
            ->get()
            ->map(fn ($row) => ['id' => $row->id, 'name' => $row->name, 'total' => (float) $row->total])
            ->all();
    }

    private function shared(Request $request, array $filters): array
    {
        return [
            'filters' => $filters,
            'months' => Months::options(),
            'years' => Months::years(),
            'branches' => BranchAccess::branches($request->user()),
        ];
    }
}
