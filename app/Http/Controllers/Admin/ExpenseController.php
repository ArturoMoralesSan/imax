<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Expense;
use App\Models\TypeExpense;
use App\Services\DeletionService;
use App\Support\BranchAccess;
use App\Support\Period;
use App\Support\Toast;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ExpenseController extends Controller
{
    public function index(Request $request): Response
    {
        $period = Period::optional($request);
        $data = $request->validate([
            'type_expense_id' => ['nullable', 'integer'],
            'branch_id' => ['nullable', 'integer'],
        ]);
        $branchId = BranchAccess::filterId($request);
        $typeId = isset($data['type_expense_id']) ? (int) $data['type_expense_id'] : null;

        $query = BranchAccess::scope(Expense::query(), $branchId)
            ->when($period, fn ($q) => $q->whereBetween('date', $period->range()))
            ->when($typeId, fn ($q) => $q->where('type_expense_id', $typeId));

        return Inertia::render('admin/expenses/Index', [
            'total' => (float) (clone $query)->sum('amount'),
            'expenses' => $query
                ->with(['branch:id,name', 'typeExpense:id,name'])
                ->orderByDesc('id')
                ->paginate(10)
                ->withQueryString()
                ->through(fn (Expense $e) => [
                    'id' => $e->id,
                    'date' => $e->date?->format('Y-m-d'),
                    'branch' => $e->branch->name,
                    'type' => $e->typeExpense->name,
                    'person_name' => $e->person_name,
                    'amount' => $e->amount,
                    'delete_requested' => $e->delete_requested,
                ]),
            'filters' => [
                'branch_id' => $branchId,
                'type_expense_id' => $typeId,
                'from' => $period?->from,
                'to' => $period?->to,
            ],
            'types' => TypeExpense::query()->orderBy('name')->get(['id', 'name']),
            'branches' => BranchAccess::branches($request->user()),
        ]);
    }

    public function create(Request $request): Response
    {
        return $this->form($request);
    }

    public function store(Request $request): RedirectResponse
    {
        Expense::create([...$this->validated($request), 'date' => today()]);
        Toast::success('Gasto registrado.');

        return to_route('admin.expenses.index');
    }

    public function edit(Request $request, Expense $expense): Response
    {
        BranchAccess::ensure($request->user(), $expense->branch_id);

        return $this->form($request, [
            ...$expense->only(['id', 'branch_id', 'type_expense_id', 'person_name', 'amount']),
            'date' => $expense->date?->format('Y-m-d'),
        ]);
    }

    public function update(Request $request, Expense $expense): RedirectResponse
    {
        BranchAccess::ensure($request->user(), $expense->branch_id);
        $expense->update($this->validated($request));
        Toast::success('Gasto actualizado.');

        return to_route('admin.expenses.index');
    }

    public function destroy(Request $request, Expense $expense, DeletionService $deletions): RedirectResponse
    {
        BranchAccess::ensure($request->user(), $expense->branch_id);
        $deletions->delete($expense);
        Toast::success('Gasto eliminado.');

        return back();
    }

    private function form(Request $request, ?array $expense = null): Response
    {
        return Inertia::render('admin/expenses/Form', [
            'expense' => $expense,
            'branches' => BranchAccess::branches($request->user()),
            'types' => TypeExpense::query()->orderBy('name')->get(['id', 'name']),
            'today' => today()->toDateString(),
        ]);
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'branch_id' => ['required', 'integer', 'exists:branches,id'],
            'type_expense_id' => ['required', 'integer', 'exists:type_expenses,id'],
            'amount' => ['required', 'numeric', 'between:0,999999.99'],
            'person_name' => ['required', 'string', 'max:255'],
        ], [], [
            'branch_id' => 'sucursal',
            'type_expense_id' => 'tipo de gasto',
            'amount' => 'monto',
            'person_name' => 'nombre',
        ]);

        BranchAccess::ensure($request->user(), (int) $data['branch_id']);

        return $data;
    }
}
