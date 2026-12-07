@props(['action', 'filters', 'koperasis' => [], 'showKoperasi' => true, 'showModule' => true])

@php
    $modules = [
        'semua' => 'Semua modul',
        'inventaris' => 'Inventaris',
        'kepegawaian' => 'Kepegawaian',
        'absensi' => 'Absensi',
        'penggajian' => 'Penggajian',
    ];
    $formatDate = static fn (string $date): string => rescue(
        fn () => \Carbon\Carbon::parse($date)->translatedFormat('j M Y'),
        $date,
        false,
    );
    $selectedKoperasi = $showKoperasi && filled($filters['koperasi_id'] ?? null)
        ? collect($koperasis)->firstWhere('id', (int) $filters['koperasi_id'])
        : null;
    $selectedModule = $showModule ? ($filters['modul'] ?? 'semua') : 'semua';

    // Periode selalu tampil di ringkasan (konteks laporan), tetapi lencana
    // hanya menghitung filter tambahan yang dipilih pengguna.
    $filterSummary = array_values(array_filter([
        $formatDate($filters['tanggal_awal']).' – '.$formatDate($filters['tanggal_akhir']),
        $selectedKoperasi['nama'] ?? null,
        $selectedModule !== 'semua' ? $modules[$selectedModule] : null,
    ]));
    $filterCount = ($selectedKoperasi ? 1 : 0) + ($selectedModule !== 'semua' ? 1 : 0);
@endphp

<x-filter-panel
    :action="$action"
    :summary="$filterSummary"
    :active="$filterCount"
    :searchable="false"
    :show-reset="$filterCount > 0 || request()->hasAny(['tanggal_awal', 'tanggal_akhir'])"
    :reset-url="$action"
    :expanded="$errors->any()"
    id="ownerAnalyticsFilter"
>
    @unless ($showModule)
        <x-slot:hidden>
            <input type="hidden" name="modul" value="semua">
        </x-slot:hidden>
    @endunless

    <div class="filter-panel__field">
        <label class="form-label" for="ownerTanggalAwal">Tanggal awal</label>
        <input class="form-control" id="ownerTanggalAwal" type="date" name="tanggal_awal"
            value="{{ $filters['tanggal_awal'] }}" required>
    </div>
    <div class="filter-panel__field">
        <label class="form-label" for="ownerTanggalAkhir">Tanggal akhir</label>
        <input class="form-control" id="ownerTanggalAkhir" type="date" name="tanggal_akhir"
            value="{{ $filters['tanggal_akhir'] }}" max="{{ now()->toDateString() }}" required>
    </div>
    @if ($showKoperasi)
        <div class="filter-panel__field">
            <label class="form-label" for="ownerKoperasi">Koperasi</label>
            <select class="form-select" id="ownerKoperasi" name="koperasi_id">
                <option value="">Seluruh koperasi</option>
                @foreach ($koperasis as $option)
                    <option value="{{ $option['id'] }}" @selected((int) ($filters['koperasi_id'] ?? 0) === $option['id'])>
                        {{ $option['nama'] }}
                    </option>
                @endforeach
            </select>
        </div>
    @endif
    @if ($showModule)
        <div class="filter-panel__field">
            <label class="form-label" for="ownerModul">Modul</label>
            <select class="form-select" id="ownerModul" name="modul">
                @foreach ($modules as $value => $label)
                    <option value="{{ $value }}" @selected($selectedModule === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
    @endif
</x-filter-panel>

@if ($errors->any())
    <div class="alert alert-danger mt-3 mb-0" role="alert">
        {{ $errors->first() }}
    </div>
@endif
