@props([
    'model',
    'display' => '',
    'placeholder' => 'Pilih tanggal',
])

{{-- Tanggal tampil sekali sebagai teks surat; klik teksnya untuk membuka date picker. --}}
<span
    x-data="{ open() { try { this.$refs.input.showPicker() } catch (e) { this.$refs.input.focus() } } }"
    x-on:click="open()"
    title="Klik untuk mengubah tanggal"
    {{ $attributes->merge(['class' => 'ed-date']) }}
>
    <span class="ed-date-text">{{ $display !== '' ? $display : $placeholder }}</span>
    <input x-ref="input" type="date" wire:model.live="{{ $model }}" class="ed-date-input" tabindex="-1">
</span>
