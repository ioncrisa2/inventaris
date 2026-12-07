{{--
    Panel filter yang bisa diciutkan (CLAUDE.md §1). Tidak dibungkus card:
    menyatu dengan latar halaman. Baris atas selalu terlihat (tombol Filter,
    ringkasan teks parameter aktif, pencarian, Reset); field filter lengkap
    ada di area collapse yang tertutup secara default.

    Props:
    - summary: array string parameter aktif yang mudah dibaca, mis.
      ['Unit IT', 'Golongan Kel. 1']. Pencarian tidak perlu dimasukkan
      karena sudah terlihat di input pencarian.
    - active: jumlah filter aktif untuk lencana tombol (default = jumlah
      item summary; isi manual bila summary memuat konteks tetap seperti periode).
    - showReset: tampilkan link Reset (true bila ada filter/pencarian aktif).
    - searchable: false untuk filter tanpa kolom cari (mis. periode analitik);
      tombol "Terapkan" lalu dipasang di akhir field.
    - resetUrl, searchName, searchPlaceholder, action, id, expanded.
    Slot:
    - default: field filter (select, input tanggal, dst.).
    - hidden: input hidden yang perlu ikut terkirim (sort, tab, dst.).
--}}
@props([
    'summary' => [],
    'active' => null,
    'showReset' => false,
    'resetUrl' => null,
    'searchName' => 'search',
    'searchPlaceholder' => 'Cari data...',
    'action' => null,
    'id' => 'filterPanel',
    'expanded' => false,
    'searchable' => true,
])

@php
    $summaryItems = collect($summary)->filter(fn ($item) => filled($item))->values();
    $activeCount = (int) ($active ?? $summaryItems->count());
    $searchValue = request($searchName);
    $bodyId = $id.'Fields';
@endphp

<form
    method="GET"
    action="{{ $action ?? url()->current() }}"
    {{ $attributes->class(['filter-panel d-print-none']) }}
    data-report-filter-form
>
    {{ $hidden ?? '' }}

    <div class="filter-panel__bar">
        <button
            class="btn btn-light filter-panel__toggle"
            type="button"
            data-bs-toggle="collapse"
            data-bs-target="#{{ $bodyId }}"
            aria-expanded="{{ $expanded ? 'true' : 'false' }}"
            aria-controls="{{ $bodyId }}"
        >
            <i class="bi bi-sliders2" aria-hidden="true"></i>
            <span>Filter</span>
            @if ($activeCount > 0)
                <span class="filter-panel__count" aria-label="{{ $activeCount }} filter aktif">{{ $activeCount }}</span>
            @endif
            <i class="bi bi-chevron-down filter-panel__chevron" aria-hidden="true"></i>
        </button>

        <p class="filter-panel__summary" data-filter-summary>
            @if ($summaryItems->isNotEmpty())
                <span class="visually-hidden">Filter aktif:</span>
                {{ $summaryItems->implode(' · ') }}
            @else
                Semua data, tanpa filter
            @endif
        </p>

        @if ($searchable)
            <div class="filter-panel__search">
                <label class="visually-hidden" for="{{ $id }}Search">{{ $searchPlaceholder }}</label>
                <div class="input-group">
                    <span class="input-group-text" aria-hidden="true"><i class="bi bi-search"></i></span>
                    <input
                        type="search"
                        id="{{ $id }}Search"
                        name="{{ $searchName }}"
                        value="{{ $searchValue }}"
                        class="form-control"
                        placeholder="{{ $searchPlaceholder }}"
                    >
                    <button type="submit" class="btn btn-primary">Cari</button>
                </div>
            </div>
        @endif

        @if ($showReset && $resetUrl)
            <a href="{{ $resetUrl }}" class="filter-panel__reset">Reset filter</a>
        @endif
    </div>

    <div class="collapse{{ $expanded ? ' show' : '' }}" id="{{ $bodyId }}">
        <div class="filter-panel__fields">
            {{ $slot }}
            @unless ($searchable)
                <button type="submit" class="btn btn-primary">Terapkan</button>
            @endunless
        </div>
    </div>
</form>
