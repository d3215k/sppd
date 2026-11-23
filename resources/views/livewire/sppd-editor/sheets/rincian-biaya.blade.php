@php
    use App\Support\Terbilang;
    use Illuminate\Support\Facades\Storage;

    $dailyTotal = $this->getTotalDailyAllowance();
    $pocketMoneyTotal = $this->getTotalPocketMoney();
    $accommodationTotal = $this->getTotalAccommodation();
    $sectionThreeTotal = $accommodationTotal + $pocketMoneyTotal;
    $transportTotal = $this->getTotalTransport();
    $representationTotal = $this->getTotalRepresentation();
    $grandTotal = $this->getGrandTotal();
    $coordinator = $this->getCoordinator();
    $formatRp = static fn (int $amount): string => 'Rp'.number_format($amount, 0, ',', '.');
@endphp

<div class="sppd-paper sppd-paper-portrait">
    @include('sppd.print.partials.kop-surat', ['settings' => $settings, 'landscape' => false])

    <div class="doc-title-block" style="margin-bottom: 10px;">
        <div class="doc-title">RINCIAN BIAYA PERJALANAN DINAS</div>
    </div>

    <table class="kv-table" style="margin-bottom: 8px;">
        <tr>
            <td style="width: 145px;">Nomor Surat Tugas</td>
            <td style="width: 14px;">:</td>
            <td>{{ $letterNumber }}</td>
        </tr>
        <tr>
            <td>Tanggal Surat Tugas</td>
            <td>:</td>
            <td>{{ $this->formatDateId($issuedDate) }}</td>
        </tr>
        <tr>
            <td>Tanggal BKU</td>
            <td>:</td>
            <td>
                @if ($readOnly)
                    {{ $bkuDateLabel }}
                @else
                    <input type="text" wire:model.live.debounce.300ms="bkuDateLabel" class="ed-in" style="width: 180px;" placeholder="November 2026">
                @endif
            </td>
        </tr>
    </table>

    <table class="bordered-table rincian-table">
        <thead>
            <tr>
                <th style="width: 34px;">No</th>
                <th>Perincian Biaya</th>
                <th style="width: 118px;">Jumlah</th>
                <th style="width: 102px;">Keterangan</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td class="text-center" style="vertical-align: top;">1.</td>
                <td>
                    <strong><em>Kegiatan :</em></strong><br>
                    {{ $this->formattedActivityHeading() }} pada tanggal {{ $this->formatDateId($departureDate) }}
                    s.d {{ $this->formatDateId($returnDate) }} ({{ $durationDays }} hari), ke {{ $destinationName }}
                    {{ $this->formattedDestinationRegion() }}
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
                        @foreach ($participants as $i => $row)
                            @php $rowDaily = max(0, (int) $row['daily_rate']) * max(0, (int) $row['daily_days']); @endphp
                            <tr wire:key="rb-daily-{{ $i }}">
                                <td style="width: 50%;">a.n. {{ $row['employee_name'] !== '' ? $row['employee_name'] : '...' }}</td>
                                <td style="width: 28%; text-align: right;">
                                    @if ($readOnly)
                                        {{ (int) $row['daily_rate'] > 0 ? $formatRp((int) $row['daily_rate']) : '' }}
                                    @else
                                        Rp<input type="number" min="0" wire:model.live.debounce.300ms="participants.{{ $i }}.daily_rate" class="ed-in ed-in-right" style="width: 82px;">
                                    @endif
                                </td>
                                <td style="width: 22%; text-align: right;">
                                    x
                                    @if ($readOnly)
                                        {{ (int) $row['daily_rate'] > 0 ? (int) $row['daily_days'] : '' }}
                                    @else
                                        <input type="number" min="0" wire:model.live.debounce.300ms="participants.{{ $i }}.daily_days" class="ed-in ed-in-center" style="width: 36px;">
                                    @endif
                                    hari
                                </td>
                            </tr>
                        @endforeach
                    </table>
                    <div class="subtotal-label"><strong><em>Jumlah Uang Harian</em></strong></div>
                </td>
                <td class="text-right" style="vertical-align: top;">
                    <div>&nbsp;</div>
                    @foreach ($participants as $row)
                        @php $rowDaily = max(0, (int) $row['daily_rate']) * max(0, (int) $row['daily_days']); @endphp
                        <div style="padding: 2px 0;">{{ $rowDaily > 0 ? $formatRp($rowDaily) : '' }}&nbsp;</div>
                    @endforeach
                    <div class="subtotal-val">{{ $dailyTotal > 0 ? $formatRp($dailyTotal) : '-' }}</div>
                </td>
                <td class="text-center" style="vertical-align: top;">
                    <div style="margin-top: 14px;">
                        @if ($readOnly)
                            {{ $dailyAllowanceNote }}
                        @else
                            <input type="text" wire:model.live.debounce.300ms="dailyAllowanceNote" class="ed-in ed-in-full ed-in-center" placeholder="Terlampir">
                        @endif
                    </div>
                </td>
            </tr>

            {{-- 3. PENGINAPAN / UANG SAKU --}}
            <tr>
                <td class="text-center" style="vertical-align: top;">3.</td>
                <td>
                    <strong><em>Uang Saku / Penginapan / Akomodasi / Hotel</em></strong>
                    <table class="rincian-subtable">
                        @foreach ($participants as $i => $row)
                            <tr wire:key="rb-acc-{{ $i }}">
                                <td style="width: 50%;">a.n. {{ $row['employee_name'] !== '' ? $row['employee_name'] : '...' }}</td>
                                <td style="width: 28%; text-align: right;">
                                    @if ($readOnly)
                                        {{ (int) $row['accommodation_rate'] > 0 ? $formatRp((int) $row['accommodation_rate']) : '' }}
                                    @else
                                        Rp<input type="number" min="0" wire:model.live.debounce.300ms="participants.{{ $i }}.accommodation_rate" class="ed-in ed-in-right" style="width: 82px;">
                                    @endif
                                </td>
                                <td style="width: 22%; text-align: right;">
                                    x
                                    @if ($readOnly)
                                        {{ (int) $row['accommodation_days'] > 0 ? (int) $row['accommodation_days'] : '' }}
                                    @else
                                        <input type="number" min="0" wire:model.live.debounce.300ms="participants.{{ $i }}.accommodation_days" class="ed-in ed-in-center" style="width: 36px;">
                                    @endif
                                    hari
                                </td>
                            </tr>
                        @endforeach
                    </table>
                    <div class="subtotal-label"><strong><em>Jumlah Penginapan / Akomodasi</em></strong></div>
                </td>
                <td class="text-right" style="vertical-align: top;">
                    <div>&nbsp;</div>
                    @foreach ($participants as $row)
                        @php
                            $rowAcc = max(0, (int) $row['accommodation_rate']) * max(0, (int) $row['accommodation_days']);
                            $rowPocket = max(0, (int) ($row['pocket_money_rate'] ?? 0)) * max(0, (int) ($row['pocket_money_days'] ?? 0));
                            $rowSecThree = $rowAcc + $rowPocket;
                        @endphp
                        <div style="padding: 2px 0;">{{ $rowSecThree > 0 ? $formatRp($rowSecThree) : '' }}&nbsp;</div>
                    @endforeach
                    <div class="subtotal-val">{{ $sectionThreeTotal > 0 ? $formatRp($sectionThreeTotal) : '' }}</div>
                </td>
                <td class="text-center" style="vertical-align: top;">
                    <div style="margin-top: 14px;">
                        @if ($readOnly)
                            {{ $accommodationNote }}
                        @else
                            <input type="text" wire:model.live.debounce.300ms="accommodationNote" class="ed-in ed-in-full ed-in-center" placeholder="-">
                        @endif
                    </div>
                </td>
            </tr>

            {{-- 4. TRANSPORTASI / BBM / TOLL --}}
            <tr>
                <td class="text-center" style="vertical-align: top;">4.</td>
                <td>
                    <strong><em>Transportasi / BBM / Toll</em></strong>
                    <table class="rincian-subtable">
                        @foreach ($participants as $i => $row)
                            <tr wire:key="rb-tr-{{ $i }}">
                                <td>a.n. {{ $row['employee_name'] !== '' ? $row['employee_name'] : '...' }}</td>
                            </tr>
                        @endforeach
                    </table>
                    <div class="subtotal-label"><strong><em>Jumlah Biaya Transportasi / BBM</em></strong></div>
                </td>
                <td class="text-right" style="vertical-align: top;">
                    <div>&nbsp;</div>
                    @foreach ($participants as $i => $row)
                        <div style="padding: 2px 0;" wire:key="rb-tr-val-{{ $i }}">
                            @if ($readOnly)
                                {{ (int) $row['transport_cost'] > 0 ? $formatRp((int) $row['transport_cost']) : '' }}&nbsp;
                            @else
                                Rp<input type="number" min="0" wire:model.live.debounce.300ms="participants.{{ $i }}.transport_cost" class="ed-in ed-in-right" style="width: 82px;">
                            @endif
                        </div>
                    @endforeach
                    <div class="subtotal-val">{{ $transportTotal > 0 ? $formatRp($transportTotal) : '' }}</div>
                </td>
                <td class="text-center" style="vertical-align: top;">
                    <div style="margin-top: 14px;">
                        @if ($readOnly)
                            {{ $transportNote }}
                        @else
                            <input type="text" wire:model.live.debounce.300ms="transportNote" class="ed-in ed-in-full ed-in-center" placeholder="-">
                        @endif
                    </div>
                </td>
            </tr>

            <tr>
                <td colspan="2" class="text-right"><strong><em>Jumlah Total</em></strong></td>
                <td class="text-right"><strong>{{ $formatRp($grandTotal) }}</strong></td>
                <td></td>
            </tr>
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
                <div>
                    @if ($readOnly)
                        {{ $treasurerTitle }}
                    @else
                        <input type="text" wire:model.live.debounce.300ms="treasurerTitle" class="ed-in" style="width: 240px;">
                    @endif
                </div>
                <div class="ttd-box">
                    @if ($showDigitalSignature && filled($settings->treasurer_signature_image))
                        <img src="{{ Storage::disk('public')->url($settings->treasurer_signature_image) }}" alt="TTD Bendahara" class="ttd-img">
                    @endif
                </div>
                <div>
                    @if ($readOnly)
                        <strong>{{ $treasurerName }}</strong>
                    @else
                        <input type="text" wire:model.live.debounce.300ms="treasurerName" class="ed-in ed-in-bold" style="width: 240px;">
                    @endif
                </div>
                <div>
                    NIP.
                    @if ($readOnly)
                        {{ $treasurerNip }}
                    @else
                        <input type="text" wire:model.live.debounce.300ms="treasurerNip" class="ed-in" style="width: 200px;">
                    @endif
                </div>
            </td>
            <td style="width: 50%; vertical-align: top;">
                <div>
                    {{ $settings->city_label }}, &nbsp;
                    @if ($readOnly)
                        {{ $paymentDateLabel !== '' ? $paymentDateLabel : $bkuDateLabel }}
                    @else
                        <input type="text" wire:model.live.debounce.300ms="paymentDateLabel" class="ed-in" style="width: 150px;" placeholder="November 2026">
                    @endif
                </div>
                <div>Telah menerima jumlah uang sebesar :</div>
                <div>{{ $formatRp($grandTotal) }}</div>
                <div>Yang menerima</div>
                <div class="ttd-box">
                    @if ($showDigitalSignature && filled($coordinator['signature_image'] ?? null))
                        <img src="{{ Storage::disk('public')->url((string) $coordinator['signature_image']) }}" alt="TTD Penerima" class="ttd-img">
                    @endif
                </div>
                <div><strong>{{ $coordinator['employee_name'] ?? '' }}</strong></div>
                @if (filled($coordinator['employee_nip'] ?? null))
                    <div>NIP. {{ $coordinator['employee_nip'] }}</div>
                @endif
            </td>
        </tr>
    </table>
</div>
