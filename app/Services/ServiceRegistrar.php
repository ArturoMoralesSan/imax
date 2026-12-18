<?php

namespace App\Services;

use App\Models\Branch;
use App\Models\Service;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Alta y edición de servicios: folio consecutivo, placas RX, estudios y pagos.
 */
class ServiceRegistrar
{
    /**
     * Placas que quedan en la sucursal según su último servicio. 0 = hay que capturarlas.
     */
    public function remainingRx(int $branchId): int
    {
        $last = Service::query()->where('branch_id', $branchId)->latest('id')->first(['last_rx', 'no_rx']);

        return $last ? max(0, (int) $last->last_rx - (int) $last->no_rx) : 0;
    }

    public function create(array $data): Service
    {
        return DB::transaction(function () use ($data) {
            // Bloquea la sucursal: dos capturas a la vez no repiten folio ni placas.
            $branch = Branch::query()->lockForUpdate()->findOrFail($data['branch_id']);
            $rx = $this->remainingRx($branch->id) ?: ($data['rx_prev'] ?? null);

            if ($rx === null) {
                throw ValidationException::withMessages(['rx_prev' => 'Captura las placas RX con las que inicia la sucursal.']);
            }

            $service = new Service([
                ...$this->attributes($data),
                'folio' => $this->nextFolio($branch),
                'last_rx' => $rx,
                'date' => today(),
            ]);
            $service->save();
            $this->syncDetails($service, $data);

            return $service;
        });
    }

    /**
     * La fecha, el folio y las placas iniciales no cambian al editar.
     */
    public function update(Service $service, array $data): void
    {
        DB::transaction(function () use ($service, $data) {
            $service->update($this->attributes($data));
            $this->syncDetails($service, $data);
        });
    }

    /**
     * Inicial de la sucursal + 6 dígitos. El sistema anterior solo contaba del 1 al 9 y
     * repetía folios, por eso se continúa a partir del total de servicios de la sucursal.
     */
    private function nextFolio(Branch $branch): string
    {
        $services = Service::query()->where('branch_id', $branch->id);
        $letter = mb_strtoupper(mb_substr($branch->name, 0, 1));
        $highest = (int) mb_substr((string) (clone $services)->where('folio', 'like', "{$letter}%")->max('folio'), 1);
        $number = max($highest, $services->count()) + 1;

        // Otra sucursal puede empezar con la misma letra.
        while (Service::query()->where('folio', $folio = $letter.str_pad((string) $number, 6, '0', STR_PAD_LEFT))->exists()) {
            $number++;
        }

        return $folio;
    }

    private function attributes(array $data): array
    {
        return [
            'branch_id' => $data['branch_id'],
            'patient' => $data['patient'],
            'doctor_id' => $data['doctor_id'] ?? null,
            'print' => $data['print'],
            'no_rx' => $data['print'] === 'Sí' ? $data['no_rx'] : 0,
        ];
    }

    private function syncDetails(Service $service, array $data): void
    {
        // Un mismo estudio puede ir varias veces, por eso no se usa sync().
        $service->studies()->detach();
        foreach ($data['studies'] as $studyId) {
            $service->studies()->attach($studyId);
        }

        $service->payments()->sync(
            collect($data['payments'])->mapWithKeys(fn ($p) => [$p['id'] => ['cost' => $p['cost']]])->all(),
        );
    }
}
