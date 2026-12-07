@extends('layouts.app')

@section('title', 'Daftar Koperasi - System Owner')

@php
    use App\Support\KoperasiStatus;
    use App\Support\OwnerMetricFormatter;

    $activeStatus = $filters['status'] ?? null;
    $filterSummary = array_values(array_filter([
        $activeStatus ? 'Status: '.KoperasiStatus::LABELS[$activeStatus] : null,
    ]));
    $statusCards = [
        ['key' => null, 'label' => 'Semua koperasi', 'value' => $summary['total'], 'icon' => 'bi-buildings'],
        ['key' => 'aktif', 'label' => 'Aktif', 'value' => $summary['aktif'], 'icon' => 'bi-check2-circle'],
        ['key' => 'segera-berakhir', 'label' => 'Segera berakhir', 'value' => $summary['akan_kedaluwarsa'], 'icon' => 'bi-hourglass-split'],
        ['key' => 'kedaluwarsa', 'label' => 'Kedaluwarsa', 'value' => $summary['kedaluwarsa'], 'icon' => 'bi-calendar-x'],
        ['key' => 'nonaktif', 'label' => 'Nonaktif', 'value' => $summary['nonaktif'], 'icon' => 'bi-pause-circle'],
    ];
@endphp

@section('content')
<x-app-page>
    <x-page-header
        title="Daftar Koperasi"
        subtitle="Status langganan dan pemakaian tiap koperasi. Perubahan masa aktif atau status dilakukan Super Admin."
    />

    <div class="report-summary-grid">
        @foreach ($statusCards as $card)
            <x-report-card
                :label="$card['label']"
                :value="number_format($card['value'], 0, ',', '.')"
                :icon="$card['icon']"
                :href="route('owner.koperasi.index', array_filter(['status' => $card['key'], 'search' => $filters['search'] ?? null]))"
                :active="$activeStatus === $card['key']"
            />
        @endforeach
    </div>

    <x-filter-panel
        :summary="$filterSummary"
        :show-reset="filled($filters['search'] ?? null) || $activeStatus"
        :reset-url="route('owner.koperasi.index')"
        search-placeholder="Cari nama koperasi"
        id="koperasiFilter"
    >
        <label class="visually-hidden" for="koperasi_status">Status</label>
        <select class="form-select" id="koperasi_status" name="status" onchange="this.form.submit()">
            <option value="">Status: Semua</option>
            @foreach (KoperasiStatus::LABELS as $key => $label)
                <option value="{{ $key }}" @selected($activeStatus === $key)>{{ $label }}</option>
            @endforeach
        </select>
    </x-filter-panel>

    <x-data-table :paginator="$koperasis">
        <table class="table align-middle mb-0">
            <thead>
                <tr>
                    <th scope="col" class="table-col-grow">Koperasi</th>
                    <th scope="col">Status</th>
                    <th scope="col">Masa aktif</th>
                    <th scope="col" class="text-end">Pengguna</th>
                    <th scope="col" class="text-end">Storage</th>
                    <th scope="col">Override fitur</th>
                    <th scope="col" class="table-col-shrink">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($koperasis as $row)
                    @php
                        $koperasi = $row['model'];
                        $expiresAt = $koperasi->expires_at;
                        $daysLeft = $expiresAt ? (int) now()->startOfDay()->diffInDays($expiresAt->copy()->startOfDay(), false) : null;
                        $storagePercent = min(100, round($row['storage_bytes'] / max(1, $quotaBytes) * 100));
                    @endphp
                    <tr>
                        <td>{{ $koperasi->nama }}</td>
                        <td>
                            <x-badge :color="KoperasiStatus::BADGES[$row['status']]">{{ KoperasiStatus::LABELS[$row['status']] }}</x-badge>
                        </td>
                        <td class="text-nowrap">
                            @if ($expiresAt)
                                {{ $expiresAt->translatedFormat('j M Y') }}
                                <div class="small text-body-secondary">
                                    @if ($daysLeft > 0)
                                        sisa {{ $daysLeft }} hari
                                    @elseif ($daysLeft === 0)
                                        berakhir hari ini
                                    @else
                                        lewat {{ abs($daysLeft) }} hari
                                    @endif
                                </div>
                            @else
                                Tanpa batas
                            @endif
                        </td>
                        <td class="text-end">{{ number_format($koperasi->users_count, 0, ',', '.') }}</td>
                        <td class="text-end">
                            {{ OwnerMetricFormatter::bytes($row['storage_bytes']) }}
                            <div class="small text-body-secondary">{{ $storagePercent }}% dari kuota</div>
                        </td>
                        <td>
                            @if ($row['overrides']->isEmpty())
                                <span class="text-body-secondary">Mengikuti global</span>
                            @else
                                {{ $row['overrides']->count() }} fitur
                                <div class="small text-body-secondary">
                                    {{ $row['overrides']->map(fn ($override) => $override['label'].' ('.($override['enabled'] ? 'aktif' : 'nonaktif').')')->implode(', ') }}
                                </div>
                            @endif
                        </td>
                        <td class="text-nowrap">
                            <div class="table-actions">
                                <a class="btn btn-sm btn-light" href="{{ route('owner.analytics.koperasi', $koperasi) }}">Analitik</a>
                                <a class="btn btn-sm btn-light" href="{{ route('owner.userlist.index', ['koperasi_id' => $koperasi->id]) }}">Pengguna</a>
                            </div>
                        </td>
                    </tr>
                @empty
                    <x-empty-row :colspan="7">
                        @if (filled($filters['search'] ?? null) || $activeStatus)
                            Tidak ada koperasi yang cocok dengan filter.
                            <a href="{{ route('owner.koperasi.index') }}">Hapus filter</a>.
                        @else
                            Belum ada koperasi terdaftar.
                        @endif
                    </x-empty-row>
                @endforelse
            </tbody>
        </table>
    </x-data-table>
</x-app-page>
@endsection
