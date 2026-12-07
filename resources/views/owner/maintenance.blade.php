@extends('layouts.app')

@section('title', 'Maintenance - System Owner')

@php
    $states = [
        'aktif' => ['label' => 'Aktif sekarang', 'color' => 'bg-warning', 'text' => 'Pengguna tenant sedang melihat banner maintenance.'],
        'terjadwal' => ['label' => 'Terjadwal', 'color' => 'bg-info', 'text' => 'Banner akan tampil saat waktu mulai tiba.'],
        'berakhir' => ['label' => 'Sudah berakhir', 'color' => 'bg-secondary', 'text' => 'Jadwal terakhir sudah lewat; banner tidak lagi tampil.'],
        'nonaktif' => ['label' => 'Nonaktif', 'color' => 'bg-success', 'text' => 'Platform berjalan normal tanpa banner maintenance.'],
    ];
    $current = $states[$state];
    $formatDate = static fn ($date): ?string => $date?->locale('id')->translatedFormat('j M Y, H:i');
@endphp

@section('content')
<x-app-page>
    <x-page-header title="Maintenance"
        subtitle="Soft maintenance menampilkan banner pemberitahuan ke semua pengguna tenant tanpa menghentikan aplikasi." />
    <x-flash-alert />

    <div class="content-narrow">
        <x-section-card title="Status saat ini" class="mb-4">
            <x-slot:actions>
                <x-badge :color="$current['color']">{{ $current['label'] }}</x-badge>
            </x-slot:actions>
            <p class="mb-0 text-body-secondary">{{ $current['text'] }}</p>
            @if ($setting?->enabled)
                <x-detail-list class="mt-2">
                    <x-detail-item label="Mulai" :value="$formatDate($setting->starts_at) ?? 'Segera'" />
                    <x-detail-item label="Perkiraan selesai" :value="$formatDate($setting->ends_at) ?? 'Belum ditentukan'" />
                </x-detail-list>
            @endif
        </x-section-card>

        <x-section-card :title="$setting?->enabled ? 'Ubah jadwal' : 'Aktifkan atau jadwalkan'">
            <form method="POST" action="{{ route('owner.maintenance.update') }}" id="maintenance-form">
                @csrf
                @method('PUT')
                <div class="mb-3">
                    <label class="form-label" for="message">Pesan kepada pengguna</label>
                    <textarea class="form-control @error('message') is-invalid @enderror" id="message" name="message" rows="4" maxlength="1000">{{ old('message', $setting?->message) }}</textarea>
                    @error('message')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label" for="starts_at">Mulai</label>
                        <input class="form-control @error('starts_at') is-invalid @enderror" id="starts_at" name="starts_at" type="datetime-local" value="{{ old('starts_at', $setting?->starts_at?->format('Y-m-d\TH:i')) }}">
                        <div class="form-text">Kosongkan untuk mulai sekarang.</div>
                        @error('starts_at')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="ends_at">Perkiraan selesai</label>
                        <input class="form-control @error('ends_at') is-invalid @enderror" id="ends_at" name="ends_at" type="datetime-local" value="{{ old('ends_at', $setting?->ends_at?->format('Y-m-d\TH:i')) }}">
                        @error('ends_at')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                </div>
                <p class="form-text mt-3 mb-0">Gunakan hard maintenance dari deployment/server untuk migrasi yang membuat aplikasi benar-benar tidak aman menerima request.</p>
            </form>

            <x-slot:footer>
                <div class="d-flex flex-wrap justify-content-end gap-2">
                    @if ($setting?->enabled)
                        <form method="POST" action="{{ route('owner.maintenance.destroy') }}">
                            @csrf
                            @method('DELETE')
                            <button class="btn btn-outline-danger" type="submit">Nonaktifkan</button>
                        </form>
                    @endif
                    <button class="btn btn-primary" type="submit" form="maintenance-form">
                        {{ $setting?->enabled ? 'Simpan jadwal' : 'Aktifkan / jadwalkan' }}
                    </button>
                </div>
            </x-slot:footer>
        </x-section-card>
    </div>
</x-app-page>
@endsection
