<?php

namespace App\Support;

use BaconQrCode\Common\ErrorCorrectionLevel;
use BaconQrCode\Encoder\Encoder;

/**
 * QR en PNG. Los correos no muestran SVG, y el PNG se arma aquí para no depender de GD ni Imagick.
 */
class QrPng
{
    /** Margen blanco que piden los lectores, en módulos. */
    private const MARGIN = 4;

    public static function make(string $text, int $scale = 8): string
    {
        $matrix = Encoder::encode($text, ErrorCorrectionLevel::M())->getMatrix();
        $modules = $matrix->getWidth() + self::MARGIN * 2;
        $rows = '';

        for ($y = 0; $y < $modules; $y++) {
            $row = '';

            for ($x = 0; $x < $modules; $x++) {
                [$mx, $my] = [$x - self::MARGIN, $y - self::MARGIN];
                $inside = min($mx, $my) >= 0 && max($mx, $my) < $matrix->getWidth();
                $row .= str_repeat($inside && $matrix->get($mx, $my) === 1 ? "\x00" : "\xff", $scale);
            }

            // Cada renglón empieza con su filtro; 0 = ninguno.
            $rows .= str_repeat("\x00".$row, $scale);
        }

        $size = $modules * $scale;

        return "\x89PNG\r\n\x1a\n"
            // 8 bits por punto, escala de grises.
            .self::chunk('IHDR', pack('NNCCCCC', $size, $size, 8, 0, 0, 0, 0))
            .self::chunk('IDAT', gzcompress($rows, 9))
            .self::chunk('IEND', '');
    }

    private static function chunk(string $type, string $data): string
    {
        return pack('N', strlen($data)).$type.$data.pack('N', crc32($type.$data));
    }
}
