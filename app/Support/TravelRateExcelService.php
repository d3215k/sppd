<?php

namespace App\Support;

use App\Models\TravelRate;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\CellAlignment;
use OpenSpout\Common\Entity\Style\Color;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Reader\CSV\Reader as CsvReader;
use OpenSpout\Reader\ODS\Reader as OdsReader;
use OpenSpout\Reader\XLSX\Reader as XlsxReader;
use OpenSpout\Writer\XLSX\Options;
use OpenSpout\Writer\XLSX\Writer;
use RuntimeException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class TravelRateExcelService
{
    public static function downloadTemplate(?string $filename = null): BinaryFileResponse
    {
        $filename ??= 'format-import-sbu-wilayah.xlsx';
        $tempBase = tempnam(sys_get_temp_dir(), 'sbu_tpl_');
        $filePath = ($tempBase !== false ? $tempBase : sys_get_temp_dir().'/sbu_tpl_'.uniqid()).'.xlsx';

        if ($tempBase !== false && is_file($tempBase)) {
            @unlink($tempBase);
        }

        self::writeTemplateToPath($filePath);

        return response()
            ->download($filePath, $filename, [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            ])
            ->deleteFileAfterSend(true);
    }

    public static function writeTemplateToPath(string $filePath): void
    {
        $options = new Options;
        $options->setColumnWidth(24, 1);
        $options->setColumnWidth(28, 2);
        $options->setColumnWidth(14, 3);
        $options->setColumnWidth(24, 4);
        $options->setColumnWidth(18, 5);
        $options->setColumnWidth(32, 6);

        $writer = new Writer($options);
        $writer->openToFile($filePath);

        $headerStyle = (new Style)
            ->setFontBold()
            ->setFontColor(Color::WHITE)
            ->setBackgroundColor('1E293B')
            ->setCellAlignment(CellAlignment::CENTER);

        $currencyStyle = (new Style)
            ->setFormat('#,##0')
            ->setCellAlignment(CellAlignment::RIGHT);

        $centerStyle = (new Style)
            ->setCellAlignment(CellAlignment::CENTER);

        $writer->getCurrentSheet()->setName('Format Import SBU');

        $writer->addRow(Row::fromValues([
            'Daerah Asal',
            'Kabupaten / Kota Tujuan',
            'Jarak (KM)',
            'Tarif Uang Harian (Rp)',
            'Max BBM (Liter)',
            'Keterangan',
        ], $headerStyle));

        $samples = [
            ['Kabupaten Sukabumi', 'Kabupaten Sukabumi', 0, 100_000, 0, 'Dalam Kabupaten Sukabumi'],
            ['Kabupaten Sukabumi', 'Kabupaten Bogor', 105, 350_000, 35, '101–149 KM'],
            ['Kabupaten Sukabumi', 'Kota Bandung', 155, 430_000, 70, '>= 150 KM'],
        ];

        foreach ($samples as $sample) {
            $writer->addRow(Row::fromValuesWithStyles($sample, null, [
                2 => $centerStyle,
                3 => $currencyStyle,
                4 => $centerStyle,
            ]));
        }

        $writer->addNewSheetAndMakeItCurrent();
        $writer->getCurrentSheet()->setName('Petunjuk Pengisian');

        $writer->addRow(Row::fromValues(['Kolom', 'Wajib', 'Keterangan'], $headerStyle));
        $writer->addRow(Row::fromValues(['Daerah Asal', 'Opsional', 'Kosongkan untuk otomatis diisi "Kabupaten Sukabumi".']));
        $writer->addRow(Row::fromValues(['Kabupaten / Kota Tujuan', 'Wajib', 'Nama wilayah tujuan. Jika sudah ada di database, tarif akan diperbarui otomatis.']));
        $writer->addRow(Row::fromValues(['Jarak (KM)', 'Opsional', 'Isi 0 untuk perjalanan dalam daerah.']));
        $writer->addRow(Row::fromValues(['Tarif Uang Harian (Rp)', 'Opsional', 'Kosongkan untuk hitung otomatis dari Jarak (KM): 0 KM Rp100rb, 4-30 KM Rp200rb, 31-100 KM Rp275rb, 101-149 KM Rp350rb, >=150 KM Rp430rb.']));
        $writer->addRow(Row::fromValues(['Max BBM (Liter)', 'Opsional', 'Plafon maksimal BBM dalam liter (isi 0 jika tidak dibatasi).']));
        $writer->addRow(Row::fromValues(['Keterangan', 'Opsional', 'Catatan tambahan (misal: Luar Provinsi / 101-149 KM).']));

        $writer->close();
    }

    /**
     * @return array{created: int, updated: int, skipped: int, errors: list<string>}
     */
    public static function importFromPath(string $filePath): array
    {
        if (! is_file($filePath)) {
            throw new RuntimeException('File import tidak ditemukan.');
        }

        $extension = mb_strtolower(pathinfo($filePath, PATHINFO_EXTENSION));

        if ($extension === 'xls') {
            throw new RuntimeException('Format file .xls lama (Excel 97-2003) belum didukung langsung. Silakan buka di Excel lalu Save As sebagai .xlsx (atau gunakan tombol Unduh Format SBU).');
        }

        $reader = self::makeReader($extension);
        $reader->open($filePath);

        $created = 0;
        $updated = 0;
        $skipped = 0;
        $errors = [];

        try {
            foreach ($reader->getSheetIterator() as $sheet) {
                $columnMap = null;
                $rowNumber = 0;

                foreach ($sheet->getRowIterator() as $row) {
                    $rowNumber++;
                    $cells = array_map(
                        static fn (mixed $value): string => is_scalar($value) ? trim((string) $value) : '',
                        $row->toArray(),
                    );

                    if (self::isRowEmpty($cells)) {
                        continue;
                    }

                    if ($columnMap === null) {
                        $detected = self::detectColumnMap($cells);

                        if ($detected !== null) {
                            $columnMap = $detected;

                            continue;
                        }

                        $columnMap = [
                            'origin' => 0,
                            'destination' => 1,
                            'distance' => 2,
                            'daily_rate' => 3,
                            'max_fuel' => 4,
                            'notes' => 5,
                        ];
                    }

                    $destination = $cells[$columnMap['destination']] ?? '';

                    if ($destination === '') {
                        $skipped++;
                        $errors[] = "Baris {$rowNumber}: Kabupaten / Kota Tujuan kosong.";

                        continue;
                    }

                    $origin = $cells[$columnMap['origin']] ?? '';
                    $origin = $origin !== '' ? $origin : 'Kabupaten Sukabumi';

                    $distanceRaw = $cells[$columnMap['distance']] ?? '';
                    $distanceKm = self::parseInt($distanceRaw);

                    $rateRaw = $cells[$columnMap['daily_rate']] ?? '';
                    $dailyRate = $rateRaw !== ''
                        ? self::parseInt($rateRaw)
                        : TravelRate::dailyRateForDistance($distanceKm, $distanceKm === 0);

                    $fuelRaw = $cells[$columnMap['max_fuel']] ?? '';
                    $maxFuel = self::parseInt($fuelRaw);

                    $notes = $cells[$columnMap['notes']] ?? '';

                    $existing = TravelRate::query()
                        ->where('destination_region', $destination)
                        ->first();

                    if ($existing !== null) {
                        $existing->update([
                            'origin_region' => $origin,
                            'distance_km' => $distanceKm,
                            'daily_rate' => $dailyRate,
                            'max_fuel_liters' => $maxFuel,
                            'notes' => $notes !== '' ? $notes : null,
                        ]);
                        $updated++;
                    } else {
                        TravelRate::query()->create([
                            'origin_region' => $origin,
                            'destination_region' => $destination,
                            'distance_km' => $distanceKm,
                            'daily_rate' => $dailyRate,
                            'max_fuel_liters' => $maxFuel,
                            'notes' => $notes !== '' ? $notes : null,
                        ]);
                        $created++;
                    }
                }

                break;
            }
        } finally {
            $reader->close();
        }

        return [
            'created' => $created,
            'updated' => $updated,
            'skipped' => $skipped,
            'errors' => $errors,
        ];
    }

    private static function makeReader(string $extension): XlsxReader|CsvReader|OdsReader
    {
        return match ($extension) {
            'xlsx' => new XlsxReader,
            'csv' => new CsvReader,
            'ods' => new OdsReader,
            default => throw new RuntimeException("Format file .{$extension} tidak didukung. Gunakan file .xlsx, .csv, atau .ods."),
        };
    }

    /**
     * @param  array<int, string>  $cells
     */
    private static function isRowEmpty(array $cells): bool
    {
        foreach ($cells as $cell) {
            if ($cell !== '') {
                return false;
            }
        }

        return true;
    }

    /**
     * @param  array<int, string>  $cells
     * @return array{origin: int, destination: int, distance: int, daily_rate: int, max_fuel: int, notes: int}|null
     */
    private static function detectColumnMap(array $cells): ?array
    {
        $normalized = array_map(
            static fn (string $value): string => mb_strtolower(trim($value)),
            $cells,
        );

        $map = [
            'origin' => -1,
            'destination' => -1,
            'distance' => -1,
            'daily_rate' => -1,
            'max_fuel' => -1,
            'notes' => -1,
        ];

        foreach ($normalized as $index => $header) {
            if ($header === '') {
                continue;
            }

            if ($map['origin'] === -1 && str_contains($header, 'asal')) {
                $map['origin'] = $index;
            } elseif ($map['destination'] === -1 && (str_contains($header, 'tujuan') || str_contains($header, 'wilayah') || str_contains($header, 'kabupaten') || str_contains($header, 'kota'))) {
                $map['destination'] = $index;
            } elseif ($map['distance'] === -1 && (str_contains($header, 'jarak') || str_contains($header, 'km'))) {
                $map['distance'] = $index;
            } elseif ($map['daily_rate'] === -1 && (str_contains($header, 'tarif') || str_contains($header, 'harian') || str_contains($header, 'uang'))) {
                $map['daily_rate'] = $index;
            } elseif ($map['max_fuel'] === -1 && (str_contains($header, 'bbm') || str_contains($header, 'liter') || str_contains($header, 'bahan bakar'))) {
                $map['max_fuel'] = $index;
            } elseif ($map['notes'] === -1 && (str_contains($header, 'keterangan') || str_contains($header, 'catatan'))) {
                $map['notes'] = $index;
            }
        }

        if ($map['destination'] === -1) {
            return null;
        }

        return $map;
    }

    private static function parseInt(string $raw): int
    {
        $cleaned = preg_replace('/[^0-9]/', '', $raw);

        if ($cleaned === null || $cleaned === '') {
            return 0;
        }

        return max(0, (int) $cleaned);
    }
}
