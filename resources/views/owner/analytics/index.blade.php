@extends('layouts.app')

@section('title', 'Analitik Koperasi - System Owner')

@section('content')
    <x-app-page long-footer>
        <x-page-header title="Analitik Koperasi" subtitle="Agregat lintas koperasi pada periode terpilih." />

        @include('owner.partials.analytics-filter', [
            'action' => route('owner.analytics'),
            'filters' => $filters,
            'koperasis' => $analytics['pilihanKoperasi'],
        ])

        <div class="mt-4">
            @include('owner.partials.metric-cards', ['cards' => $analytics['kartu']])
        </div>

        @include('owner.partials.chart', [
            'id' => 'ownerGlobalGrowthChart',
            'title' => 'Pertumbuhan lintas koperasi',
            'subtitle' => 'Jumlah record baru per bulan, bukan aktivitas individual.',
            'chart' => $analytics['grafik']['pertumbuhan'],
        ])

        <x-data-table title="Ringkasan per koperasi" subtitle="Pilih satu baris untuk membuka grafik agregat koperasi tersebut." class="mt-4">
            <table class="table align-middle mb-0">
                <thead>
                    <tr>
                        <th scope="col" class="table-col-grow">Koperasi</th>
                        <th scope="col" class="text-end">Barang</th>
                        <th scope="col" class="text-end">Nilai aset</th>
                        <th scope="col" class="text-end">Karyawan</th>
                        <th scope="col" class="text-end">Gaji bersih</th>
                        <th scope="col" class="table-col-shrink">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($analytics['perbandinganKoperasi'] as $row)
                        <tr>
                            <td>{{ $row['nama'] }}</td>
                            <td class="text-end">{{ number_format($row['total_barang'], 0, ',', '.') }}</td>
                            <td class="text-end">{{ \App\Support\OwnerMetricFormatter::rupiah($row['nilai_inventaris']) }}</td>
                            <td class="text-end">{{ number_format($row['karyawan_aktif'], 0, ',', '.') }}</td>
                            <td class="text-end">{{ \App\Support\OwnerMetricFormatter::rupiah($row['total_gaji_bersih']) }}</td>
                            <td class="text-nowrap">
                                <a class="btn btn-sm btn-light"
                                    href="{{ route('owner.analytics.koperasi', ['koperasi' => $row['id'], ...$filters]) }}">Buka</a>
                            </td>
                        </tr>
                    @empty
                        <x-empty-row :colspan="6">Belum ada data koperasi.</x-empty-row>
                    @endforelse
                </tbody>
            </table>
        </x-data-table>

        <div class="mt-4">@include('owner.partials.privacy-note')</div>
    </x-app-page>
@endsection
