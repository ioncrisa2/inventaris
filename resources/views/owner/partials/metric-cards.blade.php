@props(['cards' => []])

@php
    $icons = [
        'koperasi_aktif' => 'bi-buildings',
        'akun_tenant' => 'bi-person-check',
        'total_barang' => 'bi-box-seam',
        'nilai_inventaris' => 'bi-wallet2',
        'karyawan_aktif' => 'bi-people',
        'total_absensi' => 'bi-calendar-check',
        'total_gaji_bersih' => 'bi-cash-stack',
    ];
    $formatValue = static function (array $card): string {
        $value = $card['nilai'] ?? 0;

        return ($card['format'] ?? 'angka') === 'rupiah'
            ? \App\Support\OwnerMetricFormatter::rupiah((string) $value)
            : number_format((int) $value, 0, ',', '.');
    };
@endphp

<div class="report-summary-grid" aria-label="Ringkasan metrik">
    @foreach ($cards as $card)
        <x-report-card
            :label="$card['label']"
            :value="$formatValue($card)"
            :icon="$icons[$card['key']] ?? 'bi-activity'"
        />
    @endforeach
</div>
