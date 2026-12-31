<?php
declare(strict_types=1);

namespace App\Shared;

use InvalidArgumentException;

final class Money
{
    public static function parsePositive(string $amount): int
    {
        $amount = trim($amount);
        if (!preg_match('/\A(0|[1-9][0-9]*)(?:\.([0-9]{1,2}))?\z/', $amount, $matches)) {
            throw new InvalidArgumentException('El precio debe ser un importe positivo con hasta dos decimales.');
        }

        $whole = (int) $matches[1];
        $fraction = (int) str_pad($matches[2] ?? '', 2, '0');
        $maximumWhole = intdiv(PHP_INT_MAX, 100);
        $maximumFraction = PHP_INT_MAX % 100;
        if ($whole > $maximumWhole || ($whole === $maximumWhole && $fraction > $maximumFraction)) {
            throw new InvalidArgumentException('El precio excede el máximo permitido.');
        }

        $minorUnits = $whole * 100 + $fraction;
        if ($minorUnits < 1) {
            throw new InvalidArgumentException('El precio debe ser mayor que cero.');
        }

        return $minorUnits;
    }

    public static function format(int $minorUnits): string
    {
        return intdiv($minorUnits, 100) . '.' . str_pad((string) ($minorUnits % 100), 2, '0', STR_PAD_LEFT);
    }
}