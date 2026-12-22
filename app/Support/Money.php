<?php

namespace App\Support;

use InvalidArgumentException;

final class Money
{
    /**
     * Parse a rupee amount string/number safely into integer paise without float precision drift.
     */
    public static function toPaise(int|float|string|null $rupees): int
    {
        if ($rupees === null || $rupees === '') {
            return 0;
        }

        $normalized = str_replace([',', '₹', ' '], '', trim((string) $rupees));

        if ($normalized === '' || ! preg_match('/^\d+(?:\.(\d{1,2}))?$/', $normalized, $matches)) {
            throw new InvalidArgumentException("Invalid rupee amount: {$rupees}");
        }

        [$wholePart, $fractionPart] = array_pad(explode('.', $normalized, 2), 2, '0');
        $paiseSuffix = str_pad(substr($fractionPart, 0, 2), 2, '0', STR_PAD_RIGHT);

        return ((int) $wholePart * 100) + (int) $paiseSuffix;
    }

    /**
     * Convert integer paise into a plain decimal string (e.g. "1250.50").
     */
    public static function toDecimal(int $paise): string
    {
        $negative = $paise < 0;
        $abs = abs($paise);
        $rupees = intdiv($abs, 100);
        $rem = $abs % 100;

        return ($negative ? '-' : '') . $rupees . '.' . str_pad((string) $rem, 2, '0', STR_PAD_LEFT);
    }

    /**
     * Format integer paise in Indian numbering system (₹1,50,000.00).
     */
    public static function format(int $paise, bool $withSymbol = true): string
    {
        $negative = $paise < 0;
        $abs = abs($paise);
        $rupees = intdiv($abs, 100);
        $rem = str_pad((string) ($abs % 100), 2, '0', STR_PAD_LEFT);

        $rupeesStr = (string) $rupees;
        if (strlen($rupeesStr) > 3) {
            $lastThree = substr($rupeesStr, -3);
            $rest = substr($rupeesStr, 0, -3);
            $formattedRest = preg_replace('/\B(?=(\d{2})+(?!\d))/', ',', $rest);
            $grouped = $formattedRest . ',' . $lastThree;
        } else {
            $grouped = $rupeesStr;
        }

        $prefix = ($negative ? '-' : '') . ($withSymbol ? '₹' : '');

        return $prefix . $grouped . '.' . $rem;
    }
}

