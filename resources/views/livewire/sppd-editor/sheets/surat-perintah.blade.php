@php
    use Illuminate\Support\Facades\Storage;
@endphp

<div class="sppd-paper sppd-paper-portrait">
    @include('sppd.print.partials.kop-surat', ['settings' => $settings, 'landscape' => false])

    <div class="doc-title-block">
        <div class="doc-title">SURAT PERINTAH</div>
        <div class="doc-subtitle">
            Nomor :
            @if ($readOnly)
                {{ $letterNumber }}
            @else
                <input
                    type="text"
                    wire:model.live.debounce.300ms="letterNumber"
                    class="ed-in ed-in-center"
                    style="width: 260px;"
                    placeholder="7127/HM.02.07/SMKN1CIBADAK"
                >
            @endif
        </div>
    </div>

    @if ($this->hasBasis() || ($showBasisEditor && ! $readOnly))
        <table class="kv-table" style="margin-bottom: 10px;">
            <tr>
                <td style="width: 72px; vertical-align: top;">Dasar</td>
                <td style="width: 14px; vertical-align: top;">:</td>
                <td style="text-align: justify;">
                    @if ($readOnly)
                        {{ $this->formattedBasisText() }}
                    @else
                        <span>Surat</span>
                        <input
                            type="text"
                            wire:model.live.debounce.300ms="basisSender"
                            class="ed-in"
                            style="width: 245px;"
                            placeholder="Kepala Cabang Dinas Pendidikan Wilayah V"
                        >
                        <span>Nomor</span>
                        <input
                            type="text"
                            wire:model.live.debounce.300ms="basisNumber"
                            class="ed-in"
                            style="width: 165px;"
                            placeholder="005/123-Cadisdik.Wil.V"
                        >
                        <span>tanggal</span>
                        <x-sppd-editor.date
                            model="basisDate"
                            :display="filled($basisDate) ? $this->formatDateId($basisDate) : 'Pilih tanggal'"
                            :class="filled($basisDate) ? '' : 'ed-ghost'"
                        />
                        <span>perihal</span>
                        <input
                            type="text"
                            wire:model.live.debounce.300ms="basisSubject"
                            class="ed-in"
                            style="width: 280px;"
                            placeholder="Undangan Rapat Koordinasi"
                        >.
                    @endif
                </td>
            </tr>
        </table>
    @endif

    <p class="paragraph">
        Kepala {{ $settings->school_full_name }} {{ $settings->regency }}, {{ $settings->province }}
        dengan ini memberi perintah kepada :
    </p>

    <div class="section-heading">MEMERINTAHKAN</div>

    @if (count($participants) <= 1)
        @php $first = $participants[0] ?? null; @endphp

        <table class="kv-table indent-table">
            <tr>
                <td class="kv-label">Nama</td>
                <td class="kv-sep">:</td>
                <td>
                    @if ($readOnly)
                        <strong>{{ $first['employee_name'] ?? '-' }}</strong>
                    @else
                        <div class="ed-with-pick">
                            <input type="text" wire:model.live.debounce.300ms="participants.0.employee_name" class="ed-in ed-in-full ed-in-bold" placeholder="Nama lengkap & gelar">
                            <x-sppd-editor.picker
                                action="selectEmployeeForParticipant(0, $value)"
                                :options="$employeeOptions"
                                title="Pilih dari Master Pegawai"
                            />
                        </div>
                    @endif
                </td>
            </tr>
            <tr>
                <td class="kv-label">NIP/NUPTK</td>
                <td class="kv-sep">:</td>
                <td>
                    @if ($readOnly)
                        {{ ($first['employee_nip'] ?? '') !== '' ? $first['employee_nip'] : '-' }}
                    @else
                        <input type="text" wire:model.live.debounce.300ms="participants.0.employee_nip" class="ed-in ed-in-full" placeholder="NIP / NUPTK">
                    @endif
                </td>
            </tr>
            <tr>
                <td class="kv-label">Pangkat/Gol.</td>
                <td class="kv-sep">:</td>
                <td>
                    @if ($readOnly)
                        {{ ($first['employee_rank_grade'] ?? '') !== '' ? $first['employee_rank_grade'] : '-' }}
                    @else
                        <input type="text" wire:model.live.debounce.300ms="participants.0.employee_rank_grade" class="ed-in ed-in-full" placeholder="Penata, III/d">
                    @endif
                </td>
            </tr>
            <tr>
                <td class="kv-label">Jabatan</td>
                <td class="kv-sep">:</td>
                <td>
                    @if ($readOnly)
                        {{ ($first['employee_position'] ?? '') !== '' ? $first['employee_position'] : '-' }}
                    @else
                        <input type="text" wire:model.live.debounce.300ms="participants.0.employee_position" class="ed-in ed-in-full" placeholder="Guru Ahli Muda">
                    @endif
                </td>
            </tr>
        </table>

        @if (! $readOnly)
            <div style="width: 84%; margin: -6px auto 12px; display: flex; gap: 6px; flex-wrap: wrap;">
                <button type="button" wire:click="addParticipant" class="ed-mini-btn">+ Tambah Pegawai</button>
                <button type="button" wire:click="toggleBulkAddPanel" class="ed-mini-btn">+ Pilih Banyak Pegawai</button>
            </div>
        @endif
    @else
        <table class="bordered-table" style="font-size: 9.8pt; margin-bottom: 8px;">
            <thead>
                <tr>
                    <th style="width: 30px;">No</th>
                    <th>Nama</th>
                    <th>NIP / NUPTK</th>
                    <th>Pangkat / Gol.</th>
                    <th>Jabatan</th>
                    @if (! $readOnly)
                        <th style="width: 72px;">Aksi</th>
                    @endif
                </tr>
            </thead>
            <tbody>
                @foreach ($participants as $index => $row)
                    <tr wire:key="st-participant-{{ $index }}">
                        <td class="text-center">{{ $index + 1 }}.</td>
                        <td>
                            @if ($readOnly)
                                <strong>{{ $row['employee_name'] }}</strong>
                            @else
                                <div class="ed-with-pick">
                                    <input type="text" wire:model.live.debounce.300ms="participants.{{ $index }}.employee_name" class="ed-in ed-in-full ed-in-bold" placeholder="Nama">
                                    <x-sppd-editor.picker
                                        :action="'selectEmployeeForParticipant('.$index.', $value)'"
                                        :options="$employeeOptions"
                                        title="Pilih dari Master Pegawai"
                                    />
                                </div>
                            @endif
                        </td>
                        <td>
                            @if ($readOnly)
                                {{ $row['employee_nip'] ?: '-' }}
                            @else
                                <input type="text" wire:model.live.debounce.300ms="participants.{{ $index }}.employee_nip" class="ed-in ed-in-full" placeholder="NIP">
                            @endif
                        </td>
                        <td>
                            @if ($readOnly)
                                {{ $row['employee_rank_grade'] ?: '-' }}
                            @else
                                <input type="text" wire:model.live.debounce.300ms="participants.{{ $index }}.employee_rank_grade" class="ed-in ed-in-full" placeholder="Pangkat/Gol">
                            @endif
                        </td>
                        <td>
                            @if ($readOnly)
                                {{ $row['employee_position'] ?: '-' }}
                            @else
                                <input type="text" wire:model.live.debounce.300ms="participants.{{ $index }}.employee_position" class="ed-in ed-in-full" placeholder="Jabatan">
                            @endif
                        </td>
                        @if (! $readOnly)
                            <td class="text-center">
                                <button
                                    type="button"
                                    wire:click="setCoordinator({{ $index }})"
                                    class="ed-mini-btn {{ $row['is_coordinator'] ? 'ed-mini-btn-star' : '' }}"
                                    title="Jadikan Koordinator / Penerima"
                                >★</button>
                                <button
                                    type="button"
                                    wire:click="removeParticipant({{ $index }})"
                                    class="ed-mini-btn ed-mini-btn-danger"
                                    title="Hapus pegawai"
                                >×</button>
                            </td>
                        @endif
                    </tr>
                @endforeach
            </tbody>
        </table>
        @if (! $readOnly)
            <div style="margin-bottom: 12px; display: flex; gap: 6px; flex-wrap: wrap;">
                <button type="button" wire:click="addParticipant" class="ed-mini-btn">+ Tambah Pegawai</button>
                <button type="button" wire:click="toggleBulkAddPanel" class="ed-mini-btn">+ Pilih Banyak Pegawai</button>
            </div>
        @endif
    @endif

    <p class="paragraph">
        Untuk melaksanakan kegiatan
        @if ($readOnly)
            {{ lcfirst(trim($activityName)) }}@if (filled($academicYear)) tahun pelajaran {{ $academicYear }}@endif.
        @else
            <input
                type="text"
                wire:model.live.debounce.300ms="activityName"
                class="ed-in"
                style="width: 340px;"
                placeholder="pengantaran siswa Praktik Kerja Lapangan (PKL)"
            >
            tahun pelajaran
            <input
                type="text"
                wire:model.live.debounce.300ms="academicYear"
                class="ed-in ed-in-center"
                style="width: 82px;"
                placeholder="2026/2027"
            >.
        @endif
    </p>

    <table class="kv-table" style="margin-left: 28px; margin-bottom: 18px; width: calc(100% - 28px);">
        <tr>
            <td style="width: 115px;">Hari, Tanggal</td>
            <td style="width: 16px;">:</td>
            <td>
                @if ($readOnly)
                    {{ $this->formattedScheduleLabel() }}
                @else
                    <x-sppd-editor.date
                        model="departureDate"
                        :display="$this->formatDayDateId($departureDate)"
                        placeholder="Pilih tanggal berangkat"
                    />
                    @if ($this->isSingleDayTrip())
                        <x-sppd-editor.date
                            model="returnDate"
                            display="+ s.d."
                            class="ed-ghost"
                            title="Klik untuk menambahkan tanggal kembali (lebih dari 1 hari)"
                        />
                    @else
                        <span> s.d. </span>
                        <x-sppd-editor.date
                            model="returnDate"
                            :display="$this->formatDayDateId($returnDate)"
                            placeholder="Pilih tanggal kembali"
                        />
                    @endif
                @endif
            </td>
        </tr>
        @if (! $readOnly || filled($eventTime))
            <tr>
                <td>Waktu</td>
                <td>:</td>
                <td>
                    @if ($readOnly)
                        {{ $eventTime }}
                    @else
                        <input
                            type="text"
                            wire:model.live.debounce.300ms="eventTime"
                            class="ed-in"
                            style="width: 260px;"
                            placeholder="Opsional, misal: 08.00 WIB s.d. Selesai"
                        >
                    @endif
                </td>
            </tr>
        @endif
        <tr>
            <td style="vertical-align: top;">Tempat Tujuan</td>
            <td style="vertical-align: top;">:</td>
            <td>
                @if ($readOnly)
                    <strong>{{ $destinationName }}</strong>
                    @if (filled($destinationAddress))
                        <br>{{ $destinationAddress }}
                    @endif
                @else
                    <div class="ed-with-pick">
                        <input
                            type="text"
                            wire:model.live.debounce.300ms="destinationName"
                            class="ed-in ed-in-full ed-in-bold"
                            placeholder="PT Pramana Pangan Utama"
                        >
                        <x-sppd-editor.picker
                            action="applyDestination"
                            :options="$destinationOptions"
                            title="Pilih dari Master Tujuan"
                        />
                    </div>
                    <textarea
                        wire:model.live.debounce.300ms="destinationAddress"
                        rows="2"
                        class="ed-in ed-textarea"
                        placeholder="Alamat lengkap instansi / perusahaan tujuan"
                        style="margin-top: 2px;"
                    ></textarea>
                @endif
            </td>
        </tr>
    </table>

    <p class="paragraph">
        Demikian surat perintah ini kami buat, untuk dapat dilaksanakan sebaik- baiknya dengan penuh rasa tanggung jawab.
    </p>

    <table class="signature-grid" style="margin-top: 28px;">
        <tr>
            <td style="width: 52%; vertical-align: top; padding-top: 42px;">
                @if ($showArrivalBox)
                    <div>Tiba di ................................................</div>
                    <div style="margin-top: 4px;">tanggal ...............................................</div>
                    <div style="margin-top: 14px;">Pimpinan Perusahaan/Instansi,</div>
                    <div style="height: 68px;"></div>
                    <div>.........................................................</div>
                @endif
            </td>
            <td style="width: 48%; vertical-align: top;">
                <table class="meta-mini">
                    <tr>
                        <td style="width: 98px;">Dikeluarkan di</td>
                        <td style="width: 10px;">:</td>
                        <td>{{ $settings->district }}</td>
                    </tr>
                    <tr>
                        <td>Pada tanggal</td>
                        <td>:</td>
                        <td>
                            @if ($readOnly)
                                {{ $this->formatDateId($issuedDate) }}
                            @else
                                <x-sppd-editor.date
                                    model="issuedDate"
                                    :display="$this->formatDateId($issuedDate)"
                                    placeholder="Pilih tanggal surat"
                                />
                            @endif
                        </td>
                    </tr>
                </table>

                <div style="margin-top: 10px;">
                    @if ($readOnly)
                        {{ $principalTitle }},
                    @else
                        <input type="text" wire:model.live.debounce.300ms="principalTitle" class="ed-in" style="width: 165px;">,
                    @endif
                </div>

                <div class="ttd-box">
                    @if ($showDigitalSignature && filled($settings->school_stamp_image))
                        <img src="{{ Storage::disk('public')->url($settings->school_stamp_image) }}" alt="Stempel" class="stamp-img">
                    @endif
                    @if ($showDigitalSignature && filled($settings->principal_signature_image))
                        <img src="{{ Storage::disk('public')->url($settings->principal_signature_image) }}" alt="TTD" class="ttd-img">
                    @endif
                </div>

                <div>
                    @if ($readOnly)
                        <strong>{{ $principalName }}</strong>
                    @else
                        <input type="text" wire:model.live.debounce.300ms="principalName" class="ed-in ed-in-full ed-in-bold" placeholder="Nama Kepala Sekolah">
                    @endif
                </div>
                <div>
                    @if ($readOnly)
                        {{ $principalRank }}
                    @else
                        <input type="text" wire:model.live.debounce.300ms="principalRank" class="ed-in ed-in-full" placeholder="Pangkat">
                    @endif
                </div>
                <div>
                    NIP.
                    @if ($readOnly)
                        {{ $principalNip }}
                    @else
                        <input type="text" wire:model.live.debounce.300ms="principalNip" class="ed-in" style="width: 190px;" placeholder="NIP Kepala Sekolah">
                    @endif
                </div>
            </td>
        </tr>
    </table>
</div>
