<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use Illuminate\Http\Request;

/**
 * Rango de fechas de los filtros (from / to).
 */
class Period
{
    public function __construct(public string $from, public string $to) {}

    /**
     * Sin filtros: desde hace $daysBack días hasta hoy.
     */
    public static function fromRequest(Request $request, int $daysBack = 0): self
    {
        return self::optional($request)
            ?? new self(today()->subDays($daysBack)->toDateString(), today()->toDateString());
    }

    /**
     * Null si no se eligieron las dos fechas (todo el historial).
     */
    public static function optional(Request $request): ?self
    {
        $data = $request->validate([
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d'],
        ]);

        if (empty($data['from']) || empty($data['to'])) {
            return null;
        }

        return new self(min($data['from'], $data['to']), max($data['from'], $data['to']));
    }

    /** @return array{string, string} */
    public function range(): array
    {
        return [$this->from, $this->to];
    }

    /** Fechas con el formato de los reportes. @return array{start_date: string, end_date: string} */
    public function forPdf(): array
    {
        return [
            'start_date' => CarbonImmutable::parse($this->from)->format('d/m/Y'),
            'end_date' => CarbonImmutable::parse($this->to)->format('d/m/Y'),
        ];
    }

    /** @return array{from: string, to: string} */
    public function toArray(): array
    {
        return ['from' => $this->from, 'to' => $this->to];
    }
}
