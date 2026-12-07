@extends('layouts.app')

@section('title', 'Inbox Request Produk - System Owner')

@section('content')
    @php
        $formatDuration = static function ($minutes): string {
            if ($minutes === null) return 'Belum tersedia';
            if ($minutes < 60) return number_format($minutes, 0, ',', '.').' menit';
            if ($minutes < 1440) return number_format($minutes / 60, 1, ',', '.').' jam';
            return number_format($minutes / 1440, 1, ',', '.').' hari';
        };
        $filterKeys = ['search', 'koperasi_id', 'type', 'status', 'priority', 'assigned_to', 'date_from', 'date_to'];
        $hasFilters = request()->hasAny($filterKeys);
        $formatDate = static fn (?string $date): ?string => $date
            ? rescue(fn () => \Carbon\Carbon::parse($date)->locale('id')->translatedFormat('j M Y'), $date, false)
            : null;
        $filterSummary = array_values(array_filter([
            filled(request('koperasi_id')) ? $koperasis->firstWhere('id', (int) request('koperasi_id'))?->nama : null,
            $types[request('type')] ?? null,
            $statuses[request('status')] ?? null,
            $priorities[request('priority')] ?? null,
            filled(request('assigned_to')) ? $owners->firstWhere('id', (int) request('assigned_to'))?->name : null,
            match (true) {
                filled(request('date_from')) && filled(request('date_to')) => $formatDate(request('date_from')).' – '.$formatDate(request('date_to')),
                filled(request('date_from')) => 'Sejak '.$formatDate(request('date_from')),
                filled(request('date_to')) => 'Sampai '.$formatDate(request('date_to')),
                default => null,
            },
        ]));
    @endphp

    <x-app-page long-footer>
        <x-page-header title="Request Produk"
            subtitle="Kotak masuk permintaan fitur, laporan masalah, dan pertanyaan dari koperasi." />

        <div class="report-summary-grid">
            <x-report-card label="Total" :value="number_format($statistics['total'], 0, ',', '.')" icon="bi-inboxes" />
            <x-report-card label="Backlog aktif" :value="number_format($statistics['backlog'], 0, ',', '.')" icon="bi-hourglass-split" />
            <x-report-card label="Rata-rata respons pertama" :value="$formatDuration($statistics['average_first_response_minutes'])" icon="bi-chat-left-dots" />
            <x-report-card label="Rata-rata penyelesaian" :value="$formatDuration($statistics['average_resolution_minutes'])" icon="bi-check2-circle" />
        </div>

        <x-filter-panel
            :action="route('owner.product-requests.index')"
            :summary="$filterSummary"
            :show-reset="$hasFilters"
            :reset-url="route('owner.product-requests.index')"
            search-placeholder="Cari tiket atau judul..."
            id="ownerRequestFilter"
        >
            <div class="filter-panel__field">
                <label class="form-label" for="owner_request_koperasi">Koperasi</label>
                <select class="form-select" id="owner_request_koperasi" name="koperasi_id" onchange="this.form.requestSubmit()">
                    <option value="">Semua koperasi</option>
                    @foreach($koperasis as $koperasi)
                        <option value="{{ $koperasi->id }}" @selected((string) request('koperasi_id') === (string) $koperasi->id)>{{ $koperasi->nama }}</option>
                    @endforeach
                </select>
            </div>
            <div class="filter-panel__field">
                <label class="form-label" for="owner_request_type">Jenis</label>
                <select class="form-select" id="owner_request_type" name="type" onchange="this.form.requestSubmit()">
                    <option value="">Semua jenis</option>
                    @foreach($types as $value => $label)
                        <option value="{{ $value }}" @selected(request('type') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="filter-panel__field">
                <label class="form-label" for="owner_request_status">Status</label>
                <select class="form-select" id="owner_request_status" name="status" onchange="this.form.requestSubmit()">
                    <option value="">Semua status</option>
                    @foreach($statuses as $value => $label)
                        <option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="filter-panel__field">
                <label class="form-label" for="owner_request_priority">Prioritas internal</label>
                <select class="form-select" id="owner_request_priority" name="priority" onchange="this.form.requestSubmit()">
                    <option value="">Semua prioritas</option>
                    @foreach($priorities as $value => $label)
                        <option value="{{ $value }}" @selected(request('priority') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="filter-panel__field">
                <label class="form-label" for="owner_request_assignee">Penanggung jawab</label>
                <select class="form-select" id="owner_request_assignee" name="assigned_to" onchange="this.form.requestSubmit()">
                    <option value="">Semua owner</option>
                    @foreach($owners as $owner)
                        <option value="{{ $owner->id }}" @selected((string) request('assigned_to') === (string) $owner->id)>{{ $owner->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="filter-panel__field">
                <label class="form-label" for="owner_request_from">Dari tanggal</label>
                <input class="form-control" id="owner_request_from" name="date_from" type="date" value="{{ request('date_from') }}">
            </div>
            <div class="filter-panel__field">
                <label class="form-label" for="owner_request_to">Sampai tanggal</label>
                <input class="form-control" id="owner_request_to" name="date_to" type="date" value="{{ request('date_to') }}">
            </div>
            <button type="submit" class="btn btn-light">Terapkan</button>
        </x-filter-panel>

        <x-data-table :paginator="$productRequests" title="Antrian request" class="mt-4">
            <table class="table align-middle mb-0">
                <thead>
                    <tr>
                        <th scope="col" class="table-col-grow">Tiket / request</th>
                        <th scope="col">Koperasi</th>
                        <th scope="col">Jenis</th>
                        <th scope="col">Status</th>
                        <th scope="col">Prioritas</th>
                        <th scope="col">Penanggung jawab</th>
                        <th scope="col">Aktivitas</th>
                        <th scope="col"><span class="visually-hidden">Aksi</span></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($productRequests as $item)
                        <tr>
                            <td data-label="Request">
                                <a class="request-ticket-link" href="{{ route('owner.product-requests.show', $item->ticket_number) }}">{{ $item->ticket_number }}</a>
                                <div>{{ $item->title }}</div>
                            </td>
                            <td data-label="Koperasi">{{ $item->koperasi->nama }}</td>
                            <td data-label="Jenis">{{ $item->type->label() }}</td>
                            <td data-label="Status">
                                <span class="product-request-status product-request-status--{{ $item->status->tone() }}">{{ $item->status->label() }}</span>
                            </td>
                            <td data-label="Prioritas">{{ $item->internal_priority?->label() ?? 'Belum dinilai' }}</td>
                            <td data-label="Penanggung jawab">{{ $item->assignedOwner?->name ?? 'Belum ditugaskan' }}</td>
                            <td data-label="Aktivitas">{{ $item->last_activity_at->locale('id')->diffForHumans() }}</td>
                            <td class="text-end" data-label="Aksi">
                                <a class="btn btn-sm btn-action btn-action-neutral" href="{{ route('owner.product-requests.show', $item->ticket_number) }}" aria-label="Triase {{ $item->ticket_number }}">
                                    <i class="bi bi-arrow-right" aria-hidden="true"></i>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <x-empty-row colspan="8">
                            {{ $hasFilters ? 'Tidak ada request yang cocok dengan filter.' : 'Belum ada request produk dari tenant.' }}
                        </x-empty-row>
                    @endforelse
                </tbody>
            </table>
        </x-data-table>
    </x-app-page>
@endsection
