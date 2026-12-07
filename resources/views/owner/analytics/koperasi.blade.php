@extends('layouts.app')

@section('title', 'Ringkasan ' . $koperasi['nama'] . ' - System Owner')

@section('content')
    <x-app-page long-footer>
        <x-page-header :title="$koperasi['nama']" :back-url="route('owner.analytics', [
            'tanggal_awal' => $filters['tanggal_awal'],
            'tanggal_akhir' => $filters['tanggal_akhir'],
            'modul' => $filters['modul'],
        ])" subtitle="Ringkasan agregat koperasi pada periode terpilih.">
            <x-slot:actions>
                <a class="btn btn-light" href="{{ route('owner.koperasi.index', ['search' => $koperasi['nama']]) }}">
                    <i class="bi bi-buildings" aria-hidden="true"></i> Lihat di Daftar Koperasi
                </a>
            </x-slot:actions>
        </x-page-header>

        @include('owner.partials.analytics-filter', [
            'action' => route('owner.analytics'),
            'filters' => $filters,
            'koperasis' => $analytics['pilihanKoperasi'],
        ])

        <div class="mt-4">
            @include('owner.partials.metric-cards', ['cards' => $analytics['kartu']])
        </div>

        <div class="owner-analytics-stack">
            @include('owner.partials.analytics-sections')
        </div>

        <div class="mt-4">@include('owner.partials.privacy-note')</div>
    </x-app-page>
@endsection
