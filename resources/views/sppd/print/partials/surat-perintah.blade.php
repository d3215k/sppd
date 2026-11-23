@php
    use Illuminate\Support\Facades\Storage;

    $issuedDate = $sppd->issued_date->copy()->locale('id')->translatedFormat('d F Y');
    $principalTitle = $sppd->signer('principal_title', $settings->principal_title);
    $principalName = $sppd->signer('principal_name', $settings->principal_name);
    $principalRank = $sppd->signer('principal_rank', $settings->principal_rank);
    $principalNip = $sppd->signer('principal_nip', $settings->principal_nip);
    $participants = $sppd->participants;
@endphp

<section class="sheet sheet-portrait">
    @include('sppd.print.partials.kop-surat', ['settings' => $settings, 'landscape' => false])

    <div class="doc-title-block">
        <div class="doc-title">SURAT PERINTAH</div>
        <div class="doc-subtitle">Nomor : {{ $sppd->letter_number }}</div>
    </div>

    @if ($sppd->hasBasis())
        <table class="kv-table" style="margin-bottom: 10px;">
            <tr>
                <td style="width: 72px; vertical-align: top;">Dasar</td>
                <td style="width: 14px; vertical-align: top;">:</td>
                <td style="text-align: justify;">{{ $sppd->formattedBasisText() }}</td>
            </tr>
        </table>
    @endif

    <p class="paragraph">
        Kepala {{ $settings->school_full_name }} {{ $settings->regency }}, {{ $settings->province }}
        dengan ini memberi perintah kepada :
    </p>

    <div class="section-heading">MEMERINTAHKAN</div>

    @if ($participants->count() <= 1)
        @php $first = $participants->first(); @endphp
        <table class="kv-table indent-table">
            <tr>
                <td class="kv-label">Nama</td>
                <td class="kv-sep">:</td>
                <td class="kv-val"><strong>{{ $first?->employee_name ?? '-' }}</strong></td>
            </tr>
            <tr>
                <td class="kv-label">NIP/NUPTK</td>
                <td class="kv-sep">:</td>
                <td class="kv-val">{{ $first?->employee_nip ?? '-' }}</td>
            </tr>
            <tr>
                <td class="kv-label">Pangkat/Gol.</td>
                <td class="kv-sep">:</td>
                <td class="kv-val">{{ $first?->employee_rank_grade ?: '-' }}</td>
            </tr>
            <tr>
                <td class="kv-label">Jabatan</td>
                <td class="kv-sep">:</td>
                <td class="kv-val">{{ $first?->employee_position ?: '-' }}</td>
            </tr>
        </table>
    @else
        <table class="bordered-table compact-table" style="margin-bottom: 14px;">
            <thead>
                <tr>
                    <th style="width: 32px;">No</th>
                    <th>Nama</th>
                    <th>NIP / NUPTK</th>
                    <th>Pangkat / Gol.</th>
                    <th>Jabatan</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($participants as $index => $participant)
                    <tr>
                        <td class="text-center">{{ $index + 1 }}.</td>
                        <td><strong>{{ $participant->employee_name }}</strong></td>
                        <td>{{ $participant->employee_nip ?: '-' }}</td>
                        <td>{{ $participant->employee_rank_grade ?: '-' }}</td>
                        <td>{{ $participant->employee_position ?: '-' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <p class="paragraph">
        Untuk melaksanakan {{ $sppd->formattedActivityClause() }}.
    </p>

    <table class="kv-table" style="margin-left: 28px; margin-bottom: 18px;">
        <tr>
            <td style="width: 115px;">Hari, Tanggal</td>
            <td style="width: 16px;">:</td>
            <td>{{ $sppd->formattedScheduleLabel() }}</td>
        </tr>
        @if (filled($sppd->event_time))
            <tr>
                <td>Waktu</td>
                <td>:</td>
                <td>{{ $sppd->event_time }}</td>
            </tr>
        @endif
        <tr>
            <td style="vertical-align: top;">Tempat Tujuan</td>
            <td style="vertical-align: top;">:</td>
            <td>
                <strong>{{ $sppd->destination_name }}</strong>
                @if (filled($sppd->destination_address))
                    <br>{{ $sppd->destination_address }}
                @endif
            </td>
        </tr>
    </table>

    <p class="paragraph">
        Demikian surat perintah ini kami buat, untuk dapat dilaksanakan sebaik-baiknya dengan penuh rasa tanggung jawab.
    </p>

    <table class="signature-grid" style="margin-top: 28px;">
        <tr>
            <td style="width: 52%; vertical-align: top; padding-top: 42px;">
                @if ($sppd->show_arrival_box)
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
                        <td>{{ $issuedDate }}</td>
                    </tr>
                </table>

                <div style="margin-top: 10px;">{{ $principalTitle }},</div>

                <div class="ttd-box">
                    @if ($showDigitalSignature && filled($settings->school_stamp_image))
                        <img src="{{ Storage::disk('public')->url($settings->school_stamp_image) }}" alt="Stempel" class="stamp-img">
                    @endif
                    @if ($showDigitalSignature && filled($settings->principal_signature_image))
                        <img src="{{ Storage::disk('public')->url($settings->principal_signature_image) }}" alt="TTD" class="ttd-img">
                    @endif
                </div>

                <div><strong>{{ $principalName }}</strong></div>
                @if (filled($principalRank))
                    <div>{{ $principalRank }}</div>
                @endif
                @if (filled($principalNip))
                    <div>NIP. {{ $principalNip }}</div>
                @endif
            </td>
        </tr>
    </table>
</section>
