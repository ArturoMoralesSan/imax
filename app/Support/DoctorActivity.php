<?php

namespace App\Support;

use App\Models\Doctor;
use App\Models\Service;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Date;
use Illuminate\Validation\Rule;

/**
 * Doctores con su número de servicios y la fecha del último, con los filtros
 * que comparten el listado y su PDF.
 */
class DoctorActivity
{
    public const SORTS = ['last_name', 'name', 'address', 'cp', 'email', 'tel', 'count_services', 'last_service_date'];

    public string $search;

    public string $sort;

    public string $dir;

    public ?Period $period;

    /** null = todas las sucursales. */
    public ?int $branchId;

    public function __construct(Request $request)
    {
        $data = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'sort' => ['nullable', Rule::in(self::SORTS)],
            'dir' => ['nullable', Rule::in(['asc', 'desc'])],
        ]);

        $this->search = trim($data['search'] ?? '');
        $this->sort = $data['sort'] ?? 'last_name';
        $this->dir = $data['dir'] ?? 'asc';
        $this->period = Period::optional($request);
        $this->branchId = BranchAccess::filterId($request);
    }

    public function query(): Builder
    {
        $services = fn () => Service::query()
            ->whereColumn('services.doctor_id', 'doctors.id')
            ->when($this->branchId !== null, fn ($q) => $q->where('services.branch_id', $this->branchId))
            ->when($this->period, fn ($q) => $q->whereBetween('services.date', $this->period->range()));

        return BranchAccess::doctors(Doctor::query(), $this->branchId)
            ->select('doctors.*')
            ->with('branch:id,name')
            ->selectSub($services()->selectRaw('COUNT(*)'), 'count_services')
            ->selectSub($services()->selectRaw('MAX(services.date)'), 'last_service_date')
            // Con fechas: solo doctores con servicios en ese periodo.
            ->when($this->period, fn ($q) => $q->whereHas('services', fn ($s) => BranchAccess::scope($s, $this->branchId)->whereBetween('date', $this->period->range())))
            ->when($this->search !== '', function ($q) {
                foreach (preg_split('/\s+/', $this->search) as $term) {
                    $q->where(fn ($w) => $w->where('doctors.name', 'like', "%{$term}%")->orWhere('doctors.last_name', 'like', "%{$term}%"));
                }
            })
            ->orderBy($this->sort, $this->dir)
            ->orderBy('doctors.id');
    }

    public static function human(?string $date): string
    {
        if (! $date) {
            return 'No ha enviado';
        }

        return Date::parse($date)->isToday() ? 'hoy' : Date::parse($date)->diffForHumans(today(), CarbonInterface::DIFF_RELATIVE_TO_NOW);
    }

    public function filters(): array
    {
        return [
            'search' => $this->search,
            'sort' => $this->sort,
            'dir' => $this->dir,
            'from' => $this->period?->from,
            'to' => $this->period?->to,
        ];
    }
}
