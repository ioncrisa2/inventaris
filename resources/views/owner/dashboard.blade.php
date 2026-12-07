@extends('layouts.app')

@section('title', 'Ringkasan Platform - System Owner')

@php
    $cards = collect($analytics['kartu'])->keyBy('key');
    $koperasiStatus = $analytics['platform']['koperasi'];
    $healthLabels = [
        'healthy' => 'Sehat',
        'warning' => 'Perlu perhatian',
        'critical' => 'Kritis',
        'unknown' => 'Tidak diketahui',
    ];
    $healthValue = $healthStatus ? ($healthLabels[$healthStatus['status']] ?? 'Tidak diketahui') : 'Belum diperiksa';
    $healthSubtitle = $healthStatus
        ? 'Dicek '.\Carbon\CarbonImmutable::parse($healthStatus['checked_at'])->locale('id')->diffForHumans()
        : 'Buka untuk menjalankan pemeriksaan';
    $koperasiStatusRows = [
        ['key' => 'aktif', 'label' => 'Aktif', 'value' => $koperasiStatus['aktif']],
        ['key' => 'segera-berakhir', 'label' => 'Segera berakhir', 'value' => $koperasiStatus['akan_kedaluwarsa']],
        ['key' => 'kedaluwarsa', 'label' => 'Kedaluwarsa', 'value' => $koperasiStatus['kedaluwarsa']],
        ['key' => 'nonaktif', 'label' => 'Nonaktif', 'value' => $koperasiStatus['nonaktif']],
    ];
    $format = static fn ($value): string => number_format((int) $value, 0, ',', '.');
@endphp

