@php
    use App\Support\Terbilang;
    use Illuminate\Support\Facades\Storage;

    $issuedDate = $sppd->issued_date->copy()->locale('id')->translatedFormat('d F Y');
    $departureDate = $sppd->departure_date->copy()->locale('id')->translatedFormat('d F Y');
    $returnDate = $sppd->return_date->copy()->locale('id')->translatedFormat('d F Y');

    $treasurerTitle = $sppd->signer('treasurer_title', $settings->treasurer_title);
    $treasurerName = $sppd->signer('treasurer_name', $settings->treasurer_name);
    $treasurerNip = $sppd->signer('treasurer_nip', $settings->treasurer_nip);
    $coordinator = $sppd->coordinator;

    $participants = $sppd->participants;
    $dailyTotal = $sppd->total_daily_allowance;
    $pocketMoneyTotal = $sppd->total_pocket_money;
    $accommodationTotal = $sppd->total_accommodation;
    $sectionThreeTotal = $accommodationTotal + $pocketMoneyTotal;
    $transportTotal = $sppd->total_transport;
    $representationTotal = $sppd->total_representation;
    $grandTotal = $sppd->grand_total;

    $formatRp = static fn (int $amount): string => 'Rp'.number_format($amount, 0, ',', '.');
@endphp

<section class="sheet sheet-portrait">
    @include('sppd.print.partials.kop-surat', ['settings' => $settings, 'landscape' => false])

    <div class="doc-title-block" style="margin-bottom: 10px;">
        <div class="doc-title">RINCIAN BIAYA PERJALANAN DINAS</div>
    </div>

    <table class="kv-table" style="margin-bottom: 8px;">
        <tr>
            <td style="width: 145px;">Nomor Surat Tugas</td>
            <td style="width: 14px;">:</td>
            <td>{{ $sppd->letter_number }}</td>
        </tr>
        <tr>
            <td>Tanggal Surat Tugas</td>
            <td>:</td>
            <td>{{ $issuedDate }}</td>
        </tr>
        <tr>
            <td>Tanggal BKU</td>
            <td>:</td>
            <td>{{ $sppd->formattedBkuPeriod() }}</td>
        </tr>
    </table>

    <table class="bordered-table rincian-table">
        <thead>
            <tr>
                <th style="width: 34px;">No</th>
                <th>Perincian Biaya</th>
                <th style="width: 112px;">Jumlah</th>
                <th style="width: 96px;">Keterangan</th>
            </tr>
        </thead>
        <tbody>
            {{-- 1. KEGIATAN --}}
            <tr>
                <td class="text-center" style="vertical-align: top;">1.</td>
                <td>
                    <strong><em>Kegiatan :</em></strong><br>
                    {{ $sppd->formattedActivityHeading() }} pada tanggal {{ $departureDate }} s.d {{ $returnDate }}
                    ({{ $sppd->duration_days }} hari), ke {{ $sppd->destination_name }}
                    {{ $sppd->formattedDestinationRegion() }}
                </td>
                <td></td>
                <td></td>
            </tr>

            {{-- 2. UANG HARIAN --}}
            <tr>
                <td class="text-center" style="vertical-align: top;">2.</td>
                <td>
                    <strong><em>Uang Harian :</em></strong>
                    <table class="rincian-subtable">
                        @foreach ($participants as $participant)
                            <tr>
                                <td style="width: 56%;">a.n. {{ $participant->employee_name }}</td>
                                <td style="width: 24%; text-align: right;">
                                    {{ $participant->daily_rate > 0 ? $formatRp($participant->daily_rate) : '' }}
                                </td>
                                <td style="width: 20%; text-align: right;">
                                    x &nbsp; {{ $participant->daily_rate > 0 ? $participant->daily_days : '' }} &nbsp; hari
                                </td>
                            </tr>
                        @endforeach
                    </table>
                    <div class="subtotal-label"><strong><em>Jumlah Uang Harian</em></strong></div>
                </td>
                <td class="text-right" style="vertical-align: top;">
                    <div>&nbsp;</div>
                    @foreach ($participants as $participant)
                        <div>{{ $participant->daily_total > 0 ? $formatRp($participant->daily_total) : '' }}&nbsp;</div>
                    @endforeach
                    <div class="subtotal-val">{{ $dailyTotal > 0 ? $formatRp($dailyTotal) : '-' }}</div>
                </td>
                <td class="text-center" style="vertical-align: top;">
                    <div style="margin-top: 16px;">{{ $sppd->daily_allowance_note }}</div>
                </td>
            </tr>

            {{-- 3. UANG SAKU / PENGINAPAN / AKOMODASI / HOTEL --}}
            <tr>
                <td class="text-center" style="vertical-align: top;">3.</td>
                <td>
                    <strong><em>Uang Saku / Penginapan / Akomodasi / Hotel</em></strong>
                    <table class="rincian-subtable">
                        @foreach ($participants as $participant)
                            <tr>
                                <td style="width: 56%;">
                                    a.n. {{ $participant->employee_name }}
                                    @if (filled($participant->hotel_name))
                                        ({{ $participant->hotel_name }})
                                    @endif
                                </td>
                                <td style="width: 24%; text-align: right;">
                                    {{ $participant->accommodation_rate > 0 ? $formatRp($participant->accommodation_rate) : ($participant->pocket_money_rate > 0 ? $formatRp($participant->pocket_money_rate) : '') }}
                                </td>
                                <td style="width: 20%; text-align: right;">
                                    x &nbsp; {{ $participant->accommodation_days > 0 ? $participant->accommodation_days : ($participant->pocket_money_days > 0 ? $participant->pocket_money_days : '') }} &nbsp; hari
                                </td>
                            </tr>
                        @endforeach
                    </table>
                    <div class="subtotal-label"><strong><em>Jumlah Penginapan / Uang Saku</em></strong></div>
                </td>
                <td class="text-right" style="vertical-align: top;">
                    <div>&nbsp;</div>
                    @foreach ($participants as $participant)
                        @php $rowSectionThree = $participant->accommodation_total + $participant->pocket_money_total; @endphp
                        <div>{{ $rowSectionThree > 0 ? $formatRp($rowSectionThree) : '' }}&nbsp;</div>
                    @endforeach
                    <div class="subtotal-val">{{ $sectionThreeTotal > 0 ? $formatRp($sectionThreeTotal) : '' }}</div>
                </td>
                <td class="text-center" style="vertical-align: top;">
                    <div style="margin-top: 16px;">{{ $sppd->accommodation_note }}</div>
                </td>
            </tr>

            {{-- 4. TRANSPORTASI / BBM / TOLL --}}
            <tr>
                <td class="text-center" style="vertical-align: top;">4.</td>
                <td>
                    <strong><em>Transportasi / BBM / Toll</em></strong>
                    <table class="rincian-subtable">
                        @foreach ($participants as $participant)
                            <tr>
                                <td>a.n. {{ $participant->employee_name }}</td>
                            </tr>
                        @endforeach
                    </table>
                    <div class="subtotal-label"><strong><em>Jumlah Biaya Transportasi / BBM</em></strong></div>
                </td>
                <td class="text-right" style="vertical-align: top;">
                    <div>&nbsp;</div>
                    @foreach ($participants as $participant)
                        <div>{{ $participant->transport_cost > 0 ? $formatRp($participant->transport_cost) : '' }}&nbsp;</div>
                    @endforeach
                    <div class="subtotal-val">{{ $transportTotal > 0 ? $formatRp($transportTotal) : '' }}</div>
                </td>
                <td class="text-center" style="vertical-align: top;">
                    <div style="margin-top: 16px;">{{ $sppd->transport_note }}</div>
                </td>
            </tr>

            @if ($representationTotal > 0)
                {{-- 5. UANG REPRESENTATIF --}}
                <tr>
                    <td class="text-center" style="vertical-align: top;">5.</td>
                    <td>
                        <strong><em>Uang Representatif</em></strong>
                        <table class="rincian-subtable">
                            @foreach ($participants as $participant)
                                @if ($participant->representation_cost > 0)
                                    <tr>
                                        <td>a.n. {{ $participant->employee_name }}</td>
                                    </tr>
                                @endif
                            @endforeach
                        </table>
                        <div class="subtotal-label"><strong><em>Jumlah Uang Representatif</em></strong></div>
                    </td>
                    <td class="text-right" style="vertical-align: top;">
                        <div>&nbsp;</div>
                        @foreach ($participants as $participant)
                            @if ($participant->representation_cost > 0)
                                <div>{{ $formatRp($participant->representation_cost) }}&nbsp;</div>
                            @endif
                        @endforeach
                        <div class="subtotal-val">{{ $formatRp($representationTotal) }}</div>
                    </td>
                    <td></td>
                </tr>
            @endif

            {{-- JUMLAH TOTAL --}}
            <tr>
                <td colspan="2" class="text-right"><strong><em>Jumlah Total</em></strong></td>
                <td class="text-right"><strong>{{ $formatRp($grandTotal) }}</strong></td>
                <td></td>
            </tr>

            {{-- TERBILANG --}}
            <tr>
                <td colspan="4" class="text-center">
                    <strong><em>Terbilang : {{ Terbilang::rupiah($grandTotal) }}</em></strong>
                </td>
            </tr>
        </tbody>
    </table>

    <table class="signature-grid" style="margin-top: 24px;">
        <tr>
            <td style="width: 50%; vertical-align: top; padding-top: 18px;">
                <div>Telah dibayar sejumlah :</div>
                <div>{{ $formatRp($grandTotal) }}</div>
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
            <td style="width: 50%; vertical-align: top;">
                <div>{{ $settings->city_label }}, &nbsp; {{ $sppd->formattedPaymentPeriod() }}</div>
                <div>Telah menerima jumlah uang sebesar :</div>
                <div>{{ $formatRp($grandTotal) }}</div>
                <div>Yang menerima</div>
                <div class="ttd-box">
                    @if ($showDigitalSignature && filled($coordinator?->employee?->signature_image))
                        <img src="{{ Storage::disk('public')->url($coordinator->employee->signature_image) }}" alt="TTD Penerima" class="ttd-img">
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
