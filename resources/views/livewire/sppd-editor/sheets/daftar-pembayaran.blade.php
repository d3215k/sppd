@php
    use App\Support\Terbilang;
    use Illuminate\Support\Facades\Storage;

    $minRows = max($settings->payment_list_min_rows, count($participants));
    $dailyTotal = $this->getTotalDailyAllowance();
    $coordinator = $this->getCoordinator();
    $formatRp = static fn (int $amount): string => 'Rp'.number_format($amount, 0, ',', '.');
@endphp

<div class="sppd-paper sppd-paper-portrait">
    @include('sppd.print.partials.kop-surat', ['settings' => $settings, 'landscape' => false])

    <div class="doc-title-block" style="margin-bottom: 14px;">
        <div class="doc-title">DAFTAR PEMBAYARAN UANG HARIAN BELANJA PERJALANAN DINAS</div>
        <div style="margin-top: 10px;"><strong>Pada Kegiatan :</strong></div>
        <div>{{ $this->formattedActivityHeading() }}</div>
    </div>

    @if (! $readOnly)
        <div style="margin-bottom: 6px;">
            <button type="button" wire:click="addParticipant" class="ed-mini-btn">+ Tambah Pegawai</button>
        </div>
    @endif

    <table class="bordered-table" style="font-size: 10pt;">
        <thead>
            <tr>
                <th style="width: 34px;">No</th>
                <th>NAMA</th>
                <th style="width: 118px;">PANGKAT /<br>GOLONGAN</th>
                <th style="width: 96px;">TARIF</th>
                <th style="width: 60px;">LAMA<br>(HARI)</th>
                <th style="width: 102px;">JUMLAH<br>YANG<br>DITERIMA</th>
                <th style="width: 104px;">TANDA<br>TANGAN<br>PENERIMA</th>
            </tr>
        </thead>
        <tbody>
            @for ($i = 0; $i < $minRows; $i++)
                @php
                    $row = $participants[$i] ?? null;
                    $rowDaily = $row !== null ? max(0, (int) $row['daily_rate']) * max(0, (int) $row['daily_days']) : 0;
                @endphp
                <tr wire:key="dp-row-{{ $i }}">
                    <td class="text-center">{{ $i + 1 }}.</td>
                    <td>
                        @if ($row !== null)
                            @if ($readOnly)
                                {{ $row['employee_name'] }}
                            @else
                                <input type="text" wire:model.live.debounce.300ms="participants.{{ $i }}.employee_name" class="ed-in ed-in-full" placeholder="Nama pegawai">
                            @endif
                        @endif
                    </td>
                    <td class="text-center">
                        @if ($row !== null)
                            @if ($readOnly)
                                {{ $row['employee_rank_grade'] }}
                            @else
                                <input type="text" wire:model.live.debounce.300ms="participants.{{ $i }}.employee_rank_grade" class="ed-in ed-in-full ed-in-center" placeholder="Penata, III/d">
                            @endif
                        @endif
                    </td>
                    <td class="text-right">
                        @if ($row !== null)
                            @if ($readOnly)
                                {{ (int) $row['daily_rate'] > 0 ? $formatRp((int) $row['daily_rate']) : '' }}
                            @else
                                <input type="number" min="0" wire:model.live.debounce.300ms="participants.{{ $i }}.daily_rate" class="ed-in ed-in-full ed-in-right">
                            @endif
                        @endif
                    </td>
                    <td class="text-center">
                        @if ($row !== null)
                            @if ($readOnly)
                                {{ (int) $row['daily_days'] > 0 ? (int) $row['daily_days'] : '' }}
                            @else
                                <input type="number" min="0" wire:model.live.debounce.300ms="participants.{{ $i }}.daily_days" class="ed-in ed-in-full ed-in-center">
                            @endif
                        @endif
                    </td>
                    <td class="text-right">
                        {{ $rowDaily > 0 ? $formatRp($rowDaily) : '' }}
                    </td>
                    <td class="text-center" style="height: 30px;">
                        @if ($showDigitalSignature && $row !== null && filled($row['signature_image'] ?? null))
                            <img
                                src="{{ Storage::disk('public')->url((string) $row['signature_image']) }}"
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
                <div>{{ $settings->city_label }}, &nbsp; {{ $paymentDateLabel !== '' ? $paymentDateLabel : $bkuDateLabel }}</div>
                <div>Yang Menyerahkan,</div>
                <div>Koordinator</div>
                <div class="ttd-box">
                    @if ($showDigitalSignature && filled($coordinator['signature_image'] ?? null))
                        <img src="{{ Storage::disk('public')->url((string) $coordinator['signature_image']) }}" alt="TTD Koordinator" class="ttd-img">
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