@section('content')
    <x-app-page long-footer>
        <x-page-header title="Ringkasan Platform">
            <x-slot:actions>
                <span class="owner-updated-at">
                    <i class="bi bi-clock-history" aria-hidden="true"></i>
                    Diperbarui
                    {{ \Carbon\CarbonImmutable::parse($analytics['diperbaruiPada'])->locale('id')->diffForHumans() }}
                </span>
            </x-slot:actions>
        </x-page-header>

        {{-- 1. Hal yang menuntut keputusan owner, paling mendesak di atas. --}}
        <section class="owner-attention" aria-labelledby="ownerAttentionTitle">
            <header class="owner-attention__header">
                <h2 id="ownerAttentionTitle">Perlu tindakan</h2>
                @if (count($attentionItems) > 0)
                    <span class="badge bg-secondary">{{ count($attentionItems) }}</span>
                @endif
            </header>

            @if (count($attentionItems) === 0)
                <p class="owner-attention__empty">
                    <i class="bi bi-check2-circle" aria-hidden="true"></i>
                    Semua aman — tidak ada yang perlu ditindak saat ini.
                </p>
            @else
                <ul class="owner-attention__list">
                    @foreach ($attentionItems as $item)
                        <li class="owner-attention__item owner-attention__item--{{ $item['severity'] }}">
                            <i class="bi {{ $item['icon'] }} owner-attention__icon" aria-hidden="true"></i>
                            <div class="owner-attention__text">
                                <span class="visually-hidden">{{ ['danger' => 'Mendesak', 'warning' => 'Perhatian', 'info' => 'Info'][$item['severity']] }}:</span>
                                <strong>{{ $item['title'] }}</strong>
                                @if ($item['detail'])
                                    <span>{{ $item['detail'] }}</span>
                                @endif
                            </div>
                            <a class="btn btn-sm btn-light" href="{{ $item['url'] }}">{{ $item['action'] }}</a>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        {{-- 2. Angka kunci; tiap kartu membuka halaman rinciannya. --}}
        <div class="report-summary-grid owner-key-metrics">
            <x-report-card
                label="Koperasi aktif"
                :value="$format($cards['koperasi_aktif']['nilai'] ?? 0)"
                :subtitle="$format($koperasiStatus['akan_kedaluwarsa']).' segera berakhir'"
                icon="bi-buildings"
                :href="route('owner.koperasi.index')"
            />
            <x-report-card
                label="Akun tenant"
                :value="$format($cards['akun_tenant']['nilai'] ?? 0)"
                subtitle="Seluruh koperasi"
                icon="bi-person-check"
                :href="route('owner.userlist.index')"
            />
            <x-report-card
                label="Backlog request"
                :value="$format($requestStatistics['backlog'])"
                :subtitle="$format($requestStatistics['submitted']).' baru · '.$format($requestStatistics['needs_information']).' butuh info'"
                icon="bi-inboxes"
                :href="route('owner.product-requests.index')"
            />
            <x-report-card
                label="Status sistem"
                :value="$healthValue"
                :subtitle="$healthSubtitle"
                icon="bi-heart-pulse"
                :href="route('owner.system-health')"
            />
        </div>

        {{-- 3. Periode untuk grafik dan tabel perbandingan di bawah. --}}
        @include('owner.partials.analytics-filter', [
            'action' => route('owner.dashboard'),
            'filters' => $filters,
            'showKoperasi' => false,
            'showModule' => false,
        ])

        <div class="owner-dashboard-grid mt-4">
            <div class="owner-dashboard-grid__main">
                @include('owner.partials.chart', [
                    'id' => 'ownerGrowthChart',
                    'title' => 'Pertumbuhan platform',
                    'subtitle' => 'Penambahan data baru per bulan pada periode terpilih.',
                    'chart' => $analytics['grafik']['pertumbuhan'],
                ])
            </div>

            <x-section-card title="Status koperasi" subtitle="Posisi pada akhir periode." class="owner-status-card">
                <ul class="owner-status-list">
                    @foreach ($koperasiStatusRows as $row)
                        <li>
                            <a href="{{ route('owner.koperasi.index', ['status' => $row['key']]) }}">
                                <span>
                                    <x-badge :color="\App\Support\KoperasiStatus::BADGES[$row['key']]">{{ $row['label'] }}</x-badge>
                                </span>
                                <strong>{{ $format($row['value']) }}</strong>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </x-section-card>
        </div>

        <x-data-table title="Perbandingan koperasi" subtitle="Ringkasan terukur pada periode terpilih untuk menentukan area yang perlu diperhatikan." class="mt-4">
            <x-slot:toolbar>
                <a class="btn btn-sm btn-light" href="{{ route('owner.analytics', $filters) }}">Buka analitik lengkap</a>
            </x-slot:toolbar>
            <table class="table align-middle mb-0">
                <thead>
                    <tr>
                        <th scope="col" class="table-col-grow">Koperasi</th>
                        <th scope="col" class="text-end">Barang</th>
                        <th scope="col" class="text-end">Nilai inventaris</th>
                        <th scope="col" class="text-end">Karyawan aktif</th>
                        <th scope="col" class="text-end">Absensi</th>
                        <th scope="col" class="table-col-shrink">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($analytics['perbandinganKoperasi'] as $row)
                        <tr>
                            <td>{{ $row['nama'] }}</td>
                            <td class="text-end">{{ $format($row['total_barang']) }}</td>
                            <td class="text-end">{{ \App\Support\OwnerMetricFormatter::rupiah($row['nilai_inventaris']) }}</td>
                            <td class="text-end">{{ $format($row['karyawan_aktif']) }}</td>
                            <td class="text-end">{{ $format($row['total_absensi']) }}</td>
                            <td class="text-nowrap">
                                <a class="btn btn-sm btn-light"
                                    href="{{ route('owner.analytics.koperasi', [
                                        'koperasi' => $row['id'],
                                        'tanggal_awal' => $filters['tanggal_awal'],
                                        'tanggal_akhir' => $filters['tanggal_akhir'],
                                    ]) }}">
                                    Ringkasan
                                </a>
                            </td>
                        </tr>
                    @empty
                        <x-empty-row :colspan="6">Belum ada koperasi untuk dibandingkan.</x-empty-row>
                    @endforelse
                </tbody>
            </table>
        </x-data-table>

        <div class="mt-4">@include('owner.partials.privacy-note')</div>
    </x-app-page>
@endsection
