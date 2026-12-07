@props([
    'title',
    'subtitle' => null,
    'excelUrl' => null,
    'printUrl' => null,
    'pdfUrl' => null,
    'searchPlaceholder' => 'Cari data...',
    'hasActiveFilters' => false,
    'resetUrl' => null,
    'paginator' => null,
    'unit' => 'data',
    'searchName' => 'search',
    'filterSummary' => [],
    'filterCount' => null,
])

@php
    $currentQuery = request()->query();
    // Tab aktif dibaca dari ?tab= supaya pagination/sort (yang me-reload
    // halaman) tetap di tab Rincian, dan tab Rekap bisa ditautkan langsung.
    $activeTab = request('tab') === 'rekap' ? 'rekap' : 'rincian';
@endphp

<x-app-page>
    {{-- 1. Header: Judul Laporan + Tombol Export ▾ --}}
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 report-page-header">
        <div>
            <h1 class="report-page-header__title">{{ $title }}</h1>
            @if ($subtitle)
                <p class="text-body-secondary small mb-0 mt-1">{{ $subtitle }}</p>
            @endif
        </div>

        <div class="d-flex align-items-center gap-2 d-print-none">
            @isset($headerActions)
                {{ $headerActions }}
            @endisset

            <div class="dropdown">
                <button
                    class="btn btn-outline-primary dropdown-toggle d-inline-flex align-items-center gap-2"
                    type="button"
                    id="exportDropdownMenuButton"
                    data-bs-toggle="dropdown"
                    aria-expanded="false"
                >
                    <i class="bi bi-box-arrow-up-right" aria-hidden="true"></i>
                    <span>Export</span>
                </button>
                <ul class="dropdown-menu dropdown-menu-end shadow-sm" aria-labelledby="exportDropdownMenuButton">
                    @if ($excelUrl)
                        <li>
                            <a class="dropdown-item d-flex align-items-center gap-2" href="{{ $excelUrl }}">
                                <i class="bi bi-file-earmark-excel" aria-hidden="true"></i>
                                <span>Export Excel</span>
                            </a>
                        </li>
                    @endif
                    @if ($printUrl)
                        <li>
                            <a class="dropdown-item d-flex align-items-center gap-2" href="{{ $printUrl }}" target="_blank" rel="noopener">
                                <i class="bi bi-printer" aria-hidden="true"></i>
                                <span>Cetak</span>
                            </a>
                        </li>
                    @endif
                    <li>
                        @if ($pdfUrl)
                            <a class="dropdown-item d-flex align-items-center gap-2" href="{{ $pdfUrl }}" target="_blank" rel="noopener">
                                <i class="bi bi-file-earmark-pdf" aria-hidden="true"></i>
                                <span>Export PDF</span>
                            </a>
                        @else
                            <button class="dropdown-item d-flex align-items-center justify-content-between text-body-secondary disabled" type="button" disabled title="Ekspor PDF belum tersedia">
                                <span class="d-flex align-items-center gap-2">
                                    <i class="bi bi-file-earmark-pdf" aria-hidden="true"></i>
                                    <span>Export PDF</span>
                                </span>
                                <span class="badge bg-secondary">Belum tersedia</span>
                            </button>
                        @endif
                    </li>
                </ul>
            </div>
        </div>
    </div>

    {{-- 2. Panel filter collapsible: baris ringkasan + pencarian selalu
         terlihat, field filter lengkap di area yang bisa diciutkan. --}}
    <x-filter-panel
        :summary="$filterSummary"
        :active="$filterCount"
        :show-reset="$hasActiveFilters"
        :reset-url="$resetUrl ?? url()->current()"
        :search-name="$searchName"
        :search-placeholder="$searchPlaceholder"
        id="reportFilter"
    >
        <x-slot:hidden>
            {{-- Pertahankan sort, mode, per_page, dan tab aktif saat filter dikirim. --}}
            @foreach(request()->only(['sort', 'direction', 'mode', 'per_page', 'tab']) as $k => $v)
                @if(filled($v) && is_string($v))
                    <input type="hidden" name="{{ $k }}" value="{{ $v }}">
                @endif
            @endforeach
        </x-slot:hidden>

        @isset($filters)
            {{ $filters }}
        @endisset
    </x-filter-panel>

    {{-- 3. Kartu ringkasan (stat widget) --}}
    @isset($cards)
        <div class="report-summary-grid report-stat-grid">
            {{ $cards }}
        </div>
    @endisset

    {{-- 4. Rekap + Rincian: dipisah ke dua tab (CLAUDE.md §1), bukan
         ditumpuk atas-bawah. Tanpa rekap, tabel rincian tampil langsung. --}}
    @isset($recap)
        <x-tabs
            :tabs="[
                'rincian' => ['label' => 'Rincian'],
                'rekap' => ['label' => 'Rekapitulasi'],
            ]"
            :active="$activeTab"
            class="report-view-tabs"
            data-report-view-tabs
        >
            <div @class(['tab-pane fade', 'show active' => $activeTab === 'rincian']) id="rincian" role="tabpanel" aria-labelledby="rincian-tab" tabindex="0">
                <x-report-detail-table :paginator="$paginator" :unit="$unit">
                    @isset($tableHeader)
                        <x-slot:header>{{ $tableHeader }}</x-slot:header>
                    @endisset
                    {{ $slot }}
                </x-report-detail-table>
            </div>

            <div @class(['tab-pane fade', 'show active' => $activeTab === 'rekap']) id="rekap" role="tabpanel" aria-labelledby="rekap-tab" tabindex="0">
                <div class="report-recap-grid">
                    {{ $recap }}
                </div>
            </div>
        </x-tabs>
    @else
        <x-report-detail-table :paginator="$paginator" :unit="$unit">
            @isset($tableHeader)
                <x-slot:header>{{ $tableHeader }}</x-slot:header>
            @endisset
            {{ $slot }}
        </x-report-detail-table>
    @endisset
</x-app-page>
