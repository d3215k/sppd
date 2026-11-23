@php
    use App\Support\Terbilang;
    use Illuminate\Support\Facades\Storage;

    $idx = array_key_exists($activeParticipantIndex, $participants) ? $activeParticipantIndex : 0;
    $participant = $participants[$idx] ?? null;
    $departureId = $this->formatDateId($departureDate);
    $returnId = $this->formatDateId($returnDate);
    $issuedId = $this->formatDateId($issuedDate);
@endphp

@if (count($participants) > 1)
    <div style="max-width: 330mm; margin: 0 auto 10px; display: flex; flex-wrap: wrap; gap: 6px; align-items: center;">
        <span style="font-size: 12px; font-weight: 600; color: #334155;">Lembar SPD Pegawai:</span>
        @foreach ($participants as $i => $row)
            <button
                type="button"
                wire:key="spd-emp-btn-{{ $i }}"
                wire:click="setActiveParticipant({{ $i }})"
                class="sppd-ed-btn {{ $idx === $i ? 'sppd-ed-btn-tab-active' : '' }}"
            >
                {{ $i + 1 }}. {{ $row['employee_name'] !== '' ? $row['employee_name'] : 'Pegawai '.($i + 1) }}
            </button>
        @endforeach
    </div>
@endif

<div class="sppd-paper sppd-paper-landscape">
    <div class="spd-columns">
        {{-- KIRI: DEPAN SPD --}}
        <div class="spd-left">
            @include('sppd.print.partials.kop-surat', ['settings' => $settings, 'landscape' => true])

            <div class="spd-meta-wrap">
                <table class="spd-meta-table">
                    <tr>
                        <td style="width: 72px;">Lembar Ke</td>
                        <td style="width: 10px;">:</td>
                        <td>
                            @if ($readOnly)
                                {{ $sheetNumber }}
                            @else
                                <input type="text" wire:model.live.debounce.300ms="sheetNumber" class="ed-in ed-in-full" placeholder="-">
                            @endif
                        </td>
                    </tr>
                    <tr>
                        <td>Kode Nomor</td>
                        <td>:</td>
                        <td>
                            @if ($readOnly)
                                <strong>{{ $classificationCode }}</strong>
                            @else
                                <input type="text" wire:model.live.debounce.300ms="classificationCode" class="ed-in ed-in-full ed-in-bold" placeholder="HM.02.07">
                            @endif
                        </td>
                    </tr>
                    <tr>
                        <td>Nomor</td>
                        <td>:</td>
                        <td>
                            @if ($readOnly)
                                <strong>{{ $sequenceNumber }}</strong>
                            @else
                                <input type="text" wire:model.live.debounce.300ms="sequenceNumber" class="ed-in ed-in-full ed-in-bold" placeholder="7127">
                            @endif
                        </td>
                    </tr>
                </table>
            </div>

            <div class="spd-title">SURAT PERJALANAN DINAS (SPD)</div>

            <table class="spd-main-table">
                <tr>
                    <td style="width: 44%;">Pengguna Anggaran/Kuasa Pengguna Anggaran</td>
                    <td style="width: 56%;">
                        @if ($readOnly)
                            <strong>{{ $paKpaTitle }}</strong>
                        @else
                            <input type="text" wire:model.live.debounce.300ms="paKpaTitle" class="ed-in ed-in-full ed-in-bold">
                        @endif
                    </td>
                </tr>
                <tr>
                    <td>Nama/NIP/NUPTK Pegawai yang diperintahkan</td>
                    <td>
                        @if ($readOnly)
                            <strong>{{ $participant['employee_name'] ?? '-' }}</strong><br>
                            {{ $participant['employee_nip'] ?? '' }}
                        @else
                            <input type="text" wire:model.live.debounce.300ms="participants.{{ $idx }}.employee_name" class="ed-in ed-in-full ed-in-bold" placeholder="Nama pegawai">
                            <input type="text" wire:model.live.debounce.300ms="participants.{{ $idx }}.employee_nip" class="ed-in ed-in-full" placeholder="NIP / NUPTK">
                        @endif
                    </td>
                </tr>
                <tr>
                    <td>
                        a. Pangkat dan golongan<br>
                        b. Jabatan<br>
                        c. Tingkat Biaya Perjalanan Dinas
                    </td>
                    <td>
                        @if ($readOnly)
                            {{ ($participant['employee_rank_grade'] ?? '') ?: '-' }}<br>
                            {{ ($participant['employee_position'] ?? '') ?: '-' }}<br>
                            {{ $participant['travel_cost_level'] ?? '' }}
                        @else
                            <input type="text" wire:model.live.debounce.300ms="participants.{{ $idx }}.employee_rank_grade" class="ed-in ed-in-full" placeholder="Penata, III/d"><br>
                            <input type="text" wire:model.live.debounce.300ms="participants.{{ $idx }}.employee_position" class="ed-in ed-in-full" placeholder="Guru Ahli Muda"><br>
                            <input type="text" wire:model.live.debounce.300ms="participants.{{ $idx }}.travel_cost_level" class="ed-in ed-in-full" placeholder="Tingkat biaya (opsional)">
                        @endif
                    </td>
                </tr>
                <tr>
                    <td>Maksud Perjalanan Dinas</td>
                    <td>
                        @if ($readOnly)
                            Untuk melaksanakan kegiatan {{ lcfirst(trim($activityName)) }}@if (filled($academicYear)) tahun pelajaran {{ $academicYear }}@endif.
                            Pada hari {{ $this->formattedScheduleLabel() }} ke {{ $destinationName }} {{ $destinationAddress }}.
                        @else
                            <textarea
                                wire:model.live.debounce.300ms="purposeOverride"
                                rows="3"
                                class="ed-in ed-textarea"
                                placeholder="Otomatis: Untuk melaksanakan kegiatan {{ lcfirst(trim($activityName)) }} {{ $academicYear ? 'tahun pelajaran '.$academicYear : '' }} ke {{ $destinationName }}..."
                            ></textarea>
                        @endif
                    </td>
                </tr>
                <tr>
                    <td>Alat angkutan/transportasi yang dipergunakan</td>
                    <td>
                        @if ($readOnly)
                            {{ $transportMode }}
                        @else
                            <input type="text" wire:model.live.debounce.300ms="transportMode" class="ed-in ed-in-full" placeholder="Kendaraan Umum/Pribadi">
                        @endif
                    </td>
                </tr>
                <tr>
                    <td>
                        a. Tempat berangkat<br>
                        b. Tempat tujuan
                    </td>
                    <td>
                        @if ($readOnly)
                            {{ $departurePlace }}<br>
                            {{ $destinationCity }}
                        @else
                            <input type="text" wire:model.live.debounce.300ms="departurePlace" class="ed-in ed-in-full" placeholder="Cibadak"><br>
                            <input type="text" wire:model.live.debounce.300ms="destinationCity" class="ed-in ed-in-full" placeholder="Bogor">
                        @endif
                    </td>
                </tr>
                <tr>
                    <td>
                        a. Lamanya Perjalanan Dinas<br>
                        b. Tanggal berangkat<br>
                        c. Tanggal harus Kembali/tiba di tempat baru*)
                    </td>
                    <td>
                        {{ Terbilang::days($durationDays) }}<br>
                        @if ($readOnly)
                            {{ $departureId }}<br>
                            {{ $returnId }}
                        @else
                            <x-sppd-editor.date model="departureDate" :display="$departureId" placeholder="Tanggal berangkat" /><br>
                            <x-sppd-editor.date model="returnDate" :display="$returnId" placeholder="Tanggal kembali" />
                        @endif
                    </td>
                </tr>
                <tr>
                    <td>
                        Pembebanan Anggaran<br><br>
                        a. Instansi
                    </td>
                    <td>
                        <br><br>
                        @if ($readOnly)
                            {{ $budgetAgency }}
                        @else
                            <input type="text" wire:model.live.debounce.300ms="budgetAgency" class="ed-in ed-in-full" placeholder="Instansi pembebanan">
                        @endif
                    </td>
                </tr>
                <tr>
                    <td>b. Akun / Mata Anggaran</td>
                    <td>
                        @if ($readOnly)
                            {{ $budgetAccount }}
                        @else
                            <input type="text" wire:model.live.debounce.300ms="budgetAccount" class="ed-in ed-in-full" placeholder="Kode MAK">
                        @endif
                    </td>
                </tr>
                <tr>
                    <td>Keterangan Lain-lain</td>
                    <td>
                        @if ($readOnly)
                            {{ $otherNotes }}
                        @else
                            <input type="text" wire:model.live.debounce.300ms="otherNotes" class="ed-in ed-in-full" placeholder="-">
                        @endif
                    </td>
                </tr>
            </table>

            <div class="spd-footnote">*) coret yang tidak perlu</div>

            <div class="spd-sign-right">
                <table class="meta-mini">
                    <tr>
                        <td style="width: 78px;">Dikeluarkan di</td>
                        <td style="width: 8px;">:</td>
                        <td>{{ $settings->district }}</td>
                    </tr>
                    <tr>
                        <td>Pada Tanggal</td>
                        <td>:</td>
                        <td>{{ $issuedId }}</td>
                    </tr>
                </table>

                <div style="margin-top: 6px;">{{ $principalTitle }},</div>

                <div class="ttd-box ttd-box-sm">
                    @if ($showDigitalSignature && filled($settings->school_stamp_image))
                        <img src="{{ Storage::disk('public')->url($settings->school_stamp_image) }}" alt="Stempel" class="stamp-img stamp-img-sm">
                    @endif
                    @if ($showDigitalSignature && filled($settings->principal_signature_image))
                        <img src="{{ Storage::disk('public')->url($settings->principal_signature_image) }}" alt="TTD" class="ttd-img ttd-img-sm">
                    @endif
                </div>

                <div><strong>{{ $principalName }}</strong></div>
                @if (filled($principalRank))
                    <div>{{ $principalRank }}</div>
                @endif
                @if (filled($principalNip))
                    <div>NIP {{ $principalNip }}</div>
                @endif
            </div>
        </div>

        {{-- KANAN: BELAKANG SPD (VISUM) --}}
        <div class="spd-right">
            <table class="spd-visum-table">
                <tr>
                    <td class="visum-num">I.</td>
                    <td style="width: 47%;">
                        <table class="visum-inner">
                            <tr>
                                <td style="width: 70px;">Berangkat dari</td>
                                <td style="width: 8px;">:</td>
                                <td>{{ $settings->school_short_name }}</td>
                            </tr>
                            <tr>
                                <td>Ke</td>
                                <td>:</td>
                                <td>{{ $destinationName }}</td>
                            </tr>
                            <tr>
                                <td>Pada Tanggal</td>
                                <td>:</td>
                                <td>{{ $departureId }}</td>
                            </tr>
                        </table>
                        <div style="height: 46px;"></div>
                    </td>
                    <td style="width: 48%;">
                        <table class="visum-inner">
                            <tr>
                                <td style="width: 68px;">Tiba di</td>
                                <td style="width: 8px;">:</td>
                                <td>{{ $destinationName }}</td>
                            </tr>
                            <tr>
                                <td>Pada Tanggal</td>
                                <td>:</td>
                                <td>{{ $departureId }}</td>
                            </tr>
                            <tr>
                                <td>Kepala</td>
                                <td>:</td>
                                <td></td>
                            </tr>
                        </table>
                        <div style="height: 46px;"></div>
                    </td>
                </tr>

                <tr>
                    <td class="visum-num">II.</td>
                    <td>
                        <table class="visum-inner">
                            <tr>
                                <td style="width: 70px;">Berangkat dari</td>
                                <td style="width: 8px;">:</td>
                                <td>{{ $destinationName }}</td>
                            </tr>
                            <tr>
                                <td>Ke</td>
                                <td>:</td>
                                <td>
                                    @if ($readOnly)
                                        {{ $stop1Location }}
                                    @else
                                        <input type="text" wire:model.live.debounce.300ms="stop1Location" class="ed-in ed-in-full" placeholder="(opsional tujuan 2)">
                                    @endif
                                </td>
                            </tr>
                            <tr>
                                <td>Pada Tanggal</td>
                                <td>:</td>
                                <td>{{ filled($stop1Location) ? $this->formatDateId($stop1Arrival) : $returnId }}</td>
                            </tr>
                            <tr>
                                <td>Kepala</td>
                                <td>:</td>
                                <td></td>
                            </tr>
                        </table>
                        <div style="height: 36px;"></div>
                    </td>
                    <td>
                        <table class="visum-inner">
                            <tr>
                                <td style="width: 68px;">Tiba di</td>
                                <td style="width: 8px;">:</td>
                                <td>{{ $stop1Location }}</td>
                            </tr>
                            <tr>
                                <td>Pada Tanggal</td>
                                <td>:</td>
                                <td>
                                    @if ($readOnly)
                                        {{ $this->formatDateId($stop1Arrival) }}
                                    @elseif (filled($stop1Location))
                                        <x-sppd-editor.date model="stop1Arrival" :display="$this->formatDateId($stop1Arrival)" placeholder="Pilih tanggal" />
                                    @endif
                                </td>
                            </tr>
                            <tr>
                                <td>Kepala</td>
                                <td>:</td>
                                <td></td>
                            </tr>
                        </table>
                        <div style="height: 36px;"></div>
                    </td>
                </tr>

                <tr>
                    <td class="visum-num">III.</td>
                    <td>
                        <table class="visum-inner">
                            <tr>
                                <td style="width: 70px;">Berangkat dari</td>
                                <td style="width: 8px;">:</td>
                                <td>{{ $stop1Location }}</td>
                            </tr>
                            <tr>
                                <td>Ke</td>
                                <td>:</td>
                                <td>
                                    @if ($readOnly)
                                        {{ $stop2Location }}
                                    @else
                                        <input type="text" wire:model.live.debounce.300ms="stop2Location" class="ed-in ed-in-full" placeholder="(opsional tujuan 3)">
                                    @endif
                                </td>
                            </tr>
                            <tr>
                                <td>Pada Tanggal</td>
                                <td>:</td>
                                <td>
                                    @if ($readOnly)
                                        {{ $this->formatDateId($stop1Departure) }}
                                    @elseif (filled($stop1Location))
                                        <x-sppd-editor.date model="stop1Departure" :display="$this->formatDateId($stop1Departure)" placeholder="Pilih tanggal" />
                                    @endif
                                </td>
                            </tr>
                            <tr>
                                <td>Kepala</td>
                                <td>:</td>
                                <td></td>
                            </tr>
                        </table>
                        <div style="height: 34px;"></div>
                    </td>
                    <td>
                        <table class="visum-inner">
                            <tr>
                                <td style="width: 68px;">Tiba di</td>
                                <td style="width: 8px;">:</td>
                                <td>{{ $stop2Location }}</td>
                            </tr>
                            <tr>
                                <td>Pada Tanggal</td>
                                <td>:</td>
                                <td>
                                    @if ($readOnly)
                                        {{ $this->formatDateId($stop2Arrival) }}
                                    @elseif (filled($stop2Location))
                                        <x-sppd-editor.date model="stop2Arrival" :display="$this->formatDateId($stop2Arrival)" placeholder="Pilih tanggal" />
                                    @endif
                                </td>
                            </tr>
                            <tr>
                                <td>Kepala</td>
                                <td>:</td>
                                <td></td>
                            </tr>
                        </table>
                        <div style="height: 34px;"></div>
                    </td>
                </tr>

                <tr>
                    <td class="visum-num"></td>
                    <td colspan="2" style="padding: 6px 8px;">
                        <table class="visum-inner">
                            <tr>
                                <td style="width: 86px;"><strong>Tiba Kembali di</strong></td>
                                <td style="width: 8px;">:</td>
                                <td><strong>{{ $settings->district }}</strong></td>
                            </tr>
                            <tr>
                                <td><strong>Pada Tanggal</strong></td>
                                <td>:</td>
                                <td><strong>{{ $returnId }}</strong></td>
                            </tr>
                        </table>
                        <div style="margin-top: 4px; line-height: 1.3;">
                            Telah diperiksa, dengan keterangan bahwa perjalanan tersebut atas perintahnya dan
                            semata-mata untuk kepentingan jabatan dalam waktu yang sesingkat-singkatnya.
                        </div>
                        <div class="spd-visum-sign">
                            <div>{{ $principalTitle }},</div>
                            <div class="ttd-box ttd-box-sm">
                                @if ($showDigitalSignature && filled($settings->school_stamp_image))
                                    <img src="{{ Storage::disk('public')->url($settings->school_stamp_image) }}" alt="Stempel" class="stamp-img stamp-img-sm">
                                @endif
                                @if ($showDigitalSignature && filled($settings->principal_signature_image))
                                    <img src="{{ Storage::disk('public')->url($settings->principal_signature_image) }}" alt="TTD" class="ttd-img ttd-img-sm">
                                @endif
                            </div>
                            <div><strong>{{ $principalName }}</strong></div>
                            @if (filled($principalRank))
                                <div>{{ $principalRank }}</div>
                            @endif
                            @if (filled($principalNip))
                                <div>NIP {{ $principalNip }}</div>
                            @endif
                        </div>
                    </td>
                </tr>

                <tr>
                    <td class="visum-num">V.</td>
                    <td colspan="2" style="height: 46px; vertical-align: top;">
                        <strong>CATATAN LAIN-LAIN/HASIL KEGIATAN</strong>
                        @if ($readOnly)
                            @if (filled($resultNotes))
                                <div style="margin-top: 3px;">{{ $resultNotes }}</div>
                            @endif
                        @else
                            <textarea wire:model.live.debounce.300ms="resultNotes" rows="2" class="ed-in ed-textarea" placeholder="Catatan hasil kegiatan (opsional)"></textarea>
                        @endif
                    </td>
                </tr>

                <tr>
                    <td class="visum-num">VI.</td>
                    <td colspan="2" style="vertical-align: top; line-height: 1.35;">
                        <strong>PERHATIAN</strong><br>
                        PA/KPA yang menerbitkan SPD, pegawai yang melakukan perjalanan dinas, para pejabat yang
                        mengesahkan tanggal berangkat/tiba, serta bendahara pengeluaran bertanggungjawab
                        berdasarkan peraturan-peraturan keuangan Negara apabila Negara menderita rugi akibat
                        kesalahan, kelalaian dan kealpaannya.
                    </td>
                </tr>
            </table>
        </div>
    </div>
</div>
