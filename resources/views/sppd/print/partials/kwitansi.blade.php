@php
    use App\Support\Terbilang;
    use Illuminate\Support\Facades\Storage;

    $dailyTotal = $sppd->total_daily_allowance;
    $accommodationTotal = $sppd->total_accommodation;
    $transportTotal = $sppd->total_transport;
    $grandTotal = $sppd->grand_total;

    $treasurerTitle = $sppd->signer('treasurer_title', $settings->treasurer_title);
    $treasurerName = $sppd->signer('treasurer_name', $settings->treasurer_name);
    $treasurerNip = $sppd->signer('treasurer_nip', $settings->treasurer_nip);
    $principalFullTitle = $sppd->signer('principal_full_title', $settings->principal_full_title);
    $principalName = $sppd->signer('principal_name', $settings->principal_name);
    $principalNip = $sppd->signer('principal_nip', $settings->principal_nip);
    $coordinator = $sppd->coordinator;

    $formatRp = static fn (int $amount): string => 'Rp'.number_format($amount, 0, ',', '.');
@endphp

<section class="sheet sheet-portrait">
    @include('sppd.print.partials.kop-surat', ['settings' => $settings, 'landscape' => false])

    <div class="doc-title-block" style="margin-bottom: 18px;">
        <div class="doc-title">KWITANSI (TANDA BUKTI PEMBAYARAN)</div>
    </div>

    <table class="kwitansi-table">
        <tr>
            <td class="kw-label">Sudah terima dari</td>
            <td class="kw-box"><strong>: {{ $treasurerTitle }}</strong></td>
        </tr>
        <tr>
            <td class="kw-label">Banyaknya</td>
            <td class="kw-box">: {{ $formatRp($grandTotal) }}</td>
        </tr>
        <tr>
            <td class="kw-label">Terbilang</td>
            <td class="kw-box">: {{ Terbilang::rupiah($grandTotal) }}</td>
        </tr>
        <tr>
            <td class="kw-label" style="vertical-align: top; padding-top: 8px;">Yaitu untuk</td>
            <td class="kw-box kw-purpose-box">
                : {{ $sppd->formattedActivityHeading() }} ke {{ $sppd->destination_name }} {{ $sppd->formattedDestinationRegion() }}
            </td>
        </tr>
    </table>

    <div style="margin: 20px 0 28px 148px;">
        <div style="font-style: italic; margin-bottom: 12px;">(Rincian Tanda Terima Terlampir)</div>
        <table class="kv-table" style="width: 85%;">
            <tr>
                <td style="width: 24px;">1.</td>
                <td style="width: 210px;">Uang Harian</td>
                <td style="width: 14px;">:</td>
                <td>{{ $dailyTotal > 0 ? $formatRp($dailyTotal) : '-' }}</td>
            </tr>
            <tr>
                <td>2.</td>
                <td>Penginapan / Akomodasi</td>
                <td>:</td>
                <td>{{ $accommodationTotal > 0 ? $formatRp($accommodationTotal) : '-' }}</td>
            </tr>
            <tr>
                <td>3.</td>
                <td>Transportasi / BBM</td>
                <td>:</td>
                <td>{{ $transportTotal > 0 ? $formatRp($transportTotal) : '-' }}</td>
            </tr>
        </table>
    </div>

    <table class="signature-grid" style="margin-top: 24px;">
        <tr>
            <td style="width: 50%; text-align: center; vertical-align: top;">
                <div>Telah Lunas Dibayar :</div>
                <div>{{ $treasurerTitle }}</div>
                <div class="ttd-box" style="margin: 6px auto;">
                    @if ($showDigitalSignature && filled($settings->treasurer_signature_image))
                        <img src="{{ Storage::disk('public')->url($settings->treasurer_signature_image) }}" alt="TTD Bendahara" class="ttd-img" style="margin: 0 auto;">
                    @endif
                </div>
                <div><strong>{{ $treasurerName }}</strong></div>
                @if (filled($treasurerNip))
                    <div>NIP. {{ $treasurerNip }}</div>
                @endif
            </td>
            <td style="width: 50%; text-align: center; vertical-align: top;">
                <div>&nbsp;</div>
                <div>Yang menerima</div>
                <div class="ttd-box" style="margin: 6px auto;">
                    @if ($showDigitalSignature && filled($coordinator?->employee?->signature_image))
                        <img src="{{ Storage::disk('public')->url($coordinator->employee->signature_image) }}" alt="TTD Penerima" class="ttd-img" style="margin: 0 auto;">
                    @endif
                </div>
                <div><strong>{{ $coordinator?->employee_name }}</strong></div>
                @if (filled($coordinator?->employee_nip))
                    <div>NIP. {{ $coordinator->employee_nip }}</div>
                @endif
            </td>
        </tr>
    </table>

    <div style="text-align: center; margin-top: 26px;">
        <div>Mengetahui dan Menyetujui :</div>
        <div>{{ $principalFullTitle }}</div>
        <div class="ttd-box" style="margin: 6px auto;">
            @if ($showDigitalSignature && filled($settings->school_stamp_image))
                <img src="{{ Storage::disk('public')->url($settings->school_stamp_image) }}" alt="Stempel" class="stamp-img" style="left: 50%; transform: translateX(-80%);">
            @endif
            @if ($showDigitalSignature && filled($settings->principal_signature_image))
                <img src="{{ Storage::disk('public')->url($settings->principal_signature_image) }}" alt="TTD" class="ttd-img" style="margin: 0 auto;">
            @endif
        </div>
        <div><strong>{{ $principalName }}</strong></div>
        @if (filled($principalNip))
            <div>NIP . {{ $principalNip }}</div>
        @endif
    </div>
</section>
