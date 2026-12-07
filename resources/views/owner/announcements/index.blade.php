@extends('layouts.app')

@section('title', 'Pengumuman - System Owner')

@php
    $formatDate = static fn ($date): ?string => $date?->locale('id')->translatedFormat('j M Y, H:i');
    $koperasiNames = $koperasis->pluck('nama', 'id');
@endphp

@section('content')
<x-app-page>
    <x-page-header title="Pengumuman"
        subtitle="Pengumuman dikirim sebagai notifikasi ke Admin Primer. Draf bisa diubah; yang sudah terbit hanya bisa ditarik." />
    <x-flash-alert />

    <div class="row g-4">
        <div class="col-xl-5">
            <x-section-card title="Buat draf">
                <form method="POST" action="{{ route('owner.announcements.store') }}" id="announcement-create-form">
                    @csrf
                    @include('owner.announcements.partials.form-fields')
                </form>
                <x-slot:footer>
                    <div class="text-end">
                        <button class="btn btn-primary" type="submit" form="announcement-create-form">Simpan draf</button>
                    </div>
                </x-slot:footer>
            </x-section-card>
        </div>
        <div class="col-xl-7">
            <x-data-table :paginator="$announcements" title="Riwayat pengumuman">
                <table class="table align-middle mb-0">
                    <thead>
                        <tr>
                            <th scope="col" class="table-col-grow">Pengumuman</th>
                            <th scope="col">Target</th>
                            <th scope="col">Status</th>
                            <th scope="col" class="table-col-shrink">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($announcements as $announcement)
                            @php($status = $announcement->status())
                            @php($badge = \App\Models\PlatformAnnouncement::STATUS_BADGES[$status])
                            <tr>
                                <td>
                                    <div>{{ $announcement->title }}</div>
                                    <div class="small text-body-secondary">
                                        {{ \App\Models\PlatformAnnouncement::PRIORITY_LABELS[$announcement->priority] ?? $announcement->priority }}
                                        · dibuat {{ $formatDate($announcement->created_at) }}
                                    </div>
                                </td>
                                <td>
                                    {{ $announcement->target_koperasi_id
                                        ? ($koperasiNames[$announcement->target_koperasi_id] ?? 'Koperasi tidak tersedia')
                                        : 'Semua Admin Primer' }}
                                </td>
                                <td>
                                    <x-badge :color="$badge['color']">{{ $badge['label'] }}</x-badge>
                                    <div class="small text-body-secondary">
                                        @switch($status)
                                            @case('terjadwal')
                                                Mulai {{ $formatDate($announcement->starts_at) }}
                                                @break
                                            @case('tayang')
                                                {{ $announcement->ends_at ? 'Sampai '.$formatDate($announcement->ends_at) : 'Tanpa batas akhir' }}
                                                @break
                                            @case('berakhir')
                                                Berakhir {{ $formatDate($announcement->ends_at) }}
                                                @break
                                            @case('ditarik')
                                                Ditarik {{ $formatDate($announcement->withdrawn_at) }}
                                                @break
                                        @endswitch
                                    </div>
                                </td>
                                <td class="text-nowrap">
                                    @if ($status === 'draf')
                                        <div class="d-flex gap-2">
                                            <a class="btn btn-sm btn-light" href="{{ route('owner.announcements.edit', $announcement) }}">Ubah</a>
                                            <form method="POST" action="{{ route('owner.announcements.publish', $announcement) }}"
                                                onsubmit="return confirm('Terbitkan pengumuman ini? Notifikasi langsung dikirim dan isinya tidak bisa diubah lagi.')">
                                                @csrf
                                                @method('PATCH')
                                                <button class="btn btn-sm btn-light" type="submit">Terbitkan</button>
                                            </form>
                                        </div>
                                    @elseif ($status !== 'ditarik')
                                        <form method="POST" action="{{ route('owner.announcements.withdraw', $announcement) }}"
                                            onsubmit="return confirm('Tarik pengumuman ini? Pengumuman berhenti tampil dan notifikasi yang belum dibaca dihapus.')">
                                            @csrf
                                            @method('PATCH')
                                            <button class="btn btn-sm btn-outline-danger" type="submit">Tarik</button>
                                        </form>
                                    @else
                                        <span class="text-body-secondary">—</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <x-empty-row :colspan="4">Belum ada pengumuman.</x-empty-row>
                        @endforelse
                    </tbody>
                </table>
            </x-data-table>
        </div>
    </div>
</x-app-page>
@endsection
