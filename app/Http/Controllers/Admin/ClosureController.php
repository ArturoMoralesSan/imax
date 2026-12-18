<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DailyClosure;
use App\Support\BranchAccess;
use App\Support\Period;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Consulta de los cierres diarios automáticos.
 */
class ClosureController extends Controller
{
    public function index(Request $request): Response
    {
        $period = Period::optional($request);
        $branchId = BranchAccess::filterId($request);

        return Inertia::render('admin/closures/Index', [
            'closures' => BranchAccess::scope(DailyClosure::query(), $branchId)
                ->with('branch:id,name')
                ->when($period, fn ($q) => $q->whereBetween('date', $period->range()))
                ->orderByDesc('date')
                ->orderBy('branch_id')
                ->paginate(30)
                ->withQueryString()
                ->through(fn (DailyClosure $c) => [
                    'id' => $c->id,
                    'date' => $c->date->format('Y-m-d'),
                    'branch' => $c->branch->name,
                    'cash_total' => (float) $c->cash_total,
                    'card_total' => (float) $c->card_total,
                    'transfer_total' => (float) $c->transfer_total,
                    'expenses' => (float) $c->expenses,
                    'total' => (float) $c->total,
                    'total_delivery' => (float) $c->total_delivery,
                    'closed_at' => $c->closed_at?->format('H:i'),
                ]),
            'filters' => ['branch_id' => $branchId, 'from' => $period?->from, 'to' => $period?->to],
            'branches' => BranchAccess::branches($request->user()),
        ]);
    }
}
