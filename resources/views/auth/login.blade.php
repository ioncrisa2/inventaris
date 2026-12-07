@extends('layouts.auth')

@section('title', 'Login - Sistem Inventaris & Kepegawaian')

@php($identitas = app(\App\Services\IdentitasAplikasiService::class))

@section('content')
<main class="auth-page">
    <section class="auth-panel" aria-labelledby="authTitle">
        <div class="auth-card">
            <div class="auth-brand">
                <img src="{{ $identitas->logoUrl() ?? asset('assets/img/logo-koperasi.png') }}" alt="Logo {{ $identitas->nama() }}" class="auth-logo">
                <span>{{ $identitas->nama() }}</span>
            </div>

            <h1 id="authTitle" class="auth-title">Masuk ke {{ $identitas->nama() }}</h1>
            <p class="auth-subtitle">Sistem Informasi Inventaris &amp; Kepegawaian</p>

            <form method="POST" action="{{ route('login') }}" class="auth-form">
                @csrf
                <div class="mb-3">
                    <label for="email" class="form-label">Email</label>
                    <input type="email" name="email" id="email" class="form-control @error('email') is-invalid @enderror" value="{{ old('email') }}" autocomplete="email" required autofocus>
                    @error('email') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>

                <div class="mb-3">
                    <x-form.input
                        name="password"
                        label="Password"
                        type="password"
                        autocomplete="current-password"
                        required
                    />
                </div>

                <div class="form-check mb-4">
                    <input type="checkbox" name="remember" id="remember" class="form-check-input" {{ old('remember') ? 'checked' : '' }}>
                    <label class="form-check-label" for="remember">Ingat saya</label>
                </div>

                <button type="submit" class="btn btn-primary w-100">Masuk</button>
            </form>
        </div>
    </section>

    {{-- Foto kantor tampil utuh tanpa lapisan gelap; hanya di layar lebar. --}}
    <div class="auth-visual" aria-hidden="true"></div>
</main>
@endsection
