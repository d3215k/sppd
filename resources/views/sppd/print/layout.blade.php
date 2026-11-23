<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Cetak SPPD — {{ $sppd->letter_number }}</title>
    @include('sppd.print.partials.styles', ['paperSize' => $paperSize, 'isEmbeddedPreview' => false])
</head>
<body>
    <div class="print-toolbar">
        <div class="toolbar-group">
            <strong>SPPD {{ $sppd->letter_number }}</strong>
            @php
                $docTabs = [
                    'all' => 'Semua (6 Hal)',
                    'surat-perintah' => '1. Surat Perintah',
                    'spd' => '2. SPD',
                    'rincian-biaya' => '3. Rincian Biaya',
                    'rampung' => '4. Rampung',
                    'kwitansi' => '5. Kwitansi',
                    'daftar-pembayaran' => '6. Daftar Bayar',
                ];
            @endphp
            @foreach ($docTabs as $slug => $label)
                <a
                    href="{{ route('sppd.print', ['sppd' => $sppd, 'document' => $slug, 'paper' => $paperSize, 'ttd' => $showDigitalSignature ? 1 : 0]) }}"
                    class="toolbar-btn {{ $document === $slug ? 'toolbar-btn-active' : '' }}"
                >
                    {{ $label }}
                </a>
            @endforeach
        </div>

        <div class="toolbar-group">
            <a
                href="{{ route('sppd.print', ['sppd' => $sppd, 'document' => $document, 'paper' => $paperSize === 'f4' ? 'a4' : 'f4', 'ttd' => $showDigitalSignature ? 1 : 0]) }}"
                class="toolbar-btn"
            >
                Kertas: {{ strtoupper($paperSize) }}
            </a>
            <a
                href="{{ route('sppd.print', ['sppd' => $sppd, 'document' => $document, 'paper' => $paperSize, 'ttd' => $showDigitalSignature ? 0 : 1]) }}"
                class="toolbar-btn"
            >
                TTD Digital: {{ $showDigitalSignature ? 'ON' : 'OFF' }}
            </a>
            <button type="button" onclick="window.print()" class="toolbar-btn toolbar-btn-primary">
                Cetak / Simpan PDF
            </button>
        </div>
    </div>

    <main class="print-workspace">
        @if ($document === 'all' || $document === 'surat-perintah')
            @include('sppd.print.partials.surat-perintah')
        @endif

        @if ($document === 'all' || $document === 'spd')
            @include('sppd.print.partials.spd')
        @endif

        @if ($document === 'all' || $document === 'rincian-biaya')
            @include('sppd.print.partials.rincian-biaya')
        @endif

        @if ($document === 'all' || $document === 'rampung')
            @include('sppd.print.partials.rampung')
        @endif

        @if ($document === 'all' || $document === 'kwitansi')
            @include('sppd.print.partials.kwitansi')
        @endif

        @if ($document === 'all' || $document === 'daftar-pembayaran')
            @include('sppd.print.partials.daftar-pembayaran')
        @endif
    </main>
</body>
</html>
