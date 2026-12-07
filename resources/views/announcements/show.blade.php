@extends('layouts.app')

@section('title', $withdrawn ? 'Pengumuman ditarik' : $announcement->title)

@section('content')
<x-app-page>
    <x-page-header :title="$withdrawn ? 'Pengumuman ditarik' : $announcement->title">
        <x-slot:actions><a class="btn btn-light" href="{{ route('notifications.index') }}">Kembali ke Notifikasi</a></x-slot:actions>
    </x-page-header>

    <article class="card content-narrow">
        <div class="card-body">
            @if ($withdrawn)
                <x-empty-state icon="bi-megaphone" title="Pengumuman ini sudah ditarik">
                    Pengelola platform menarik pengumuman ini pada
                    {{ $announcement->withdrawn_at->locale('id')->translatedFormat('j F Y, H:i') }}. Isinya tidak lagi berlaku.
                </x-empty-state>
            @else
                <div class="d-flex flex-wrap align-items-center gap-2 mb-3">
                    <span class="badge {{ $announcement->priority === 'critical' ? 'bg-danger' : ($announcement->priority === 'warning' ? 'bg-warning' : 'bg-info') }}">{{ \App\Models\PlatformAnnouncement::PRIORITY_LABELS[$announcement->priority] ?? ucfirst($announcement->priority) }}</span>
                    <span class="text-body-secondary">Diterbitkan {{ $announcement->published_at->locale('id')->translatedFormat('j F Y, H:i') }}</span>
                </div>
                <div class="text-prewrap">{{ $announcement->body }}</div>
            @endif
        </div>
    </article>
</x-app-page>
@endsection
