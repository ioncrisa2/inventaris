{{-- Field bersama untuk buat draf dan ubah draf pengumuman. --}}
@php($announcement ??= null)
<div class="mb-3">
    <x-form.input name="title" label="Judul" required maxlength="200" :value="$announcement?->title" />
</div>
<div class="mb-3">
    <label class="form-label" for="body">Isi pengumuman <span class="text-danger">*</span></label>
    <textarea class="form-control @error('body') is-invalid @enderror" id="body" name="body" rows="7" maxlength="10000" required>{{ old('body', $announcement?->body) }}</textarea>
    @error('body')<div class="invalid-feedback">{{ $message }}</div>@enderror
</div>
<div class="row g-3">
    <div class="col-md-6">
        <x-form.select name="priority" label="Prioritas" :options="collect(\App\Models\PlatformAnnouncement::PRIORITY_LABELS)"
            :value="$announcement?->priority ?? 'info'" required />
    </div>
    <div class="col-md-6">
        <x-form.select name="target_koperasi_id" label="Target" :options="$koperasis->pluck('nama', 'id')"
            :value="$announcement?->target_koperasi_id" placeholder="Semua Admin Primer" help="Kosongkan untuk seluruh koperasi." />
    </div>
    <div class="col-md-6">
        <x-form.input name="starts_at" label="Mulai tampil" type="datetime-local"
            :value="$announcement?->starts_at?->format('Y-m-d\TH:i')" />
    </div>
    <div class="col-md-6">
        <x-form.input name="ends_at" label="Selesai tampil" type="datetime-local"
            :value="$announcement?->ends_at?->format('Y-m-d\TH:i')" />
    </div>
</div>
