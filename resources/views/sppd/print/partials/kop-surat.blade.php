@php
    use Illuminate\Support\Facades\Storage;

    $imagePath = ($landscape ?? false) && filled($settings->kop_surat_landscape_image)
        ? $settings->kop_surat_landscape_image
        : $settings->kop_surat_image;
@endphp

<div class="kop-wrapper">
    @if (filled($imagePath))
        <img
            src="{{ Storage::disk('public')->url($imagePath) }}"
            alt="Kop Surat {{ $settings->school_name }}"
            class="kop-image"
        >
    @else
        <div class="kop-fallback">
            <div class="kop-fallback-line">{{ strtoupper($settings->province) }}</div>
            <div class="kop-fallback-line">DINAS PENDIDIKAN</div>
            <div class="kop-fallback-school">{{ strtoupper($settings->school_name) }}</div>
            <div class="kop-fallback-sub">{{ $settings->district }}, {{ $settings->regency }}</div>
        </div>
    @endif
</div>
