<?php

namespace App\Support;

class Currency
{
    public static function symbol(?string $locale = null): string
    {
        $locale = $locale ?? app()->getLocale();

        return $locale === 'en' ? '$' : 'Rp';
    }

    public static function code(?string $locale = null): string
    {
        $locale = $locale ?? app()->getLocale();

        return $locale === 'en' ? 'USD' : 'IDR';
    }

    public static function format(int|float $amount, ?string $locale = null): string
    {
        $locale = $locale ?? app()->getLocale();

        if ($locale === 'en') {
            return '$' . number_format((float) $amount, 0, '.', ',');
        }

        return 'Rp ' . number_format((float) $amount, 0, ',', '.');
    }

    public static function defaultMonthlyFee(?string $locale = null): int
    {
        $locale = $locale ?? app()->getLocale();

        return $locale === 'en' ? 120 : 350000;
    }

    public static function defaultHonorPerSession(?string $locale = null): int
    {
        $locale = $locale ?? app()->getLocale();

        return $locale === 'en' ? 35 : 100000;
    }

    public static function inputStep(?string $locale = null, string $idStep = '1000'): string
    {
        $locale = $locale ?? app()->getLocale();

        return $locale === 'en' ? 'any' : $idStep;
    }
}
