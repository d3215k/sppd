@props([
    'action',
    'options' => [],
    'title' => 'Pilih dari data referensi',
])

@php
    $callExpr = str_contains($action, '$value')
        ? str_replace('$value', '$event.target.value', $action)
        : "{$action}(\$event.target.value)";
@endphp

{{-- Ikon kecil ▾ di samping teks; dropdown tidak menampilkan nilai terpilih agar data tidak dobel. --}}
<span class="ed-pick" title="{{ $title }}">
    <span class="ed-pick-icon">▾</span>
    <select
        class="ed-pick-select"
        x-data
        x-on:change="$wire.{{ $callExpr }}; $event.target.value = ''"
    >
        <option value="">{{ $title }}…</option>
        @foreach ($options as $value => $label)
            <option value="{{ $value }}">{{ $label }}</option>
        @endforeach
    </select>
</span>
