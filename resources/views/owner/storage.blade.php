@extends('layouts.app')

@section('title', 'Penyimpanan - System Owner')

@section('content')
    @php
        $formatBytes = static fn ($bytes): string => \App\Support\OwnerMetricFormatter::bytes($bytes);
        $files = $storage['logical_application_files'];
        $database = $storage['database'];
        $volume = $storage['host_volume'];
        $usedPercent = $volume['status'] === 'available' ? (float) $volume['used_percent'] : null;
        $capacityLevel = match (true) {
            $usedPercent !== null && $usedPercent >= 95 => 'critical',
            $usedPercent !== null && $usedPercent >= 85 => 'high',
            $usedPercent !== null && $usedPercent >= 75 => 'warning',
            default => null,
        };
        $quotaBytes = \App\Services\StorageUsageService::TENANT_QUOTA_BYTES;
    @endphp

    <x-app-page long-footer>
        <x-page-header title="Penyimpanan" subtitle="Ukuran berkas aplikasi, database, dan kapasitas volume server.">
            <x-slot:actions>
                <a class="btn btn-light" href="{{ route('owner.storage') }}">
                    <i class="bi bi-arrow-clockwise" aria-hidden="true"></i> Ukur ulang
                </a>
            </x-slot:actions>
        </x-page-header>

        <div class="report-summary-grid">
            <x-report-card
                label="Berkas aplikasi"
                :value="$formatBytes($files['total_bytes'])"
                :subtitle="number_format($files['total_files'], 0, ',', '.').' berkas'"
                icon="bi-folder2-open"
            />
            <x-report-card
                label="Ukuran database"
                :value="$formatBytes($database['size_bytes'])"
                :subtitle="$database['status'] === 'available' ? 'Alokasi database' : 'Tidak tersedia'"
                icon="bi-database"
            />
            <x-report-card
                label="Volume server terpakai"
                :value="$usedPercent !== null ? number_format($usedPercent, 1, ',', '.').'%' : 'Tidak tersedia'"
                :subtitle="$usedPercent !== null
                    ? $formatBytes($volume['used_bytes']).' dari '.$formatBytes($volume['total_bytes'])
                    : 'Kapasitas fisik tidak tersedia untuk driver ini'"
                icon="bi-device-ssd"
            />
        </div>

        @if ($usedPercent !== null)
            <div class="storage-capacity storage-capacity--{{ $capacityLevel ?? 'normal' }}">
                <div class="progress" role="progressbar" aria-label="Penggunaan volume server"
                    aria-valuenow="{{ $usedPercent }}" aria-valuemin="0" aria-valuemax="100">
                    <div class="progress-bar" style="width: {{ min(100, $usedPercent) }}%"></div>
                </div>
                <div class="storage-capacity__scale" aria-hidden="true">
                    <span>0%</span><span>Waspada 75%</span><span>Batas darurat 95%</span>
                </div>
            </div>
        @endif

        @if ($capacityLevel)
            <div class="alert {{ $capacityLevel === 'critical' ? 'alert-danger' : 'alert-warning' }} mt-3" role="alert">
                <i class="bi bi-exclamation-triangle me-1" aria-hidden="true"></i>
                @if ($capacityLevel === 'critical')
                    Kapasitas volume sudah mencapai 95%. Upload akan ditolak otomatis saat ruang bebas melewati batas darurat.
                @elseif ($capacityLevel === 'high')
                    Kapasitas volume sudah mencapai 85%. Segera bersihkan file tidak terpakai atau tambah kapasitas VPS.
                @else
                    Kapasitas volume sudah mencapai 75%. Pantau pertumbuhan storage dan jadwalkan penambahan kapasitas.
                @endif
            </div>
        @endif

        @unless ($files['is_complete'])
            <div class="alert alert-warning mt-3" role="status">
                <i class="bi bi-exclamation-triangle me-1" aria-hidden="true"></i>
                Sebagian ukuran merupakan estimasi karena ada sumber atau file yang belum dapat diukur.
            </div>
        @endunless

        <div class="owner-storage-grid mt-4">
            <x-data-table title="Kategori berkas" subtitle="Penggunaan logis yang dikelola aplikasi.">
                <table class="table align-middle mb-0">
                    <thead>
                        <tr>
                            <th scope="col" class="table-col-grow">Kategori</th>
                            <th scope="col" class="text-end">Berkas</th>
                            <th scope="col" class="text-end">Ukuran</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($files['categories'] as $category)
                            <tr>
                                <td>
                                    {{ $category['label'] }}
                                    @if ($category['is_estimate'])
                                        <span class="small text-body-secondary">· estimasi</span>
                                    @endif
                                </td>
                                <td class="text-end tabular-nums">{{ number_format($category['files_count'], 0, ',', '.') }}</td>
                                <td class="text-end tabular-nums">
                                    {{ $category['status'] === 'unavailable' ? 'Tidak tersedia' : $formatBytes($category['bytes']) }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </x-data-table>

            <x-data-table title="Pemakaian per koperasi" subtitle="Metadata ukuran saja; tidak ada tautan menuju berkas.">
                <table class="table align-middle mb-0">
                    <thead>
                        <tr>
                            <th scope="col" class="table-col-grow">Koperasi</th>
                            <th scope="col" class="text-end">Berkas</th>
                            <th scope="col" class="text-end">Ukuran</th>
                            <th scope="col" class="text-end">Kuota</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($storage['cooperative_usage']['rows'] as $row)
                            @php($quotaPercent = $quotaBytes > 0 ? ($row['bytes'] / $quotaBytes) * 100 : 0)
                            <tr>
                                <td>
                                    {{ $row['koperasi'] }}
                                    @if ($row['is_estimate'])
                                        <span class="small text-body-secondary">· estimasi</span>
                                    @endif
                                </td>
                                <td class="text-end tabular-nums">{{ number_format($row['files_count'], 0, ',', '.') }}</td>
                                <td class="text-end tabular-nums">{{ $formatBytes($row['bytes']) }}</td>
                                <td class="text-end tabular-nums">
                                    @if ($quotaPercent >= 90)
                                        <x-badge color="bg-danger">{{ number_format($quotaPercent, 0, ',', '.') }}%</x-badge>
                                    @elseif ($quotaPercent >= 75)
                                        <x-badge color="bg-warning">{{ number_format($quotaPercent, 0, ',', '.') }}%</x-badge>
                                    @else
                                        {{ number_format($quotaPercent, 0, ',', '.') }}%
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <x-empty-row :colspan="4">Belum ada file tenant yang dapat diukur.</x-empty-row>
                        @endforelse
                    </tbody>
                </table>
            </x-data-table>
        </div>

        <p class="owner-observability-footnote">
            <i class="bi bi-clock-history" aria-hidden="true"></i>
            Diukur
            {{ \Carbon\CarbonImmutable::parse($storage['measured_at'])->locale('id')->diffForHumans() }}{{ $storage['is_cached_snapshot'] ? ' · hasil cache' : '' }}.
            Kuota per koperasi {{ $formatBytes($quotaBytes) }}.
        </p>
    </x-app-page>
@endsection
