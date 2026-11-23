<?php

namespace App\Support;

use App\Models\Sppd;
use Illuminate\Database\Eloquent\Collection;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\CellAlignment;
use OpenSpout\Common\Entity\Style\Color;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Options;
use OpenSpout\Writer\XLSX\Writer;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class SppdExcelExporter
{
    /**
     * @param  Collection<int, Sppd>  $sppds
     */
    public static function download(Collection $sppds, ?string $filename = null): BinaryFileResponse
    {
        $filename ??= 'rekap-sppd-'.now()->format('Y-m-d-His').'.xlsx';
        $tempBase = tempnam(sys_get_temp_dir(), 'sppd_xlsx_');
        $filePath = ($tempBase !== false ? $tempBase : sys_get_temp_dir().'/sppd_'.uniqid()).'.xlsx';

        if ($tempBase !== false && is_file($tempBase)) {
            @unlink($tempBase);
        }

        self::writeToPath($sppds, $filePath);

        return response()
            ->download($filePath, $filename, [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            ])
            ->deleteFileAfterSend(true);
    }

    /**
     * @param  Collection<int, Sppd>  $sppds
     */
    public static function writeToPath(Collection $sppds, string $filePath): void
    {
        $sppds->loadMissing('participants');

        $options = new Options;
        $options->setColumnWidth(6, 1);
        $options->setColumnWidth(28, 2);
        $options->setColumnWidth(16, 3);
        $options->setColumnWidth(16, 4);
        $options->setColumnWidth(18, 5);
        $options->setColumnWidth(38, 6);
        $options->setColumnWidth(16, 7);
        $options->setColumnWidth(28, 8);
        $options->setColumnWidth(20, 9);
        $options->setColumnWidth(16, 10, 11);
        $options->setColumnWidth(12, 12, 13);
        $options->setColumnWidth(34, 14);
        $options->setColumnWidth(18, 15, 16, 17, 18, 19, 20);
        $options->setColumnWidth(22, 21);
        $options->setColumnWidth(14, 22);

        $writer = new Writer($options);
        $writer->openToFile($filePath);

        $headerStyle = (new Style)
            ->setFontBold()
            ->setFontColor(Color::WHITE)
            ->setBackgroundColor('1E293B')
            ->setCellAlignment(CellAlignment::CENTER);

        $totalStyle = (new Style)
            ->setFontBold()
            ->setBackgroundColor('F1F5F9');

        $currencyStyle = (new Style)
            ->setFormat('#,##0')
            ->setCellAlignment(CellAlignment::RIGHT);

        $currencyTotalStyle = (new Style)
            ->setFontBold()
            ->setBackgroundColor('F1F5F9')
            ->setFormat('#,##0')
            ->setCellAlignment(CellAlignment::RIGHT);

        $centerStyle = (new Style)
            ->setCellAlignment(CellAlignment::CENTER);

        self::writeSummarySheet(
            $writer,
            $sppds,
            $headerStyle,
            $totalStyle,
            $currencyStyle,
            $currencyTotalStyle,
            $centerStyle,
        );

        $writer->addNewSheetAndMakeItCurrent();

        self::writeParticipantSheet(
            $writer,
            $sppds,
            $headerStyle,
            $totalStyle,
            $currencyStyle,
            $currencyTotalStyle,
            $centerStyle,
        );

        $writer->close();
    }

    /**
     * @param  Collection<int, Sppd>  $sppds
     */
    private static function writeSummarySheet(
        Writer $writer,
        Collection $sppds,
        Style $headerStyle,
        Style $totalStyle,
        Style $currencyStyle,
        Style $currencyTotalStyle,
        Style $centerStyle,
    ): void {
        $writer->getCurrentSheet()->setName('Rekap SPPD');

        $writer->addRow(Row::fromValues([
            'No',
            'Nomor Surat',
            'Kode Klasifikasi',
            'Tanggal Surat',
            'Periode BKU',
            'Dasar Surat',
            'Nama Kegiatan',
            'Tahun Pelajaran',
            'Instansi / Tujuan',
            'Kota / Kabupaten',
            'Tgl Berangkat',
            'Tgl Kembali',
            'Waktu',
            'Lama (Hari)',
            'Jml Pegawai',
            'Daftar Pegawai',
            'Uang Harian (Rp)',
            'Uang Saku (Rp)',
            'Penginapan (Rp)',
            'Transportasi (Rp)',
            'Representatif (Rp)',
            'Total Biaya (Rp)',
            'Dibayar Semula (Rp)',
            'Sisa Rampung (Rp)',
            'Mata Anggaran',
            'Status',
        ], $headerStyle));

        $sumDaily = 0;
        $sumPocket = 0;
        $sumAccommodation = 0;
        $sumTransport = 0;
        $sumRepresentation = 0;
        $sumGrand = 0;
        $sumInitial = 0;
        $sumRemaining = 0;

        foreach ($sppds->values() as $index => $sppd) {
            $daily = $sppd->total_daily_allowance;
            $pocket = $sppd->total_pocket_money;
            $accommodation = $sppd->total_accommodation;
            $transport = $sppd->total_transport;
            $representation = $sppd->total_representation;
            $grand = $sppd->grand_total;
            $initial = $sppd->effective_initial_paid;
            $remaining = $sppd->remaining_amount;

            $sumDaily += $daily;
            $sumPocket += $pocket;
            $sumAccommodation += $accommodation;
            $sumTransport += $transport;
            $sumRepresentation += $representation;
            $sumGrand += $grand;
            $sumInitial += $initial;
            $sumRemaining += $remaining;

            $employeeNames = $sppd->participants
                ->pluck('employee_name')
                ->filter()
                ->implode('; ');

            $writer->addRow(Row::fromValuesWithStyles([
                $index + 1,
                $sppd->letter_number,
                $sppd->classification_code,
                $sppd->issued_date->format('d/m/Y'),
                $sppd->formattedBkuPeriod(),
                $sppd->hasBasis() ? $sppd->formattedBasisText() : '-',
                $sppd->activity_name,
                $sppd->academic_year ?? '-',
                $sppd->destination_name,
                $sppd->formattedDestinationRegion(),
                $sppd->departure_date->format('d/m/Y'),
                $sppd->return_date->format('d/m/Y'),
                $sppd->event_time ?? '-',
                $sppd->duration_days,
                $sppd->participants->count(),
                $employeeNames !== '' ? $employeeNames : '-',
                $daily,
                $pocket,
                $accommodation,
                $transport,
                $representation,
                $grand,
                $initial,
                $remaining,
                $sppd->budget_account ?? '-',
                $sppd->status->getLabel(),
            ], null, [
                0 => $centerStyle,
                13 => $centerStyle,
                14 => $centerStyle,
                16 => $currencyStyle,
                17 => $currencyStyle,
                18 => $currencyStyle,
                19 => $currencyStyle,
                20 => $currencyStyle,
                21 => $currencyStyle,
                22 => $currencyStyle,
                23 => $currencyStyle,
                25 => $centerStyle,
            ]));
        }

        $writer->addRow(Row::fromValuesWithStyles([
            '',
            'JUMLAH TOTAL',
            '',
            '',
            '',
            '',
            '',
            '',
            '',
            '',
            '',
            '',
            '',
            '',
            '',
            '',
            $sumDaily,
            $sumPocket,
            $sumAccommodation,
            $sumTransport,
            $sumRepresentation,
            $sumGrand,
            $sumInitial,
            $sumRemaining,
            '',
            '',
        ], $totalStyle, [
            16 => $currencyTotalStyle,
            17 => $currencyTotalStyle,
            18 => $currencyTotalStyle,
            19 => $currencyTotalStyle,
            20 => $currencyTotalStyle,
            21 => $currencyTotalStyle,
            22 => $currencyTotalStyle,
            23 => $currencyTotalStyle,
        ]));
    }

    /**
     * @param  Collection<int, Sppd>  $sppds
     */
    private static function writeParticipantSheet(
        Writer $writer,
        Collection $sppds,
        Style $headerStyle,
        Style $totalStyle,
        Style $currencyStyle,
        Style $currencyTotalStyle,
        Style $centerStyle,
    ): void {
        $writer->getCurrentSheet()->setName('Rincian per Pegawai');

        $writer->addRow(Row::fromValues([
            'No',
            'Nomor Surat',
            'Tgl Berangkat',
            'Nama Kegiatan',
            'Instansi / Tujuan',
            'Nama Pegawai',
            'NIP / NUPTK',
            'Pangkat / Golongan',
            'Jabatan',
            'Koordinator',
            'Tarif Harian (Rp)',
            'Hari (Harian)',
            'Jumlah Uang Harian (Rp)',
            'Uang Saku (Rp)',
            'Hotel / Penginapan',
            'Tarif Penginapan (Rp)',
            'Hari (Penginapan)',
            'Jumlah Penginapan (Rp)',
            'BBM (Rp)',
            'Tol (Rp)',
            'Tiket / Travel (Rp)',
            'Total Transportasi (Rp)',
            'Representatif (Rp)',
            'Total per Pegawai (Rp)',
            'Status',
        ], $headerStyle));

        $rowNum = 0;
        $sumDaily = 0;
        $sumPocket = 0;
        $sumAccommodation = 0;
        $sumBbm = 0;
        $sumToll = 0;
        $sumTicket = 0;
        $sumTransport = 0;
        $sumRepresentation = 0;
        $sumTotal = 0;

        foreach ($sppds as $sppd) {
            foreach ($sppd->participants as $participant) {
                $rowNum++;
                $sumDaily += $participant->daily_total;
                $sumPocket += $participant->pocket_money_total;
                $sumAccommodation += $participant->accommodation_total;
                $sumBbm += $participant->bbm_cost;
                $sumToll += $participant->toll_cost;
                $sumTicket += $participant->ticket_cost;
                $sumTransport += $participant->transport_cost;
                $sumRepresentation += $participant->representation_cost;
                $sumTotal += $participant->total_cost;

                $writer->addRow(Row::fromValuesWithStyles([
                    $rowNum,
                    $sppd->letter_number,
                    $sppd->departure_date->format('d/m/Y'),
                    $sppd->activity_name,
                    $sppd->destination_name,
                    $participant->employee_name,
                    $participant->employee_nip ?? '-',
                    $participant->employee_rank_grade ?? '-',
                    $participant->employee_position ?? '-',
                    $participant->is_coordinator ? 'Ya' : 'Tidak',
                    $participant->daily_rate,
                    $participant->daily_days,
                    $participant->daily_total,
                    $participant->pocket_money_total,
                    $participant->hotel_name ?? '-',
                    $participant->accommodation_rate,
                    $participant->accommodation_days,
                    $participant->accommodation_total,
                    $participant->bbm_cost,
                    $participant->toll_cost,
                    $participant->ticket_cost,
                    $participant->transport_cost,
                    $participant->representation_cost,
                    $participant->total_cost,
                    $sppd->status->getLabel(),
                ], null, [
                    0 => $centerStyle,
                    9 => $centerStyle,
                    10 => $currencyStyle,
                    11 => $centerStyle,
                    12 => $currencyStyle,
                    13 => $currencyStyle,
                    15 => $currencyStyle,
                    16 => $centerStyle,
                    17 => $currencyStyle,
                    18 => $currencyStyle,
                    19 => $currencyStyle,
                    20 => $currencyStyle,
                    21 => $currencyStyle,
                    22 => $currencyStyle,
                    23 => $currencyStyle,
                    24 => $centerStyle,
                ]));
            }
        }

        $writer->addRow(Row::fromValuesWithStyles([
            '',
            'JUMLAH TOTAL',
            '',
            '',
            '',
            '',
            '',
            '',
            '',
            '',
            '',
            '',
            $sumDaily,
            $sumPocket,
            '',
            '',
            '',
            $sumAccommodation,
            $sumBbm,
            $sumToll,
            $sumTicket,
            $sumTransport,
            $sumRepresentation,
            $sumTotal,
            '',
        ], $totalStyle, [
            12 => $currencyTotalStyle,
            13 => $currencyTotalStyle,
            17 => $currencyTotalStyle,
            18 => $currencyTotalStyle,
            19 => $currencyTotalStyle,
            20 => $currencyTotalStyle,
            21 => $currencyTotalStyle,
            22 => $currencyTotalStyle,
            23 => $currencyTotalStyle,
        ]));
    }
}
