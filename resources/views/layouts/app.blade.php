<!DOCTYPE html>
<html lang="id-ID">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Sistem Inventaris & Kepegawaian')</title>

    <script src="{{ Vite::asset('resources/js/theme.js') }}"></script>
    @vite('resources/css/app.css')
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Geist:wght@400;500;600&family=Geist+Mono:wght@400;500&display=swap" rel="stylesheet">
</head>

<body class="bg-body-tertiary">
    <a class="visually-hidden-focusable position-absolute top-0 start-0 z-3 m-2 btn btn-light" href="#main-content">Lewati ke konten</a>

    <nav class="app-topbar-nav navbar navbar-expand-lg">
        <div class="container-fluid px-0">
            <a class="navbar-brand app-topbar-nav-brand" href="{{ route('dashboard') }}">
                <img src="{{ app(\App\Services\IdentitasAplikasiService::class)->logoUrl() ?? asset('assets/img/logo-koperasi.png') }}" alt="Logo" class="sidebar-logo">
                <span>{{ app(\App\Services\IdentitasAplikasiService::class)->nama() }}</span>
            </a>
            <button
                class="navbar-toggler"
                type="button"
                data-bs-toggle="collapse"
                data-bs-target="#topbarNavCollapse"
                aria-controls="topbarNavCollapse"
                aria-expanded="false"
                aria-label="Buka menu"
            >
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="topbarNavCollapse">
                @include('partials.topbar-menu')
                <div class="app-topbar-account mt-3 mt-lg-0">
                    <x-tenant-context />
                    @include('partials.topbar-actions')
                </div>
            </div>
        </div>
    </nav>

    <div class="app-shell">
        @include('partials.sidebar')

        <main class="app-main" id="main-content" tabindex="-1">
            <header class="app-topbar">
                <button
                    type="button"
                    class="btn btn-light border sidebar-desktop-toggle d-none d-lg-inline-flex"
                    id="sidebarToggle"
                    aria-label="Ciutkan atau lebarkan menu"
                    title="Ciutkan/lebarkan menu"
                >
                    <i class="bi bi-list"></i>
                </button>

                <div class="app-topbar-account ms-auto">
                    <x-tenant-context />
                    @include('partials.topbar-actions')
                </div>
            </header>

            @if (session()->has('impersonated_by'))
                <div class="alert alert-warning rounded-0 d-flex justify-content-between align-items-center mb-0 px-4 py-3" style="border-left: 0; border-right: 0;" role="alert">
                    <div class="d-flex align-items-center gap-2">
                        <i class="bi bi-exclamation-triangle-fill fs-5"></i>
                        <div>
                            <strong>Mode Penyamaran Aktif</strong>
                            <span class="d-none d-sm-inline"> — Anda bertindak sebagai {{ auth()->user()->name }}.</span>
                        </div>
                    </div>
                    <form action="{{ route('impersonate.leave') }}" method="POST" class="m-0">
                        @csrf
                        <button type="submit" class="btn btn-dark btn-sm">Kembali ke Owner</button>
                    </form>
                </div>
            @endif

            <div class="app-main-content">
                @yield('content')
            </div>
        </main>
    </div>

    <div class="modal fade" id="confirmDeleteModal" tabindex="-1" aria-labelledby="confirmDeleteModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="confirmDeleteModalLabel">
                        <i class="bi bi-exclamation-triangle text-danger"></i>
                        <span id="confirmDeleteTitle">Konfirmasi Hapus</span>
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <p id="confirmDeleteMessage" class="mb-0">Yakin ingin menghapus data ini? Tindakan ini tidak bisa dibatalkan.</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal" id="confirmDeleteCancel">Batal</button>
                    <form id="confirmDeleteForm" method="POST" action="#">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-danger">
                            <i class="bi bi-trash"></i>
                            Ya, Hapus
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="confirmLogoutModal" tabindex="-1" aria-labelledby="confirmLogoutModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="confirmLogoutModalLabel">Konfirmasi Logout</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <p class="mb-0">Yakin ingin keluar dari sistem?</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                    <form action="{{ route('logout') }}" method="POST">
                        @csrf
                        <button type="submit" class="btn btn-danger">
                            <i class="bi bi-box-arrow-right"></i>
                            Ya, Logout
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <div class="settings-save-toast" data-settings-save-toast role="status" aria-live="polite" hidden>
        <i class="bi bi-check-circle" aria-hidden="true"></i>
        Perubahan tampilan disimpan.
    </div>
    @vite('resources/js/app.js')
</body>

</html>
