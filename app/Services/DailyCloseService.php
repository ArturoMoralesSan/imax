<?php

namespace App\Services;

use App\Mail\DailyClosureReportMail;
use App\Models\Branch;
use App\Models\DailyClosure;
use App\Models\Expense;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

/**
 * Corte del día de las sucursales con cierre automático.
 */
class DailyCloseService
{
    /** key_name de la forma de pago => columna del cierre. */
    private const COLUMNS = [
        'efectivo' => 'cash_total',
        'tarjeta-debito-credito' => 'card_total',
        'transferencia' => 'transfer_total',
    ];

    /**
     * Cierra las sucursales que falten y envía el corte general. Si el día ya estaba
     * cerrado no lo recalcula, pero sí vuelve a enviar el correo.
     *
     * @return Collection<int, DailyClosure> los cierres que se crearon
     */
    public function close(CarbonInterface $date): Collection
    {
        // Todo o nada: si el correo falla no se guarda el cierre y el siguiente intento lo repite.
        return DB::transaction(function () use ($date) {
            $branches = Branch::query()->where('ending', 1)->orderBy('id')->lockForUpdate()->get();
            $closed = DailyClosure::query()->whereDate('date', $date)->pluck('branch_id');

            $created = $branches
                ->whereNotIn('id', $closed)
                ->map(fn (Branch $branch) => $this->closeBranch($branch, $date))
                ->values();

            $emails = config('imax.closure_emails');

            if ($branches->isNotEmpty() && $emails !== []) {
                $closures = DailyClosure::query()
                    ->with('branch')
                    ->whereDate('date', $date)
                    ->whereIn('branch_id', $branches->pluck('id'))
                    ->get();

                Mail::to($emails)
                    ->bcc(config('imax.closure_bcc'))
                    ->send(new DailyClosureReportMail($closures, $date->toDateString()));
            }

            return $created;
        });
    }

    private function closeBranch(Branch $branch, CarbonInterface $date): DailyClosure
    {
        $byPayment = DB::table('payment_service')
            ->join('services', 'services.id', '=', 'payment_service.service_id')
            ->join('payments', 'payments.id', '=', 'payment_service.payment_id')
            ->where('services.branch_id', $branch->id)
            ->whereDate('services.date', $date)
            ->groupBy('payments.key_name')
            ->selectRaw('payments.key_name, SUM(payment_service.cost) as total')
            ->pluck('total', 'key_name');

        $totals = [];
        foreach (self::COLUMNS as $key => $column) {
            $totals[$column] = (float) ($byPayment[$key] ?? 0);
        }

        $expenses = (float) Expense::query()->where('branch_id', $branch->id)->whereDate('date', $date)->sum('amount');

        return DailyClosure::create([
            ...$totals,
            'branch_id' => $branch->id,
            'date' => $date->toDateString(),
            'expenses' => $expenses,
            'total' => array_sum($totals) - $expenses,
            'total_delivery' => $totals['cash_total'] - $expenses,
            'closed_at' => now(),
        ]);
    }
}
