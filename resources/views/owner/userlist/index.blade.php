@extends('layouts.app')

@section('title', 'Daftar Pengguna - System Owner')

@php
    $controller = \App\Http\Controllers\Owner\UserListController::class;
    $filterKeys = ['search', 'koperasi_id', 'role_id', 'aktivitas'];
    $hasFilters = request()->hasAny($filterKeys);
    $selectedRole = filled(request('role_id')) ? $roles->firstWhere('id', (int) request('role_id')) : null;
    $filterSummary = array_values(array_filter([
        filled(request('koperasi_id')) ? $koperasis->firstWhere('id', (int) request('koperasi_id'))?->nama : null,
        $selectedRole?->displayName(),
        request('aktivitas') === $controller::INACTIVE_FILTER ? 'Tidak login > '.$controller::INACTIVE_DAYS.' hari' : null,
    ]));
@endphp

@section('content')
<x-app-page>
    <x-page-header title="Daftar Pengguna"
        subtitle="Akun tenant seluruh koperasi (baca saja). Pengelolaan akun tetap dilakukan Admin Primer di koperasinya." />

    <x-filter-panel
        :action="route('owner.userlist.index')"
        :summary="$filterSummary"
        :show-reset="$hasFilters"
        :reset-url="route('owner.userlist.index')"
        search-placeholder="Cari nama atau email..."
        id="userListFilter"
    >
        <div class="filter-panel__field">
            <label class="form-label" for="userlist_koperasi">Koperasi</label>
            <select class="form-select" id="userlist_koperasi" name="koperasi_id" onchange="this.form.requestSubmit()">
                <option value="">Semua koperasi</option>
                @foreach($koperasis as $koperasi)
                    <option value="{{ $koperasi->id }}" @selected((string) request('koperasi_id') === (string) $koperasi->id)>{{ $koperasi->nama }}</option>
                @endforeach
            </select>
        </div>
        <div class="filter-panel__field">
            <label class="form-label" for="userlist_role">Role</label>
            <select class="form-select" id="userlist_role" name="role_id" onchange="this.form.requestSubmit()">
                <option value="">Semua role</option>
                @foreach($roles as $role)
                    <option value="{{ $role->id }}" @selected((string) request('role_id') === (string) $role->id)>
                        {{ $role->displayName() }} — {{ $role->koperasi?->nama }}
                    </option>
                @endforeach
            </select>
        </div>
        <div class="filter-panel__field">
            <label class="form-label" for="userlist_activity">Aktivitas login</label>
            <select class="form-select" id="userlist_activity" name="aktivitas" onchange="this.form.requestSubmit()">
                <option value="">Semua pengguna</option>
                <option value="{{ $controller::INACTIVE_FILTER }}" @selected(request('aktivitas') === $controller::INACTIVE_FILTER)>
                    Tidak login lebih dari {{ $controller::INACTIVE_DAYS }} hari
                </option>
            </select>
        </div>
    </x-filter-panel>

    <x-data-table :paginator="$users" title="Akun pengguna" class="mt-4">
        <table class="table align-middle mb-0">
            <thead>
                <tr>
                    <th scope="col" class="table-col-grow">Nama</th>
                    <th scope="col">Koperasi</th>
                    <th scope="col">Unit kerja</th>
                    <th scope="col">Role</th>
                    <th scope="col">Login terakhir</th>
                    <th scope="col" class="table-col-shrink">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($users as $user)
                    <tr>
                        <td data-label="Nama">
                            <div>{{ $user->name }}</div>
                            <div class="small text-body-secondary">{{ $user->email }}</div>
                        </td>
                        <td data-label="Koperasi">{{ $user->koperasi?->nama ?? '-' }}</td>
                        <td data-label="Unit kerja">{{ $user->unitKerja?->nama_unit ?? '-' }}</td>
                        <td data-label="Role">
                            @forelse($user->roles as $role)
                                <x-badge color="bg-primary">{{ $role->displayName() }}</x-badge>
                            @empty
                                <x-badge color="bg-secondary">Belum ada role</x-badge>
                            @endforelse
                        </td>
                        <td data-label="Login terakhir" class="text-nowrap">
                            @if ($user->last_login_at)
                                <time datetime="{{ $user->last_login_at->toIso8601String() }}"
                                    title="{{ $user->last_login_at->locale('id')->translatedFormat('j M Y, H:i') }}">
                                    {{ $user->last_login_at->locale('id')->diffForHumans() }}
                                </time>
                            @else
                                <span class="text-body-secondary">Belum tercatat</span>
                            @endif
                        </td>
                        <td data-label="Aksi" class="text-nowrap">
                            @if (! $user->isPlatformAccount())
                                <form action="{{ route('owner.impersonate.enter', $user) }}" method="POST" class="m-0">
                                    @csrf
                                    <button type="submit" class="btn btn-sm btn-light" aria-label="Login sebagai {{ $user->name }}" title="Login sebagai user ini">
                                        <i class="bi bi-box-arrow-in-right" aria-hidden="true"></i> Login
                                    </button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <x-empty-row :colspan="6">
                        @if($hasFilters)
                            Tidak ada pengguna yang cocok dengan filter.
                            <a href="{{ route('owner.userlist.index') }}">Hapus filter</a>.
                        @else
                            Belum ada akun pengguna dari koperasi yang terdaftar.
                        @endif
                    </x-empty-row>
                @endforelse
            </tbody>
        </table>
    </x-data-table>

    <p class="owner-observability-footnote">
        <i class="bi bi-info-circle" aria-hidden="true"></i>
        "Login terakhir" mulai tercatat sejak fitur ini aktif; login lewat "Login sebagai" oleh System Owner tidak dihitung.
    </p>
</x-app-page>
@endsection
