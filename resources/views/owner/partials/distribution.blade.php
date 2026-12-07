@props(['title', 'items' => []])

<x-section-card :title="$title" class="owner-distribution h-100">
    @php($total = collect($items)->sum(fn($item) => (int) ($item['total'] ?? 0)))
    @forelse($items as $item)
        <div class="owner-distribution__row">
            <div>
                <span>{{ $item['label'] }}</span>
                @if ($item['disembunyikan'] ?? false)
                    <small>{{ $item['pesan'] }}</small>
                @endif
            </div>
            @if (!($item['disembunyikan'] ?? false))
                <strong class="tabular-nums">{{ number_format($item['total'], 0, ',', '.') }}</strong>
            @else
                <i class="bi bi-shield-lock" role="img" aria-label="Nilai disembunyikan"></i>
            @endif
        </div>
        @if (!($item['disembunyikan'] ?? false) && $total > 0)
            <div class="progress owner-distribution__progress" role="progressbar" aria-label="{{ $item['label'] }}"
                aria-valuenow="{{ $item['total'] }}" aria-valuemin="0" aria-valuemax="{{ $total }}">
                <div class="progress-bar" style="width: {{ min(100, ($item['total'] / $total) * 100) }}%"></div>
            </div>
        @endif
    @empty
        <p class="owner-muted-empty mb-0">Belum ada distribusi yang dapat ditampilkan.</p>
    @endforelse
</x-section-card>
