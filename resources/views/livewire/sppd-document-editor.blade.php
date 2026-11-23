@php
    $docTabs = [
        'surat-perintah' => '1. Surat Perintah',
        'spd' => '2. SPD (Landscape)',
        'rincian-biaya' => '3. Rincian Biaya',
        'rampung' => '4. SPPD Rampung',
        'kwitansi' => '5. Kwitansi',
        'daftar-pembayaran' => '6. Daftar Bayar',
    ];
    $referencePickers = [
        ['action' => 'applyClassificationCode', 'label' => 'Isi Kode Klasifikasi', 'options' => $classificationOptions],
        ['action' => 'applyDestination', 'label' => 'Isi Tujuan', 'options' => $destinationOptions],
        ['action' => 'applyTravelRate', 'label' => 'Isi Tarif Wilayah', 'options' => $travelRateOptions],
        ['action' => 'applyBudgetAccount', 'label' => 'Isi Mata Anggaran', 'options' => $budgetAccountOptions],
    ];
@endphp

<div class="sppd-ed-root">
    <style>
        .sppd-ed-root {
            display: flex;
            flex-direction: column;
            gap: 1rem;
        }

        /* Sticky Document Editor Ribbon */
        .sppd-ed-ribbon {
            position: sticky;
            top: 4.25rem;
            z-index: 20;
            display: flex;
            flex-direction: column;
            gap: 0.65rem;
            padding: 0.85rem 1rem;
            border-radius: 0.75rem;
            border: 1px solid rgba(15, 23, 42, 0.1);
            background: #ffffff;
            box-shadow: 0 2px 10px rgba(15, 23, 42, 0.06);
        }

        .dark .sppd-ed-ribbon {
            border-color: rgba(255, 255, 255, 0.12);
            background: #18181b;
        }

        .sppd-ed-row {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 0.5rem;
        }

        .sppd-ed-group {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 0.45rem;
        }

        .sppd-ed-select {
            padding: 0.35rem 0.6rem;
            border-radius: 0.5rem;
            border: 1px solid rgba(15, 23, 42, 0.16);
            background: #f8fafc;
            color: #0f172a;
            font-size: 0.78rem;
            max-width: 210px;
        }

        .dark .sppd-ed-select {
            border-color: rgba(255, 255, 255, 0.16);
            background: #27272a;
            color: #f4f4f5;
        }

        .sppd-ed-btn {
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
            padding: 0.38rem 0.72rem;
            border-radius: 0.5rem;
            border: 1px solid rgba(15, 23, 42, 0.14);
            background: #ffffff;
            color: #334155;
            font-size: 0.78rem;
            font-weight: 500;
            cursor: pointer;
            text-decoration: none;
            transition: all 0.15s ease;
        }

        .sppd-ed-btn:hover {
            background: #f1f5f9;
        }

        .dark .sppd-ed-btn {
            border-color: rgba(255, 255, 255, 0.16);
            background: #27272a;
            color: #e4e4e7;
        }

        .dark .sppd-ed-btn:hover {
            background: #3f3f46;
        }

        .sppd-ed-btn-tab-active {
            background: #0f172a !important;
            border-color: #0f172a !important;
            color: #ffffff !important;
        }

        .dark .sppd-ed-btn-tab-active {
            background: #f59e0b !important;
            border-color: #f59e0b !important;
            color: #111827 !important;
        }

        .sppd-ed-btn-save {
            background: #d97706 !important;
            border-color: #d97706 !important;
            color: #ffffff !important;
            font-weight: 600;
        }

        .sppd-ed-btn-save:hover {
            background: #b45309 !important;
        }

        .sppd-ed-btn-print {
            background: #059669 !important;
            border-color: #059669 !important;
            color: #ffffff !important;
            font-weight: 600;
        }

        .sppd-ed-btn-print:hover {
            background: #047857 !important;
        }

        .sppd-ed-badge {
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
            padding: 0.3rem 0.65rem;
            border-radius: 9999px;
            background: #fef3c7;
            color: #92400e;
            font-size: 0.78rem;
            font-weight: 600;
        }

        .dark .sppd-ed-badge {
            background: rgba(245, 158, 11, 0.18);
            color: #fcd34d;
        }

        .sppd-ed-hint {
            font-size: 0.76rem;
            color: #64748b;
        }

        .dark .sppd-ed-hint {
            color: #a1a1aa;
        }

        .sppd-ed-errors {
            padding: 0.7rem 1rem;
            border-radius: 0.55rem;
            border: 1px solid #fca5a5;
            background: #fef2f2;
            color: #991b1b;
            font-size: 0.82rem;
        }

        /* Desk / Paper Canvas */
        .sppd-ed-desk {
            overflow-x: auto;
            padding: 1.5rem 1rem 2.5rem;
            border-radius: 0.75rem;
            background: #cbd5e1;
        }

        .dark .sppd-ed-desk {
            background: #09090b;
            border: 1px solid rgba(255, 255, 255, 0.08);
        }

        .sppd-paper {
            background: #ffffff;
            color: #111111;
            margin: 0 auto;
            box-shadow: 0 10px 30px rgba(15, 23, 42, 0.22);
            font-family: "Times New Roman", Times, Georgia, serif;
            font-size: 11pt;
            line-height: 1.38;
        }

        .sppd-paper * {
            box-sizing: border-box;
        }

        .sppd-paper-portrait {
            width: {{ $paperSize === 'a4' ? '210mm' : '215mm' }};
            min-height: {{ $paperSize === 'a4' ? '297mm' : '330mm' }};
            padding: 12mm 16mm;
        }

        .sppd-paper-landscape {
            width: {{ $paperSize === 'a4' ? '297mm' : '330mm' }};
            min-height: {{ $paperSize === 'a4' ? '210mm' : '215mm' }};
            padding: 8mm 10mm;
            font-size: 8.8pt;
            line-height: 1.25;
        }

        /* Inline WYSIWYG Inputs on Paper */
        .ed-in {
            font-family: inherit;
            font-size: inherit;
            font-weight: inherit;
            font-style: inherit;
            line-height: inherit;
            color: #111111;
            background: transparent;
            border: none;
            border-bottom: 1px dashed #cbd5e1;
            padding: 0 2px;
            margin: 0;
            outline: none;
            border-radius: 2px;
            transition: background 0.12s ease, border-color 0.12s ease;
        }

        .ed-in:hover {
            border-bottom-color: #d97706;
            background: rgba(254, 243, 199, 0.45);
        }

        .ed-in:focus {
            border-bottom: 1.5px solid #d97706;
            background: #fffbeb;
        }

        .ed-in-full {
            width: 100%;
        }

        .ed-in-bold {
            font-weight: 700;
        }

        .ed-in-center {
            text-align: center;
        }

        .ed-in-right {
            text-align: right;
        }

        .ed-textarea {
            width: 100%;
            resize: vertical;
            min-height: 2.2em;
            vertical-align: top;
        }

        /* Tanggal: tampil sekali sebagai teks surat, klik untuk membuka kalender */
        .ed-date {
            position: relative;
            display: inline-block;
            cursor: pointer;
            border-bottom: 1px dashed #cbd5e1;
            padding: 0 2px;
            border-radius: 2px;
        }

        .ed-date:hover {
            border-bottom-color: #d97706;
            background: rgba(254, 243, 199, 0.45);
        }

        .ed-date-input {
            position: absolute;
            left: 0;
            bottom: 0;
            width: 100%;
            height: 100%;
            opacity: 0;
            pointer-events: none;
            border: 0;
            padding: 0;
            margin: 0;
        }

        .ed-ghost {
            border-bottom-color: transparent;
        }

        .ed-ghost .ed-date-text {
            color: #94a3b8;
            font-style: italic;
            font-family: ui-sans-serif, system-ui, sans-serif;
            font-size: 0.78em;
        }

        /* Picker referensi: ikon kecil, nilai terpilih tidak ditampilkan (tidak dobel) */
        .ed-with-pick {
            display: flex;
            align-items: center;
            gap: 4px;
        }

        .ed-with-pick > input {
            flex: 1;
            min-width: 0;
        }

        .ed-pick {
            position: relative;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            width: 18px;
            height: 18px;
            border-radius: 4px;
            color: #94a3b8;
            font-family: ui-sans-serif, system-ui, sans-serif;
            font-size: 11px;
            cursor: pointer;
        }

        .ed-pick:hover {
            background: #fef3c7;
            color: #b45309;
        }

        .ed-pick-select {
            position: absolute;
            inset: 0;
            width: 100%;
            height: 100%;
            opacity: 0;
            cursor: pointer;
        }

        .sppd-ed-pick-btn {
            position: relative;
        }

        .ed-purpose-edit {
            font-family: ui-sans-serif, system-ui, sans-serif;
            font-size: 10px;
            color: #b45309;
            cursor: pointer;
            margin-left: 4px;
        }

        .ed-inline-picker {
            font-family: ui-sans-serif, system-ui, sans-serif;
            font-size: 11px;
            color: #334155;
            background: #f8fafc;
            border: 1px dashed #94a3b8;
            border-radius: 4px;
            padding: 2px 6px;
            margin-bottom: 4px;
        }

        .ed-mini-btn {
            font-family: ui-sans-serif, system-ui, sans-serif;
            font-size: 11px;
            padding: 2px 8px;
            border-radius: 4px;
            border: 1px solid #cbd5e1;
            background: #f8fafc;
            color: #334155;
            cursor: pointer;
        }

        .ed-mini-btn:hover {
            background: #e2e8f0;
        }

        .ed-mini-btn-danger {
            border-color: #fca5a5;
            background: #fef2f2;
            color: #b91c1c;
        }

        .ed-mini-btn-star {
            border-color: #fcd34d;
            background: #fef3c7;
            color: #92400e;
            font-weight: 600;
        }

        /* Official Document Layout Styles (Matching Print Output 1:1) */
        .sppd-paper .kop-wrapper { margin-bottom: 10px; text-align: center; }
        .sppd-paper .kop-image { display: block; width: 100%; max-height: 118px; object-fit: contain; }
        .sppd-paper-landscape .kop-image { max-height: 76px; }
        .sppd-paper .kop-fallback { border-bottom: 3px double #000; padding-bottom: 6px; }
        .sppd-paper .kop-fallback-line { font-size: 11pt; font-weight: 600; letter-spacing: 0.3px; }
        .sppd-paper .kop-fallback-school { font-size: 14pt; font-weight: 700; }
        .sppd-paper .kop-fallback-sub { font-size: 9.5pt; }
        .sppd-paper .double-top-rule { border-top: 3px double #000; margin-top: 6px; }

        .sppd-paper .doc-title-block { text-align: center; margin: 10px 0 16px; }
        .sppd-paper .doc-title { font-size: 12pt; font-weight: 700; letter-spacing: 0.4px; }
        .sppd-paper .doc-subtitle { margin-top: 3px; font-size: 11pt; }
        .sppd-paper .section-heading { text-align: center; font-weight: 700; margin: 14px 0 10px; }
        .sppd-paper .paragraph { margin: 10px 0; text-align: justify; }

        .sppd-paper .kv-table { width: 100%; border-collapse: collapse; }
        .sppd-paper .kv-table td { padding: 2px 3px; vertical-align: top; }
        .sppd-paper .indent-table { width: 84%; margin: 0 auto 12px; }
        .sppd-paper .kv-label { width: 120px; }
        .sppd-paper .kv-sep { width: 16px; }
        .sppd-paper .meta-mini { border-collapse: collapse; }
        .sppd-paper .meta-mini td { padding: 1px 2px; }

        .sppd-paper .bordered-table { width: 100%; border-collapse: collapse; }
        .sppd-paper .bordered-table th,
        .sppd-paper .bordered-table td { border: 1px solid #000; padding: 4px 6px; vertical-align: middle; }
        .sppd-paper .bordered-table th { text-align: center; font-weight: 700; }
        .sppd-paper .text-center { text-align: center; }
        .sppd-paper .text-right { text-align: right; }

        .sppd-paper .rincian-table { font-size: 10pt; }
        .sppd-paper .rincian-subtable { width: 100%; border-collapse: collapse; margin-top: 3px; }
        .sppd-paper .rincian-subtable td { border: none !important; padding: 2px !important; }
        .sppd-paper .subtotal-label { text-align: right; margin-top: 6px; }
        .sppd-paper .subtotal-val { margin-top: 6px; font-weight: 600; }

        .sppd-paper .kwitansi-table { width: 100%; border-collapse: separate; border-spacing: 0 8px; }
        .sppd-paper .kw-label { width: 145px; vertical-align: middle; }
        .sppd-paper .kw-box { border: 1px solid #000; padding: 5px 8px; }
        .sppd-paper .kw-purpose-box {
            min-height: 76px;
            vertical-align: top;
            background-image: radial-gradient(#9ca3af 0.55px, transparent 0.55px);
            background-size: 6px 6px;
        }

        .sppd-paper .signature-grid { width: 100%; border-collapse: collapse; }
        .sppd-paper .ttd-box { position: relative; height: 64px; width: 190px; margin: 4px 0; }
        .sppd-paper .ttd-box-sm { height: 44px; width: 150px; }
        .sppd-paper .ttd-img { position: relative; z-index: 2; max-height: 60px; max-width: 170px; object-fit: contain; }
        .sppd-paper .ttd-img-sm { max-height: 42px; max-width: 130px; }
        .sppd-paper .stamp-img { position: absolute; z-index: 1; left: -28px; top: -8px; max-height: 78px; max-width: 78px; opacity: 0.85; object-fit: contain; }
        .sppd-paper .stamp-img-sm { left: -22px; top: -6px; max-height: 56px; max-width: 56px; }

        .sppd-paper .spd-columns { display: flex; justify-content: space-between; gap: 12px; align-items: flex-start; }
        .sppd-paper .spd-left { width: 48.5%; }
        .sppd-paper .spd-right { width: 49.5%; }
        .sppd-paper .spd-meta-wrap { display: flex; justify-content: flex-end; margin-bottom: 4px; }
        .sppd-paper .spd-meta-table { border-collapse: collapse; width: 56%; }
        .sppd-paper .spd-meta-table td { padding: 1px 2px; }
        .sppd-paper .spd-title { text-align: center; font-weight: 700; text-decoration: underline; font-size: 9.5pt; margin: 4px 0 6px; }
        .sppd-paper .spd-main-table { width: 100%; border-collapse: collapse; }
        .sppd-paper .spd-main-table td { border: 1px solid #000; padding: 3px 5px; vertical-align: top; }
        .sppd-paper .spd-footnote { font-size: 7.8pt; margin-top: 3px; }
        .sppd-paper .spd-sign-right { margin-top: 8px; margin-left: 46%; }
        .sppd-paper .spd-visum-table { width: 100%; border-collapse: collapse; }
        .sppd-paper .spd-visum-table > tbody > tr > td { border: 1px solid #000; padding: 4px 5px; vertical-align: top; }
        .sppd-paper .visum-num { width: 24px; text-align: center; font-weight: 700; }
        .sppd-paper .visum-inner { width: 100%; border-collapse: collapse; }
        .sppd-paper .visum-inner td { border: none !important; padding: 1px 2px !important; vertical-align: top; }
        .sppd-paper .visum-inner td:first-child { white-space: nowrap; width: 1% !important; padding-right: 6px !important; }
        .sppd-paper .visum-inner td:nth-child(2) { white-space: nowrap; width: 8px !important; }
        .sppd-paper .spd-visum-sign { margin-top: 8px; margin-left: 50%; }
    </style>

    {{-- TOOLBAR RIBBON --}}
    <div class="sppd-ed-ribbon">
        <div class="sppd-ed-row">
            <div class="sppd-ed-group">
                @if (! $readOnly)
                    @foreach ($referencePickers as $picker)
                        <span class="sppd-ed-btn sppd-ed-pick-btn" wire:key="ref-picker-{{ $picker['action'] }}">
                            {{ $picker['label'] }} ▾
                            <select
                                class="ed-pick-select"
                                x-data
                                x-on:change="$wire.{{ $picker['action'] }}($event.target.value); $event.target.value = ''"
                                title="{{ $picker['label'] }} dari data referensi"
                            >
                                <option value="">{{ $picker['label'] }}…</option>
                                @foreach ($picker['options'] as $value => $label)
                                    <option value="{{ $value }}">{{ $label }}</option>
                                @endforeach
                            </select>
                        </span>
                    @endforeach

                    <select wire:model.live="status" class="sppd-ed-select" title="Status SPPD">
                        @foreach ($statuses as $statusCase)
                            <option value="{{ $statusCase->value }}">Status: {{ $statusCase->getLabel() }}</option>
                        @endforeach
                    </select>
                @else
                    <span class="sppd-ed-badge">Mode Lihat Surat (Read-Only)</span>
                @endif
            </div>

            <div class="sppd-ed-group">
                @if ($maxFuelLiters !== null && $maxFuelLiters > 0)
                    <span class="sppd-ed-badge" title="Plafon maksimal BBM berdasarkan matriks jarak Jawa Barat">
                        Max BBM: {{ $maxFuelLiters }} L ({{ $distanceKm ?? 0 }} KM)
                    </span>
                @endif

                @if (! $readOnly && $activeTab === 'surat-perintah')
                    <button type="button" wire:click="toggleBasisEditor" class="sppd-ed-btn">
                        Dasar Surat: {{ $showBasisEditor ? 'ON' : 'OFF' }}
                    </button>
                    <button type="button" wire:click="toggleArrivalBox" class="sppd-ed-btn">
                        Kotak Tiba: {{ $showArrivalBox ? 'ON' : 'OFF' }}
                    </button>
                @endif

                <button type="button" wire:click="togglePaperSize" class="sppd-ed-btn">
                    Kertas: {{ strtoupper($paperSize) }}
                </button>

                <button type="button" wire:click="toggleDigitalSignature" class="sppd-ed-btn">
                    TTD Digital: {{ $showDigitalSignature ? 'ON' : 'OFF' }}
                </button>

                @if (! $readOnly)
                    <button type="button" wire:click="save" wire:loading.attr="disabled" class="sppd-ed-btn sppd-ed-btn-save">
                        <span wire:loading.remove wire:target="save">Simpan SPPD</span>
                        <span wire:loading wire:target="save">Menyimpan...</span>
                    </button>
                @endif
            </div>
        </div>

        <div class="sppd-ed-row">
            <div class="sppd-ed-group">
                @foreach ($docTabs as $slug => $label)
                    <button
                        type="button"
                        wire:key="doc-tab-{{ $slug }}"
                        wire:click="setActiveTab('{{ $slug }}')"
                        class="sppd-ed-btn {{ $activeTab === $slug ? 'sppd-ed-btn-tab-active' : '' }}"
                    >
                        {{ $label }}
                    </button>
                @endforeach
            </div>

            @if (! $readOnly)
                <span class="sppd-ed-hint">Klik langsung teks bergaris putus-putus di kertas untuk mengedit.</span>
            @endif
        </div>
    </div>

    @if ($errors->any())
        <div class="sppd-ed-errors">
            <strong>Periksa kembali isian surat:</strong>
            <ul style="margin: 4px 0 0 18px; list-style: disc;">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if ($showBulkAddPanel && ! $readOnly)
        <div
            x-data="{ q: '' }"
            style="padding: 0.9rem 1rem; border-radius: 0.75rem; border: 1px solid rgba(217, 119, 6, 0.35); background: #fffbeb;"
        >
            <div style="display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 0.5rem; margin-bottom: 0.65rem;">
                <strong style="font-size: 0.86rem; color: #92400e;">Pilih Banyak Pegawai Sekaligus</strong>
                <div style="display: flex; align-items: center; gap: 0.5rem;">
                    <input
                        type="text"
                        x-model="q"
                        placeholder="Cari nama / NIP..."
                        style="padding: 0.3rem 0.6rem; border: 1px solid #d97706; border-radius: 0.45rem; font-size: 0.8rem; background: #fff; color: #111827;"
                    >
                    <button type="button" wire:click="addBulkParticipants" class="sppd-ed-btn sppd-ed-btn-save">
                        Tambahkan Terpilih ({{ count($bulkEmployeeIds) }})
                    </button>
                    <button type="button" wire:click="toggleBulkAddPanel" class="sppd-ed-btn">Tutup</button>
                </div>
            </div>
            <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(240px, 1fr)); gap: 0.35rem; max-height: 220px; overflow-y: auto; padding-right: 4px;">
                @foreach ($employeeOptions as $empId => $empLabel)
                    <label
                        x-show="q === '' || @js(mb_strtolower($empLabel)).includes(q.toLowerCase())"
                        style="display: flex; align-items: center; gap: 0.4rem; padding: 0.28rem 0.45rem; border-radius: 0.4rem; background: #ffffff; border: 1px solid rgba(15, 23, 42, 0.1); font-size: 0.78rem; color: #1f2937; cursor: pointer;"
                    >
                        <input type="checkbox" wire:model.live="bulkEmployeeIds" value="{{ $empId }}">
                        <span>{{ $empLabel }}</span>
                    </label>
                @endforeach
            </div>
        </div>
    @endif

    {{-- INTERACTIVE DOCUMENT PAPER STAGE --}}
    <div class="sppd-ed-desk">
        @if ($activeTab === 'surat-perintah')
            @include('livewire.sppd-editor.sheets.surat-perintah')
        @elseif ($activeTab === 'spd')
            @include('livewire.sppd-editor.sheets.spd')
        @elseif ($activeTab === 'rincian-biaya')
            @include('livewire.sppd-editor.sheets.rincian-biaya')
        @elseif ($activeTab === 'rampung')
            @include('livewire.sppd-editor.sheets.rampung')
        @elseif ($activeTab === 'kwitansi')
            @include('livewire.sppd-editor.sheets.kwitansi')
        @elseif ($activeTab === 'daftar-pembayaran')
            @include('livewire.sppd-editor.sheets.daftar-pembayaran')
        @endif
    </div>
</div>
