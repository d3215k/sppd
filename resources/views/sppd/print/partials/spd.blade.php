@php
    use App\Support\Terbilang;
    use Illuminate\Support\Carbon;
    use Illuminate\Support\Facades\Storage;

    $issuedDate = $sppd->issued_date->copy()->locale('id')->translatedFormat('d F Y');
    $departureDate = $sppd->departure_date->copy()->locale('id')->translatedFormat('d F Y');
    $returnDate = $sppd->return_date->copy()->locale('id')->translatedFormat('d F Y');
    $scheduleDay = $sppd->departure_date->copy()->locale('id')->translatedFormat('l');

    $paKpaTitle = $sppd->signer('pa_kpa_title', $settings->pa_kpa_title);
    $principalTitle = $sppd->signer('principal_title', $settings->principal_title);
    $principalName = $sppd->signer('principal_name', $settings->principal_name);
    $principalRank = $sppd->signer('principal_rank', $settings->principal_rank);
    $principalNip = $sppd->signer('principal_nip', $settings->principal_nip);

    $stops = array_values($sppd->transit_stops ?? []);
    $stop1 = $stops[0] ?? null;
    $stop2 = $stops[1] ?? null;

    $formatOptionalDate = static function (mixed $value): string {
        if (! is_string($value) || blank($value)) {
            return '';
        }

        return Carbon::parse($value)->locale('id')->translatedFormat('d F Y');
    };
@endphp

