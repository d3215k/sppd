<?php

use App\Support\Terbilang;

it('converts rupiah amounts to Indonesian words', function (int $amount, string $expected): void {
    expect(Terbilang::rupiah($amount))->toBe($expected);
})->with([
    'zero' => [0, 'Nol Rupiah'],
    'example sppd amount' => [350_000, 'Tiga Ratus Lima Puluh Ribu Rupiah'],
    'one thousand' => [1_000, 'Seribu Rupiah'],
    'one hundred eleven thousand' => [111_000, 'Seratus Sebelas Ribu Rupiah'],
    'millions' => [2_450_500, 'Dua Juta Empat Ratus Lima Puluh Ribu Lima Ratus Rupiah'],
]);

it('converts travel duration days to Indonesian words', function (int $days, string $expected): void {
    expect(Terbilang::days($days))->toBe($expected);
})->with([
    'one day' => [1, 'Satu hari'],
    'three days' => [3, 'Tiga hari'],
    'twelve days' => [12, 'Dua belas hari'],
]);
