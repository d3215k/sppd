@php
    use App\Support\Terbilang;
    use Illuminate\Support\Facades\Storage;

    $participants = $sppd->participants->values();
    $minRows = max($settings->payment_list_min_rows, $participants->count());
    $dailyTotal = $sppd->total_daily_allowance;

    $treasurerTitle = $sppd->signer('treasurer_title', $settings->treasurer_title);
    $treasurerName = $sppd->signer('treasurer_name', $settings->treasurer_name);
    $treasurerNip = $sppd->signer('treasurer_nip', $settings->treasurer_nip);
    $coordinator = $sppd->coordinator;

    $formatRp = static fn (int $amount): string => 'Rp'.number_format($amount, 0, ',', '.');
@endphp

<section class="sheet sheet-portrait">
    @include('sppd.print.partials.kop-surat', ['settings' => $settings, 'landscape' => false])

    <div class="doc-title-block" style="margin-bottom: 14px;">
        <div class="doc-title">DAFTAR PEMBAYARAN UANG HARIAN BELANJA PERJALANAN DINAS</div>
        <div style="margin-top: 10px;"><strong>Pada Kegiatan :</strong></div>
        <div>{{ $sppd->formattedActivityHeading() }}</div>
    </div>

    <table class="bordered-table payment-list-table">
        <thead>
            <tr>
                <th style="width: 34px;">No</th>
                <th>NAMA</th>
                <th style="width: 118px;">PANGKAT /<br>GOLONGAN</th>
                <th style="width: 88px;">TARIF</th>
                <th style="width: 62px;">LAMA<br>(HARI)</th>
                <th style="width: 96px;">JUMLAH<br>YANG<br>DITERIMA</th>
                <th style="width: 108px;">TANDA<br>TANGAN<br>PENERIMA</th>
            </tr>
        </thead>
        <tbody>
            @for ($i = 0; $i < $minRows; $i++)
                @php $participant = $participants->get($i); @endphp
                <tr>
                    <td class="text-center">{{ $i + 1 }}.</td>
                    <td>{{ $participant?->employee_name ?? '' }}</td>
                    <td class="text-center">{{ $participant?->employee_rank_grade ?? '' }}</td>
                    <td class="text-right">
                        @if ($participant && $participant->daily_rate > 0)
                            {{ $formatRp($participant->daily_rate) }}
                        @endif
                    </td>
                    <td class="text-center">
                        @if ($participant && $participant->daily_days > 0)
                            {{ $participant->daily_days }}
                        @endif
                    </td>
                    <td class="text-right">
                        @if ($participant && $participant->daily_total > 0)
                            {{ $formatRp($participant->daily_total) }}
                        @endif
                    </td>
                    <td class="text-center" style="height: 30px;">
                        @if ($showDigitalSignature && $participant && filled($participant->employee?->signature_image))
                            <img
                                src="{{ Storage::disk('public')->url($participant->employee->signature_image) }}"
                                alt="TTD"
                                style="max-height: 24px; max-width: 80px; object-fit: contain;"
                            >
                        @endif
                    </td>
                </tr>
            @endfor
            <tr>
                <td colspan="5" class="text-center"><strong>JUMLAH</strong></td>
                <td class="text-right"><strong>{{ $formatRp($dailyTotal) }}</strong></td>
                <td></td>
            </tr>
            <tr>
                <td colspan="7" class="text-center">
                    <strong><em>Terbilang : {{ Terbilang::rupiah($dailyTotal) }}</em></strong>
                </td>
            </tr>
        </tbody>
    </table>

    <table class="signature-grid" style="margin-top: 28px;">
        <tr>
            <td style="width: 52%; vertical-align: top; padding-top: 18px;">
                <div>{{ $treasurerTitle }}</div>
                <div class="ttd-box">
                    @if ($showDigitalSignature && filled($settings->treasurer_signature_image))
                        <img src="{{ Storage::disk('public')->url($settings->treasurer_signature_image) }}" alt="TTD Bendahara" class="ttd-img">
                    @endif
                </div>
                <div><strong>{{ $treasurerName }}</strong></div>
                @if (filled($treasurerNip))
                    <div>NIP. {{ $treasurerNip }}</div>
                @endif
            </td>
            <td style="width: 48%; vertical-align: top;">
                <div>{{ $settings->city_label }}, &nbsp; {{ $sppd->formattedPaymentPeriod() }}</div>
                <div>Yang Menyerahkan,</div>
                <div>Koordinator</div>
                <div class="ttd-box">
                    @if ($showDigitalSignature && filled($coordinator?->employee?->signature_image))
                        <img src="{{ Storage::disk('public')->url($coordinator->employee->signature_image) }}" alt="TTD Koordinator" class="ttd-img">
                    @endif
                </div>
                <div><strong>{{ $coordinator?->employee_name }}</strong></div>
                @if (filled($coordinator?->employee_nip))
                    <div>NIP. {{ $coordinator->employee_nip }}</div>
                @endif
            </td>
        </tr>
    </table>
</section>
