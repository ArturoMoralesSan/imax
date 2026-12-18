<?php

namespace App\Support;

/**
 * Opciones de los filtros por mes y año.
 */
class Months
{
    public const NAMES = [
        1 => 'Enero', 2 => 'Febrero', 3 => 'Marzo', 4 => 'Abril', 5 => 'Mayo', 6 => 'Junio',
        7 => 'Julio', 8 => 'Agosto', 9 => 'Septiembre', 10 => 'Octubre', 11 => 'Noviembre', 12 => 'Diciembre',
    ];

    /** @return list<array{value: int, label: string}> */
    public static function options(): array
    {
        return array_map(
            fn (int $value, string $label) => ['value' => $value, 'label' => $label],
            array_keys(self::NAMES),
            self::NAMES,
        );
    }

    /** Del año actual hacia atrás, hasta que empezó el sistema. @return list<int> */
    public static function years(): array
    {
        return range(max(2023, now()->year), 2023);
    }
}
