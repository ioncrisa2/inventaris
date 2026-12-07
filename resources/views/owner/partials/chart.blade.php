@props(['id', 'title', 'subtitle' => null, 'chart' => null, 'type' => 'line'])

<x-section-card :title="$title" :subtitle="$subtitle" class="owner-chart-card h-100">
    @if (!empty($chart['labels']) && !empty($chart['series']))
        <div class="owner-chart-wrap">
            <canvas id="{{ $id }}" data-owner-chart data-chart-type="{{ $type }}"
                data-labels='@json($chart['labels'])' data-series='@json($chart['series'])' role="img"
                aria-label="{{ $title }}">
            </canvas>
        </div>
    @else
        <x-empty-state icon="bi-bar-chart" title="Belum ada data" class="empty-state--compact">
            Belum ada data pada periode ini.
        </x-empty-state>
    @endif
</x-section-card>
