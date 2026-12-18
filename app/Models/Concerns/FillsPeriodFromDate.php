<?php

namespace App\Models\Concerns;

use Illuminate\Support\Facades\Date;

/**
 * Mantiene las columnas year, month y week de acuerdo con la fecha del registro.
 */
trait FillsPeriodFromDate
{
    protected static function bootFillsPeriodFromDate(): void
    {
        static::saving(function ($model) {
            if ($model->isDirty('date') && $model->date) {
                $date = Date::parse($model->date);
                $model->year = $date->year;
                $model->month = (string) $date->month;
                $model->week = $date->week;
            }
        });
    }
}
