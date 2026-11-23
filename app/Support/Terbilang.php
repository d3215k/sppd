<?php

namespace App\Support;

class Terbilang
{
    /** @var array<int, string> */
    private const array UNITS = [
        '',
        'Satu',
        'Dua',
        'Tiga',
        'Empat',
        'Lima',
        'Enam',
        'Tujuh',
        'Delapan',
        'Sembilan',
        'Sepuluh',
        'Sebelas',
    ];

    public static function rupiah(int $amount): string
    {
        if ($amount === 0) {
            return 'Nol Rupiah';
        }

        $prefix = $amount < 0 ? 'Minus ' : '';

        return trim($prefix.self::convert(abs($amount))).' Rupiah';
    }

    public static function days(int $days): string
    {
        if ($days <= 0) {
            return 'Nol hari';
        }

        return ucfirst(strtolower(trim(self::convert($days)))).' hari';
    }

    public static function number(int $value): string
    {
        if ($value === 0) {
            return 'Nol';
        }

        $prefix = $value < 0 ? 'Minus ' : '';

        return trim($prefix.self::convert(abs($value)));
    }

    private static function convert(int $number): string
    {
        if ($number < 12) {
            return self::UNITS[$number];
        }

        if ($number < 20) {
            return self::convert($number - 10).' Belas';
        }

        if ($number < 100) {
            return trim(self::convert(intdiv($number, 10)).' Puluh '.self::convert($number % 10));
        }

        if ($number < 200) {
            return trim('Seratus '.self::convert($number - 100));
        }

        if ($number < 1000) {
            return trim(self::convert(intdiv($number, 100)).' Ratus '.self::convert($number % 100));
        }

        if ($number < 2000) {
            return trim('Seribu '.self::convert($number - 1000));
        }

        if ($number < 1_000_000) {
            return trim(self::convert(intdiv($number, 1000)).' Ribu '.self::convert($number % 1000));
        }

        if ($number < 1_000_000_000) {
            return trim(self::convert(intdiv($number, 1_000_000)).' Juta '.self::convert($number % 1_000_000));
        }

        if ($number < 1_000_000_000_000) {
            return trim(self::convert(intdiv($number, 1_000_000_000)).' Miliar '.self::convert($number % 1_000_000_000));
        }

        return trim(self::convert(intdiv($number, 1_000_000_000_000)).' Triliun '.self::convert($number % 1_000_000_000_000));
    }
}
