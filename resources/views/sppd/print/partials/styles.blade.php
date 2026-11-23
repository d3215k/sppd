@php
    $portraitW = $paperSize === 'a4' ? '210mm' : '215mm';
    $portraitH = $paperSize === 'a4' ? '297mm' : '330mm';
@endphp
<style>
    @page {
        margin: 10mm 12mm;
    }

    @page portrait-page {
        size: {{ $portraitW }} {{ $portraitH }} portrait;
        margin: 10mm 14mm;
    }

    @page landscape-page {
        size: {{ $portraitH }} {{ $portraitW }} landscape;
        margin: 8mm 10mm;
    }

    * {
        box-sizing: border-box;
    }

    body {
        margin: 0;
        padding: 0;
        background: {{ ($isEmbeddedPreview ?? false) ? 'transparent' : '#e5e7eb' }};
        color: #111;
        font-family: "Times New Roman", Times, Georgia, serif;
        font-size: 11pt;
        line-height: 1.38;
    }

    .print-toolbar {
        position: sticky;
        top: 0;
        z-index: 50;
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        padding: 10px 18px;
        background: #111827;
        color: #fff;
        font-family: ui-sans-serif, system-ui, -apple-system, sans-serif;
        font-size: 13px;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.25);
    }

    .toolbar-group {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 8px;
    }

    .toolbar-btn {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 6px 12px;
        border-radius: 6px;
        border: 1px solid #374151;
        background: #1f2937;
        color: #f9fafb;
        text-decoration: none;
        cursor: pointer;
        font-size: 12.5px;
        font-weight: 500;
    }

    .toolbar-btn:hover {
        background: #374151;
    }

    .toolbar-btn-primary {
        background: #d97706;
        border-color: #d97706;
        color: #fff;
    }

    .toolbar-btn-primary:hover {
        background: #b45309;
    }

    .toolbar-btn-active {
        background: #2563eb;
        border-color: #2563eb;
        color: #fff;
    }

    .print-workspace {
        padding: {{ ($isEmbeddedPreview ?? false) ? '8px 0 16px' : '18px 0 36px' }};
    }

    .sheet {
        background: #fff;
        margin: 0 auto 20px;
        box-shadow: 0 4px 16px rgba(0, 0, 0, 0.14);
        break-after: page;
        page-break-after: always;
    }

    .sheet:last-child {
        margin-bottom: 0;
        break-after: auto;
        page-break-after: auto;
    }

    .sheet-portrait {
        page: portrait-page;
        width: {{ $portraitW }};
        min-height: {{ $portraitH }};
        padding: 12mm 16mm;
    }

    .sheet-landscape {
        page: landscape-page;
        width: {{ $portraitH }};
        min-height: {{ $portraitW }};
        padding: 8mm 10mm;
        font-size: 8.8pt;
        line-height: 1.25;
    }

    .kop-wrapper {
        margin-bottom: 10px;
        text-align: center;
    }

    .kop-image {
        display: block;
        width: 100%;
        max-height: 118px;
        object-fit: contain;
    }

    .sheet-landscape .kop-image {
        max-height: 76px;
    }

    .kop-fallback {
        border-bottom: 3px double #000;
        padding-bottom: 6px;
    }

    .kop-fallback-line {
        font-size: 11pt;
        font-weight: 600;
        letter-spacing: 0.3px;
    }

    .kop-fallback-school {
        font-size: 14pt;
        font-weight: 700;
    }

    .kop-fallback-sub {
        font-size: 9.5pt;
    }

    .double-top-rule {
        border-top: 3px double #000;
        margin-top: 6px;
    }

    .doc-title-block {
        text-align: center;
        margin: 10px 0 16px;
    }

    .doc-title {
        font-size: 12pt;
        font-weight: 700;
        letter-spacing: 0.4px;
    }

    .doc-subtitle {
        margin-top: 2px;
        font-size: 11pt;
    }

    .section-heading {
        text-align: center;
        font-weight: 700;
        margin: 14px 0 10px;
    }

    .paragraph {
        margin: 10px 0;
        text-align: justify;
    }

    .kv-table {
        width: 100%;
        border-collapse: collapse;
    }

    .kv-table td {
        padding: 2px 3px;
        vertical-align: top;
    }

    .indent-table {
        width: 82%;
        margin: 0 auto 14px;
    }

    .kv-label {
        width: 120px;
    }

    .kv-sep {
        width: 16px;
    }

    .meta-mini {
        border-collapse: collapse;
    }

    .meta-mini td {
        padding: 1px 2px;
    }

    .bordered-table {
        width: 100%;
        border-collapse: collapse;
    }

    .bordered-table th,
    .bordered-table td {
        border: 1px solid #000;
        padding: 4px 6px;
        vertical-align: middle;
    }

    .bordered-table th {
        text-align: center;
        font-weight: 700;
    }

    .compact-table th,
    .compact-table td {
        font-size: 10pt;
        padding: 4px 5px;
    }

    .text-center { text-align: center; }
    .text-right { text-align: right; }

    .rincian-table {
        font-size: 10pt;
    }

    .rincian-table td {
        padding: 5px 6px;
    }

    .rincian-subtable {
        width: 100%;
        border-collapse: collapse;
        margin-top: 3px;
    }

    .rincian-subtable td {
        border: none !important;
        padding: 1.5px 2px !important;
    }

    .subtotal-label {
        text-align: right;
        margin-top: 6px;
    }

    .subtotal-val {
        margin-top: 6px;
        font-weight: 600;
    }

    .kwitansi-table {
        width: 100%;
        border-collapse: separate;
        border-spacing: 0 8px;
    }

    .kw-label {
        width: 145px;
        vertical-align: middle;
    }

    .kw-box {
        border: 1px solid #000;
        padding: 5px 8px;
    }

    .kw-purpose-box {
        min-height: 76px;
        vertical-align: top;
        background-image: radial-gradient(#9ca3af 0.55px, transparent 0.55px);
        background-size: 6px 6px;
    }

    .payment-list-table {
        font-size: 10pt;
    }

    .payment-list-table td {
        padding: 4px 6px;
    }

    .signature-grid {
        width: 100%;
        border-collapse: collapse;
    }

    .ttd-box {
        position: relative;
        height: 64px;
        width: 190px;
        margin: 4px 0;
    }

    .ttd-box-sm {
        height: 44px;
        width: 150px;
    }

    .ttd-img {
        position: relative;
        z-index: 2;
        max-height: 60px;
        max-width: 170px;
        object-fit: contain;
    }

    .ttd-img-sm {
        max-height: 42px;
        max-width: 130px;
    }

    .stamp-img {
        position: absolute;
        z-index: 1;
        left: -28px;
        top: -8px;
        max-height: 78px;
        max-width: 78px;
        opacity: 0.85;
        object-fit: contain;
    }

    .stamp-img-sm {
        left: -22px;
        top: -6px;
        max-height: 56px;
        max-width: 56px;
    }

    .spd-columns {
        display: flex;
        justify-content: space-between;
        gap: 12px;
        align-items: flex-start;
    }

    .spd-left {
        width: 48.5%;
    }

    .spd-right {
        width: 49.5%;
    }

    .spd-meta-wrap {
        display: flex;
        justify-content: flex-end;
        margin-bottom: 4px;
    }

    .spd-meta-table {
        border-collapse: collapse;
        width: 52%;
    }

    .spd-meta-table td {
        padding: 1px 2px;
    }

    .spd-title {
        text-align: center;
        font-weight: 700;
        text-decoration: underline;
        font-size: 9.5pt;
        margin: 4px 0 6px;
    }

    .spd-main-table {
        width: 100%;
        border-collapse: collapse;
    }

    .spd-main-table td {
        border: 1px solid #000;
        padding: 3px 5px;
        vertical-align: top;
    }

    .spd-footnote {
        font-size: 7.8pt;
        margin-top: 3px;
    }

    .spd-sign-right {
        margin-top: 8px;
        margin-left: 48%;
    }

    .spd-visum-table {
        width: 100%;
        border-collapse: collapse;
    }

    .spd-visum-table > tbody > tr > td {
        border: 1px solid #000;
        padding: 4px 5px;
        vertical-align: top;
    }

    .visum-num {
        width: 24px;
        text-align: center;
        font-weight: 700;
    }

    .visum-inner {
        width: 100%;
        border-collapse: collapse;
    }

    .visum-inner td {
        border: none !important;
        padding: 1px 2px !important;
        vertical-align: top;
    }

    .visum-inner td:first-child {
        white-space: nowrap;
        width: 1% !important;
        padding-right: 6px !important;
    }

    .visum-inner td:nth-child(2) {
        white-space: nowrap;
        width: 8px !important;
    }

    .spd-visum-sign {
        margin-top: 8px;
        margin-left: 52%;
    }

    @media print {
        body {
            background: #fff;
        }

        .print-toolbar {
            display: none !important;
        }

        .print-workspace {
            padding: 0;
        }

        .sheet {
            margin: 0;
            box-shadow: none;
            width: auto !important;
            min-height: auto !important;
            padding: 0 !important;
        }
    }
</style>
