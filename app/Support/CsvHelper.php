<?php

namespace App\Support;

class CsvHelper
{
    /**
     * Neutralize CSV Formula Injection (DDE) by prefixing dangerous leading characters with a single quote.
     */
    public static function sanitizeCell(mixed $value): string
    {
        $str = (string) ($value ?? '');

        if ($str !== '' && preg_match('/^[=+\-@\t\r]/', $str)) {
            return "'" . $str;
        }

        return $str;
    }

    /**
     * Sanitize an entire row of CSV cells before writing with fputcsv().
     */
    public static function sanitizeRow(array $row): array
    {
        return array_map([self::class, 'sanitizeCell'], $row);
    }
}
