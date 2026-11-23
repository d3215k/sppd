@php
    use Illuminate\Support\Facades\Storage;

    $grandTotal = $this->getGrandTotal();
    $initialPaid = $this->getEffectiveInitialPaid();
    $remaining = $this->getRemainingAmount();
    $formatRp = static fn (int $amount): string => 'Rp'.number_format($amount, 0, ',', '.');
@endphp

<div class="sppd-paper sppd-paper-portrait">
    <div class="double-top-rule"></div>

    <div class="doc-title-block" style="margin-top: 28px; margin-bottom: 32px;">
        <div class="doc-title">PERHITUNGAN SPPD RAMPUNG</div>
    </div>

    <table class="kv-table" style="width: 85%; margin: 0 auto 48px auto; font-size: 11.5pt;">
        <tr>
            <td style="width: 52%; padding: 6px 0;">Ditetapkan sejumlah</td>
            <td style="width: 14px; padding: 6px 0;">:</td>
            <td style="padding: 6px 0;">{{ $formatRp($grandTotal) }}</td>
        </tr>
        <tr>
            <td style="padding: 6px 0;">Yang telah dibayar semula</td>
            <td style="padding: 6px 0;">:</td>
            <td style="padding: 6px 0;">
                @if ($readOnly)
                    <span style="border-bottom: 1px solid #000; padding-bottom: 2px;">{{ $formatRp($initialPaid) }}</span>
                @else
                    <span style="border-bottom: 1px solid #000; padding-bottom: 2px;">
                        Rp<input
                            type="number"
                            min="0"
                            wire:model.live.debounce.300ms="initialPaidAmount"
                            class="ed-in"
                            style="width: 130px;"
                            placeholder="{{ $grandTotal }}"
                            title="Kosongkan jika dibayar penuh sesuai jumlah ditetapkan"
                        >
                    </span>
                @endif
            </td>
        </tr>
        <tr>
            <td style="padding: 10px 0 6px 0;">Sisa Kurang / Lebih</td>
            <td style="padding: 10px 0 6px 0;">:</td>
            <td style="padding: 10px 0 6px 0;">
                @if ($remaining === 0)
                    Rp.-
                @elseif ($remaining > 0)
                    {{ $formatRp($remaining) }} (Kurang Bayar)
                @else
                    {{ $formatRp(abs($remaining)) }} (Lebih Bayar)
                @endif
            </td>
        </tr>
    </table>

    <div style="text-align: center; margin-top: 24px;">
        <div>
            @if ($readOnly)
                {{ $principalFullTitle }}
            @else
                <input type="text" wire:model.live.debounce.300ms="principalFullTitle" class="ed-in ed-in-center" style="width: 280px;">
            @endif
        </div>
        <div class="ttd-box" style="margin: 8px auto;">
            @if ($showDigitalSignature && filled($settings->school_stamp_image))
                <img src="{{ Storage::disk('public')->url($settings->school_stamp_image) }}" alt="Stempel" class="stamp-img" style="left: 50%; transform: translateX(-80%);">
            @endif
            @if ($showDigitalSignature && filled($settings->principal_signature_image))
                <img src="{{ Storage::disk('public')->url($settings->principal_signature_image) }}" alt="TTD" class="ttd-img" style="margin: 0 auto;">
            @endif
        </div>
        <div><strong>{{ $principalName }}</strong></div>
        @if (filled($principalNip))
            <div>NIP . {{ $principalNip }}</div>
        @endif
    </div>
</div>
