@extends('layouts.app')

@section('title', 'Ubah Draf Pengumuman - System Owner')

@section('content')
<x-app-page>
    <x-page-header title="Ubah draf pengumuman" :back-url="route('owner.announcements.index')"
        subtitle="Draf belum dikirim ke siapa pun. Setelah diterbitkan, isi tidak dapat diubah lagi." />

    <div class="content-narrow">
        <x-section-card>
            <form method="POST" action="{{ route('owner.announcements.update', $announcement) }}" id="announcement-edit-form">
                @csrf
                @method('PUT')
                @include('owner.announcements.partials.form-fields', ['announcement' => $announcement])
            </form>
            <x-slot:footer>
                <div class="d-flex justify-content-end gap-2">
                    <a class="btn btn-light" href="{{ route('owner.announcements.index') }}">Batal</a>
                    <button class="btn btn-primary" type="submit" form="announcement-edit-form">Simpan perubahan</button>
                </div>
            </x-slot:footer>
        </x-section-card>
    </div>
</x-app-page>
@endsection
