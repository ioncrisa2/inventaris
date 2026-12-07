@extends('layouts.app')

@section('title', 'Backup & Restore - System Owner')

@php
    $statusBadge = [
        'success' => ['label' => 'Berhasil', 'color' => 'bg-success'],
        'failed' => ['label' => 'Gagal', 'color' => 'bg-danger'],
        'running' => ['label' => 'Berjalan', 'color' => 'bg-info'],
        'none' => ['label' => 'Belum ada', 'color' => 'bg-secondary'],
    ];
    $badgeFor = static fn (string $status): array => $statusBadge[$status] ?? ['label' => 'Tidak dikenal', 'color' => 'bg-secondary'];
    $formatDate = static fn ($date): ?string => $date?->locale('id')->translatedFormat('j M Y, H:i');
    $relative = static fn ($date): ?string => $date?->locale('id')->diffForHumans();
    $formatDuration = static function (?int $seconds): ?string {
        if ($seconds === null) {
            return null;
        }

        return $seconds < 60
            ? $seconds.' detik'
            : intdiv($seconds, 60).' menit '.($seconds % 60).' detik';
    };
    $isBusy = $running !== null;
    $canTestRestore = ! $isBusy && $backup['status'] === 'success';
@endphp

@section('content')
    <x-app-page>
        <x-page-header title="Backup & Restore"
            subtitle="Snapshot database dan berkas tersimpan di repository Restic lokal.">
            <x-slot:actions>
                <form action="{{ route('owner.backup.restore-test') }}" method="POST">
                    @csrf
                    <button type="submit" class="btn btn-light" @disabled(! $canTestRestore)
                        @unless ($canTestRestore) title="{{ $isBusy ? 'Tunggu proses yang sedang berjalan selesai' : 'Butuh backup berhasil terlebih dahulu' }}" @endunless>
                        <i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i> Uji restore
                    </button>
                </form>
                <form action="{{ route('owner.backup.store') }}" method="POST">
                    @csrf
                    <button type="submit" class="btn btn-primary" @disabled($isBusy)>
                        <i class="bi bi-cloud-arrow-up" aria-hidden="true"></i> Jalankan backup
                    </button>
                </form>
            </x-slot:actions>
        </x-page-header>

        <x-flash-alert />
        @if ($errors->any())
            <div class="alert alert-danger app-alert" role="alert">
                <i class="bi bi-exclamation-circle-fill" aria-hidden="true"></i>
                <span>{{ $errors->first() }}</span>
            </div>
        @endif

        @unless ($enabled)
            <div class="alert alert-warning" role="status">
                Backup terjadwal belum aktif di server ini (<code>LOCAL_BACKUP_ENABLED</code>). Backup dan uji restore
                tetap bisa dijalankan manual dari halaman ini.
            </div>
        @endunless

        @if ($isBusy)
            <div class="alert alert-info d-flex align-items-center gap-3" role="status">
                <span class="spinner-border spinner-border-sm" aria-hidden="true"></span>
                <span>
                    {{ $running === 'backup' ? 'Backup' : 'Uji restore' }} sedang berjalan.
                    Muat ulang halaman ini untuk melihat hasil terbaru.
                </span>
            </div>
        @endif

        <div class="backup-status-grid">
            @php($backupBadge = $badgeFor($backup['status']))
            <x-section-card title="Backup terakhir">
                <x-slot:actions>
                    <x-badge :color="$backupBadge['color']">{{ $backupBadge['label'] }}</x-badge>
                </x-slot:actions>

                @if ($backup['status'] === 'none')
                    <p class="text-body-secondary mb-0">
                        Belum ada catatan backup. Jalankan backup pertama dengan tombol di atas.
                    </p>
                @else
                    <x-detail-list class="detail-list--single">
                        <x-detail-item label="Dimulai" :value="$formatDate($backup['started_at'])" />
                        <x-detail-item label="Selesai">
                            @if ($backup['completed_at'])
                                {{ $formatDate($backup['completed_at']) }}
                                <span class="text-body-secondary">({{ $relative($backup['completed_at']) }})</span>
                            @endif
                        </x-detail-item>
                        <x-detail-item label="Durasi" :value="$formatDuration($backup['duration_seconds'])" />
                        <x-detail-item label="Ukuran data"
                            :value="$backup['size_bytes'] !== null ? \App\Support\OwnerMetricFormatter::bytes($backup['size_bytes']) : null" />
                        <x-detail-item label="Jumlah berkas"
                            :value="$backup['files_count'] !== null ? number_format($backup['files_count'], 0, ',', '.') : null" />
                        <x-detail-item label="Snapshot">
                            @if ($backup['snapshot_id'])
                                <code class="table-code">{{ \Illuminate\Support\Str::limit($backup['snapshot_id'], 12, '') }}</code>
                            @endif
                        </x-detail-item>
                    </x-detail-list>
                    @if ($backup['status'] === 'failed')
                        <p class="backup-status-note backup-status-note--danger">
                            Backup terakhir gagal. Detail kesalahan ada di log server; jalankan ulang setelah penyebabnya
                            diperbaiki.
                        </p>
                    @endif
                @endif
            </x-section-card>

            @php($restoreBadge = $badgeFor($restore['status']))
            @php($checkBadge = $badgeFor($check['status']))
            <x-section-card title="Verifikasi backup">
                <x-slot:actions>
                    <x-badge :color="$restoreBadge['color']">Uji restore: {{ $restoreBadge['label'] }}</x-badge>
                </x-slot:actions>

                <x-detail-list class="detail-list--single">
                    <x-detail-item label="Uji restore terakhir">
                        @if ($restore['tested_at'])
                            {{ $formatDate($restore['tested_at']) }}
                            <span class="text-body-secondary">({{ $relative($restore['tested_at']) }})</span>
                        @else
                            Belum pernah
                        @endif
                    </x-detail-item>
                    <x-detail-item label="Pemeriksaan repository">
                        <x-badge :color="$checkBadge['color']">{{ $checkBadge['label'] }}</x-badge>
                        @if ($check['checked_at'])
                            <span class="text-body-secondary">{{ $relative($check['checked_at']) }}</span>
                        @endif
                    </x-detail-item>
                </x-detail-list>

                @if ($restore['status'] === 'failed')
                    <p class="backup-status-note backup-status-note--danger">
                        Uji restore terakhir gagal: backup belum terbukti bisa dipulihkan.
                    </p>
                @endif

                <p class="backup-status-note">
                    Uji restore memulihkan snapshot terbaru ke folder sementara lalu memastikan dump database dan folder
                    storage ada di dalamnya. Data yang sedang dipakai aplikasi tidak disentuh.
                </p>
            </x-section-card>
        </div>
    </x-app-page>
@endsection
