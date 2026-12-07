@extends('layouts.app')

@section('title', 'Log Aktivitas - System Owner')

@php
    $filterKeys = \App\Http\Controllers\Owner\ActivityLogController::FILTER_KEYS;
    $hasFilters = request()->hasAny($filterKeys);
    $formatDate = static fn (?string $date): ?string => $date
        ? rescue(fn () => \Carbon\Carbon::parse($date)->locale('id')->translatedFormat('j M Y'), $date, false)
        : null;
    $period = match (true) {
        filled(request('date_from')) && filled(request('date_to')) => $formatDate(request('date_from')).' – '.$formatDate(request('date_to')),
        filled(request('date_from')) => 'Sejak '.$formatDate(request('date_from')),
        filled(request('date_to')) => 'Sampai '.$formatDate(request('date_to')),
        default => null,
    };
    // Pencarian aksi sudah terlihat di kolom cari, jadi tidak masuk ringkasan.
    $filterSummary = array_values(array_filter([
        filled(request('actor_user_id')) ? $owners->firstWhere('id', (int) request('actor_user_id'))?->name : null,
        filled(request('koperasi_id')) ? $koperasis->firstWhere('id', (int) request('koperasi_id'))?->nama : null,
        request('method'),
        filled(request('response_status')) ? 'Status '.request('response_status') : null,
        $period,
    ]));
    $exportQuery = request()->only($filterKeys);
@endphp

@section('content')
<x-app-page long-footer>
    <x-page-header title="Log Aktivitas"
        subtitle="Aksi yang mengubah data, unduhan, dan ekspor dari seluruh pengguna.">
        <x-slot:actions>
            <a class="btn btn-light" href="{{ route('owner.activity-logs.export', $exportQuery) }}"
                title="Maksimal {{ number_format($exportMaxRows, 0, ',', '.') }} baris terbaru sesuai filter">
                <i class="bi bi-download" aria-hidden="true"></i> Ekspor CSV
            </a>
        </x-slot:actions>
    </x-page-header>

    <x-filter-panel
        :action="route('owner.activity-logs.index')"
        :summary="$filterSummary"
        :show-reset="$hasFilters"
        :reset-url="route('owner.activity-logs.index')"
        search-name="action"
        search-placeholder="Cari nama aksi..."
        :expanded="$errors->any()"
        id="activityLogFilter"
    >
        <div class="filter-panel__field">
            <label class="form-label" for="activity_actor">Pengguna</label>
            <select class="form-select" id="activity_actor" name="actor_user_id">
                <option value="">Semua pengguna</option>
                @foreach($owners as $owner)
                    <option value="{{ $owner->id }}" @selected((string) request('actor_user_id') === (string) $owner->id)>{{ $owner->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="filter-panel__field">
            <label class="form-label" for="activity_koperasi">Koperasi</label>
            <select class="form-select" id="activity_koperasi" name="koperasi_id">
                <option value="">Semua koperasi</option>
                @foreach($koperasis as $koperasi)
                    <option value="{{ $koperasi->id }}" @selected((string) request('koperasi_id') === (string) $koperasi->id)>{{ $koperasi->nama }}</option>
                @endforeach
            </select>
        </div>
        <div class="filter-panel__field">
            <label class="form-label" for="activity_method">Metode</label>
            <select class="form-select" id="activity_method" name="method">
                <option value="">Semua metode</option>
                @foreach(['GET', 'POST', 'PUT', 'PATCH', 'DELETE'] as $method)
                    <option value="{{ $method }}" @selected(request('method') === $method)>{{ $method }}</option>
                @endforeach
            </select>
        </div>
        <div class="filter-panel__field">
            <label class="form-label" for="activity_status">Status HTTP</label>
            <input class="form-control" id="activity_status" name="response_status" type="number" min="100" max="599"
                value="{{ request('response_status') }}" placeholder="mis. 403">
        </div>
        <div class="filter-panel__field">
            <label class="form-label" for="activity_from">Dari tanggal</label>
            <input class="form-control" id="activity_from" name="date_from" type="date" value="{{ request('date_from') }}">
        </div>
        <div class="filter-panel__field">
            <label class="form-label" for="activity_to">Sampai tanggal</label>
            <input class="form-control" id="activity_to" name="date_to" type="date" value="{{ request('date_to') }}">
        </div>
        <button type="submit" class="btn btn-light">Terapkan</button>
    </x-filter-panel>

    @if ($errors->any())
        <div class="alert alert-danger mt-3 mb-0" role="alert">{{ $errors->first() }}</div>
    @endif

    <x-data-table :paginator="$logs" title="Aktivitas penting pengguna" class="mt-4">
        <table class="table align-middle mb-0">
            <thead>
                <tr>
                    <th scope="col">Waktu</th>
                    <th scope="col">Pengguna</th>
                    <th scope="col" class="table-col-grow">Aksi</th>
                    <th scope="col">Koperasi</th>
                    <th scope="col">Status</th>
                    <th scope="col">Konteks</th>
                </tr>
            </thead>
            <tbody>
                @forelse($logs as $log)
                    @php
                        $statusTone = $log->response_status >= 500
                            ? 'bg-danger'
                            : ($log->response_status >= 400 ? 'bg-warning' : 'bg-success');
                    @endphp
                    <tr>
                        <td data-label="Waktu" class="text-nowrap">
                            <time datetime="{{ $log->created_at->toIso8601String() }}">{{ $log->created_at->locale('id')->translatedFormat('d M Y, H:i:s') }}</time>
                        </td>
                        <td data-label="Pengguna">
                            <div>{{ $log->actor?->name ?? 'User telah dihapus' }}</div>
                            @if($log->actor)<div class="small text-body-secondary">{{ $log->actor->email }}</div>@endif
                        </td>
                        <td data-label="Aksi">
                            <code class="table-code">{{ $log->action }}</code>
                            <div class="small text-body-secondary">{{ $log->route }}</div>
                        </td>
                        <td data-label="Koperasi">{{ $log->koperasi?->nama ?? 'Platform' }}</td>
                        <td data-label="Status"><x-badge :color="$statusTone">{{ $log->response_status }}</x-badge></td>
                        <td data-label="Konteks">
                            <div>{{ $log->ip_address ?? 'IP tidak tersedia' }}</div>
                            @if($log->filters)
                                <div class="small text-body-secondary text-break">
                                    {{ collect($log->filters)->map(fn ($value, $key) => $key.'='.(is_scalar($value) ? $value : json_encode($value)))->implode(' · ') }}
                                </div>
                            @endif
                        </td>
                    </tr>
                @empty
                    <x-empty-row :colspan="6">
                        {{ $hasFilters
                            ? 'Tidak ada aktivitas yang cocok dengan filter.'
                            : 'Belum ada aktivitas penting pengguna yang tercatat.' }}
                    </x-empty-row>
                @endforelse
            </tbody>
        </table>
    </x-data-table>
</x-app-page>
@endsection
