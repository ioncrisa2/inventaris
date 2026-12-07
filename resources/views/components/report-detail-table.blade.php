{{-- Kartu tabel rincian laporan (header tabel sticky, tfoot sticky). --}}
@props([
    'paginator' => null,
    'unit' => 'data',
])

<div {{ $attributes->class(['report-table-card']) }}>
    @isset($header)
        <div class="report-table-card__header">
            {{ $header }}
        </div>
    @endisset

    <div class="report-table-wrapper">
        {{ $slot }}
    </div>

    @if ($paginator)
        <x-report-pagination :paginator="$paginator" :unit="$unit" />
    @endif
</div>