@foreach ($sppd->participants as $participant)
    <section class="sheet sheet-landscape">
        <div class="spd-columns">
            {{-- KOLOM KIRI: DEPAN SPD --}}
            <div class="spd-left">
                @include('sppd.print.partials.kop-surat', ['settings' => $settings, 'landscape' => true])

                <div class="spd-meta-wrap">
                    <table class="spd-meta-table">
                        <tr>
                            <td style="width: 75px;">Lembar Ke</td>
                            <td style="width: 10px;">:</td>
                            <td>{{ $sppd->sheet_number }}</td>
                        </tr>
                        <tr>
                            <td>Kode Nomor</td>
                            <td>:</td>
                            <td><strong>{{ $sppd->classification_code }}</strong></td>
                        </tr>
                        <tr>
                            <td>Nomor</td>
                            <td>:</td>
                            <td><strong>{{ $sppd->sequence_number }}</strong></td>
                        </tr>
                    </table>
                </div>

                <div class="spd-title">SURAT PERJALANAN DINAS (SPD)</div>

                <table class="spd-main-table">
                    <tr>
                        <td style="width: 44%;">Pengguna Anggaran/Kuasa Pengguna Anggaran</td>
                        <td style="width: 56%;"><strong>{{ $paKpaTitle }}</strong></td>
                    </tr>
                    <tr>
                        <td>Nama/NIP/NUPTK Pegawai yang diperintahkan</td>
                        <td>
                            <strong>{{ $participant->employee_name }}</strong>
                            @if (filled($participant->employee_nip))
                                <br>{{ $participant->employee_nip }}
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
                            {{ $participant->employee_rank_grade ?: '-' }}<br>
                            {{ $participant->employee_position ?: '-' }}<br>
                            {{ $participant->travel_cost_level ?: '' }}
                        </td>
                    </tr>
                    <tr>
                        <td>Maksud Perjalanan Dinas</td>
                        <td>
                            Untuk melaksanakan {{ $sppd->formattedActivityClause() }}.
                            Pada hari {{ $scheduleDay }} tanggal {{ $departureDate }}
                            ke {{ $sppd->destination_name }}
                            @if (filled($sppd->destination_address))
                                {{ $sppd->destination_address }}
                            @endif.
                        </td>
                    </tr>
                    <tr>
                        <td>Alat angkutan/transportasi yang dipergunakan</td>
                        <td>{{ $sppd->transport_mode }}</td>
                    </tr>
                    <tr>
                        <td>
                            a. Tempat berangkat<br>
                            b. Tempat tujuan
                        </td>
                        <td>
                            {{ $sppd->departure_place }}<br>
                            {{ $sppd->destination_city }}
                        </td>
                    </tr>
                    <tr>
                        <td>
                            a. Lamanya Perjalanan Dinas<br>
                            b. Tanggal berangkat<br>
                            c. Tanggal harus Kembali/tiba di tempat baru*)
                        </td>
                        <td>
                            {{ Terbilang::days($sppd->duration_days) }}<br>
                            {{ $departureDate }}<br>
                            {{ $returnDate }}
                        </td>
                    </tr>
                    <tr>
                        <td>
                            Pembebanan Anggaran<br><br>
                            a. Instansi
                        </td>
                        <td>
                            <br><br>
                            {{ $sppd->budget_agency }}
                        </td>
                    </tr>
                    <tr>
                        <td>b. Akun / Mata Anggaran</td>
                        <td>{{ $sppd->budget_account }}</td>
                    </tr>
                    <tr>
                        <td>Keterangan Lain-lain</td>
                        <td>{{ $sppd->other_notes }}</td>
                    </tr>
                </table>

                <div class="spd-footnote">*) coret yang tidak perlu</div>

                <div class="spd-sign-right">
                    <table class="meta-mini">
                        <tr>
                            <td style="width: 82px;">Dikeluarkan di</td>
                            <td style="width: 8px;">:</td>
                            <td>{{ $settings->district }}</td>
                        </tr>
                        <tr>
                            <td>Pada Tanggal</td>
                            <td>:</td>
                            <td>{{ $issuedDate }}</td>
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

            {{-- KOLOM KANAN: BELAKANG SPD (VISUM) --}}
            <div class="spd-right">
                <table class="spd-visum-table">
                    {{-- BLOK I --}}
                    <tr>
                        <td class="visum-num">I.</td>
                        <td style="width: 47%;">
                            <table class="visum-inner">
                                <tr>
                                    <td style="width: 72px;">Berangkat dari</td>
                                    <td style="width: 8px;">:</td>
                                    <td>{{ $settings->school_short_name }}</td>
                                </tr>
                                <tr>
                                    <td>Ke</td>
                                    <td>:</td>
                                    <td>{{ $sppd->destination_name }}</td>
                                </tr>
                                <tr>
                                    <td>Pada Tanggal</td>
                                    <td>:</td>
                                    <td>{{ $departureDate }}</td>
                                </tr>
                            </table>
                            <div style="height: 52px;"></div>
                        </td>
                        <td style="width: 48%;">
                            <table class="visum-inner">
                                <tr>
                                    <td style="width: 68px;">Tiba di</td>
                                    <td style="width: 8px;">:</td>
                                    <td>{{ $sppd->destination_name }}</td>
                                </tr>
                                <tr>
                                    <td>Pada Tanggal</td>
                                    <td>:</td>
                                    <td>{{ $departureDate }}</td>
                                </tr>
                                <tr>
                                    <td>Kepala</td>
                                    <td>:</td>
                                    <td></td>
                                </tr>
                            </table>
                            <div style="height: 52px;"></div>
                        </td>
                    </tr>

                    {{-- BLOK II --}}
                    <tr>
                        <td class="visum-num">II.</td>
                        <td>
                            <table class="visum-inner">
                                <tr>
                                    <td style="width: 72px;">Berangkat dari</td>
                                    <td style="width: 8px;">:</td>
                                    <td>{{ $sppd->destination_name }}</td>
                                </tr>
                                <tr>
                                    <td>Ke</td>
                                    <td>:</td>
                                    <td>{{ $stop1['location'] ?? '' }}</td>
                                </tr>
                                <tr>
                                    <td>Pada Tanggal</td>
                                    <td>:</td>
                                    <td>{{ $stop1 ? $formatOptionalDate($stop1['arrival_date'] ?? null) : $returnDate }}</td>
                                </tr>
                                <tr>
                                    <td>Kepala</td>
                                    <td>:</td>
                                    <td></td>
                                </tr>
                            </table>
                            <div style="height: 44px;"></div>
                        </td>
                        <td>
                            <table class="visum-inner">
                                <tr>
                                    <td style="width: 68px;">Tiba di</td>
                                    <td style="width: 8px;">:</td>
                                    <td>{{ $stop1['location'] ?? '' }}</td>
                                </tr>
                                <tr>
                                    <td>Pada Tanggal</td>
                                    <td>:</td>
                                    <td>{{ $stop1 ? $formatOptionalDate($stop1['arrival_date'] ?? null) : '' }}</td>
                                </tr>
                                <tr>
                                    <td>Kepala</td>
                                    <td>:</td>
                                    <td></td>
                                </tr>
                            </table>
                            <div style="height: 44px;"></div>
                        </td>
                    </tr>

                    {{-- BLOK III --}}
                    <tr>
                        <td class="visum-num">III.</td>
                        <td>
                            <table class="visum-inner">
                                <tr>
                                    <td style="width: 72px;">Berangkat dari</td>
                                    <td style="width: 8px;">:</td>
                                    <td>{{ $stop1['location'] ?? '' }}</td>
                                </tr>
                                <tr>
                                    <td>Ke</td>
                                    <td>:</td>
                                    <td>{{ $stop2['location'] ?? '' }}</td>
                                </tr>
                                <tr>
                                    <td>Pada Tanggal</td>
                                    <td>:</td>
                                    <td>{{ $stop1 ? $formatOptionalDate($stop1['departure_date'] ?? null) : '' }}</td>
                                </tr>
                                <tr>
                                    <td>Kepala</td>
                                    <td>:</td>
                                    <td></td>
                                </tr>
                            </table>
                            <div style="height: 42px;"></div>
                        </td>
                        <td>
                            <table class="visum-inner">
                                <tr>
                                    <td style="width: 68px;">Tiba di</td>
                                    <td style="width: 8px;">:</td>
                                    <td>{{ $stop2['location'] ?? '' }}</td>
                                </tr>
                                <tr>
                                    <td>Pada Tanggal</td>
                                    <td>:</td>
                                    <td>{{ $stop2 ? $formatOptionalDate($stop2['arrival_date'] ?? null) : '' }}</td>
                                </tr>
                                <tr>
                                    <td>Kepala</td>
                                    <td>:</td>
                                    <td></td>
                                </tr>
                            </table>
                            <div style="height: 42px;"></div>
                        </td>
                    </tr>

                    {{-- BLOK IV: TIBA KEMBALI --}}
                    <tr>
                        <td class="visum-num"></td>
                        <td colspan="2" style="padding: 6px 8px;">
                            <table class="visum-inner">
                                <tr>
                                    <td style="width: 88px;"><strong>Tiba Kembali di</strong></td>
                                    <td style="width: 8px;">:</td>
                                    <td><strong>{{ $settings->district }}</strong></td>
                                </tr>
                                <tr>
                                    <td><strong>Pada Tanggal</strong></td>
                                    <td>:</td>
                                    <td><strong>{{ $returnDate }}</strong></td>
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

                    {{-- BLOK V --}}
                    <tr>
                        <td class="visum-num">V.</td>
                        <td colspan="2" style="height: 46px; vertical-align: top;">
                            <strong>CATATAN LAIN-LAIN/HASIL KEGIATAN</strong>
                            @if (filled($sppd->result_notes))
                                <div style="margin-top: 3px;">{{ $sppd->result_notes }}</div>
                            @endif
                        </td>
                    </tr>

                    {{-- BLOK VI --}}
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
    </section>
@endforeach
