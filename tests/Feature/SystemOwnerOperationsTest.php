<?php

use App\Jobs\RunBackupRestoreTestJob;
use App\Models\ActivityLog;
use App\Models\Koperasi;
use App\Models\PlatformAnnouncement;
use App\Services\LocalBackupService;
use App\Support\OwnerNavigationBadges;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

/** Arahkan metadata backup ke file sementara milik test ini. */
function useTemporaryBackupMetadata(?array $metadata = null): string
{
    $path = sys_get_temp_dir().'/owner-backup-test-'.Str::random(12).'/backup.json';
    config()->set('backup.metadata_path', $path);
    config()->set('owner_observability.backup.metadata_path', $path);

    if ($metadata !== null) {
        @mkdir(dirname($path), 0700, true);
        file_put_contents($path, json_encode($metadata));
    }

    return $path;
}

// ---------------------------------------------------------------------------
// Daftar Koperasi
// ---------------------------------------------------------------------------

test('daftar koperasi hanya untuk system owner dan bisa difilter per status', function () {
    $owner = systemOwnerUser();
    Koperasi::create(['nama' => 'Koperasi Masih Aktif', 'is_active' => true, 'expires_at' => now()->addYear()]);
    Koperasi::create(['nama' => 'Koperasi Sudah Lewat', 'is_active' => true, 'expires_at' => now()->subDay()]);
    Koperasi::create(['nama' => 'Koperasi Hampir Habis', 'is_active' => true, 'expires_at' => now()->addDays(10)]);

    $this->actingAs($owner)
        ->get(route('owner.koperasi.index'))
        ->assertOk()
        ->assertSee('Koperasi Masih Aktif')
        ->assertSee('Koperasi Sudah Lewat');

    $this->get(route('owner.koperasi.index', ['status' => 'kedaluwarsa']))
        ->assertOk()
        ->assertSee('Koperasi Sudah Lewat')
        ->assertDontSee('Koperasi Masih Aktif')
        ->assertDontSee('Koperasi Hampir Habis');

    $this->get(route('owner.koperasi.index', ['status' => 'segera-berakhir']))
        ->assertOk()
        ->assertSee('Koperasi Hampir Habis')
        ->assertDontSee('Koperasi Sudah Lewat');

    $this->get(route('owner.koperasi.index', ['status' => 'bukan-status']))
        ->assertSessionHasErrors('status');

    $this->actingAs(adminPrimerUser())->get(route('owner.koperasi.index'))->assertForbidden();
    $this->actingAs(superAdminUser())->get(route('owner.koperasi.index'))->assertForbidden();
});

test('daftar koperasi tidak punya route yang mengubah data', function () {
    $methods = collect(Route::getRoutes()->getRoutes())
        ->filter(fn ($route) => str_starts_with((string) $route->getName(), 'owner.koperasi.'))
        ->flatMap(fn ($route) => $route->methods())
        ->unique()
        ->values()
        ->all();

    expect($methods)->not->toBeEmpty()
        ->and(array_diff($methods, ['GET', 'HEAD']))->toBe([]);
});

// ---------------------------------------------------------------------------
// Ringkasan Platform: panel "Perlu tindakan" dan badge menu
// ---------------------------------------------------------------------------

test('panel perlu tindakan menampilkan koperasi kedaluwarsa dan menaut ke daftar terfilter', function () {
    useTemporaryBackupMetadata();
    $owner = systemOwnerUser();
    Koperasi::create(['nama' => 'Koperasi Lewat Masa', 'is_active' => true, 'expires_at' => now()->subDays(3)]);

    $this->actingAs($owner)
        ->get(route('owner.dashboard'))
        ->assertOk()
        ->assertSee('Perlu tindakan')
        ->assertSee('1 koperasi sudah kedaluwarsa')
        ->assertSee(route('owner.koperasi.index', ['status' => 'kedaluwarsa']), false);
});

test('badge menu owner menghitung request baru dan langsung segar saat request dibuat', function () {
    $owner = systemOwnerUser();
    OwnerNavigationBadges::forget();

    $this->actingAs($owner)->get(route('owner.dashboard'))->assertOk()
        ->assertDontSee('1 request produk baru');

    // Tanpa forget() manual: model ProductRequest membersihkan cache badge.
    productRequestFor(adminPrimerUser());

    $this->actingAs($owner)->get(route('owner.dashboard'))->assertOk()
        ->assertSee('nav-badge--info', false)
        ->assertSee('1 request produk baru');
});

test('badge menu tidak ikut dirender untuk pengguna tenant', function () {
    productRequestFor(adminPrimerUser());
    OwnerNavigationBadges::forget();

    $this->actingAs(adminPrimerUser())->get(route('dashboard'))->assertOk()
        ->assertDontSee('nav-badge--info', false);
});

// ---------------------------------------------------------------------------
// Backup & Restore
// ---------------------------------------------------------------------------

test('halaman backup menampilkan jumlah berkas dan status uji restore dari metadata', function () {
    useTemporaryBackupMetadata([
        'status' => 'success',
        'started_at' => now()->subMinutes(5)->toIso8601String(),
        'completed_at' => now()->subMinutes(3)->toIso8601String(),
        'size_bytes' => 2048,
        'files_count' => 1234,
        'snapshot_id' => 'abcdef1234567890',
        'restore_test_status' => 'failed',
        'restore_tested_at' => now()->subDay()->toIso8601String(),
    ]);

    $this->actingAs(systemOwnerUser())
        ->get(route('owner.backup.index'))
        ->assertOk()
        ->assertSee('1.234')
        ->assertSee('2 menit 0 detik')
        ->assertSee('Uji restore terakhir gagal');
});

test('uji restore memasukkan job ke antrean dan menolak permintaan ganda', function () {
    Queue::fake();
    Cache::flush();
    useTemporaryBackupMetadata(['status' => 'success', 'completed_at' => now()->toIso8601String()]);
    $owner = systemOwnerUser();

    $this->actingAs($owner)
        ->post(route('owner.backup.restore-test'))
        ->assertRedirect(route('owner.backup.index'))
        ->assertSessionHas('success');

    Queue::assertPushed(RunBackupRestoreTestJob::class, 1);

    $this->post(route('owner.backup.restore-test'))->assertSessionHasErrors();
    Queue::assertPushed(RunBackupRestoreTestJob::class, 1);
});

test('uji restore ditolak tanpa backup berhasil atau saat proses lain berjalan', function () {
    Queue::fake();
    Cache::flush();
    $owner = systemOwnerUser();

    useTemporaryBackupMetadata();
    $this->actingAs($owner)->post(route('owner.backup.restore-test'))->assertSessionHasErrors();

    useTemporaryBackupMetadata([
        'status' => 'success',
        'restore_test_status' => 'running',
        'restore_test_started_at' => now()->subMinutes(2)->toIso8601String(),
    ]);
    $this->post(route('owner.backup.restore-test'))->assertSessionHasErrors();

    Queue::assertNothingPushed();
});

test('penanda berjalan yang sudah basi tidak mengunci tombol backup', function () {
    config()->set('backup.timeout_seconds', 3600);
    $service = app(LocalBackupService::class);

    expect($service->runningOperation(['status' => 'running', 'started_at' => now()->subMinutes(5)->toIso8601String()]))
        ->toBe('backup')
        ->and($service->runningOperation(['status' => 'running', 'started_at' => now()->subHours(3)->toIso8601String()]))
        ->toBeNull();
});

test('backup baru mempertahankan hasil uji restore dan pemeriksaan sebelumnya', function () {
    $path = useTemporaryBackupMetadata([
        'status' => 'success',
        'completed_at' => now()->subDay()->toIso8601String(),
        'files_count' => 10,
        'restore_test_status' => 'success',
        'restore_tested_at' => now()->subDays(2)->toIso8601String(),
        'restic_check_status' => 'success',
    ]);
    // Tanpa password Restic, backup gagal sebelum menyentuh repository.
    config()->set('backup.password', null);
    config()->set('backup.password_file', null);

    expect(fn () => app(LocalBackupService::class)->backup())->toThrow(RuntimeException::class);

    $metadata = json_decode((string) file_get_contents($path), true);
    expect($metadata['status'])->toBe('failed')
        ->and($metadata)->not->toHaveKey('files_count')
        ->and($metadata['restore_test_status'])->toBe('success')
        ->and($metadata['restic_check_status'])->toBe('success');
});

// ---------------------------------------------------------------------------
// Pengumuman: ubah draf dan tarik
// ---------------------------------------------------------------------------

test('owner dapat mengubah draf tetapi tidak dapat mengubah pengumuman yang sudah terbit', function () {
    $owner = systemOwnerUser();
    adminPrimerUser();
    $announcement = PlatformAnnouncement::create([
        'created_by' => $owner->id,
        'title' => 'Judul awal',
        'body' => 'Isi awal.',
        'priority' => 'info',
    ]);
    $payload = ['title' => 'Judul revisi', 'body' => 'Isi revisi.', 'priority' => 'warning'];

    $this->actingAs($owner)->get(route('owner.announcements.edit', $announcement))->assertOk()->assertSee('Judul awal');
    $this->put(route('owner.announcements.update', $announcement), $payload)
        ->assertRedirect(route('owner.announcements.index'))
        ->assertSessionHas('success');
    expect($announcement->fresh()->title)->toBe('Judul revisi');

    $this->patch(route('owner.announcements.publish', $announcement))->assertSessionHas('success');

    $this->get(route('owner.announcements.edit', $announcement))->assertRedirect(route('owner.announcements.index'));
    $this->put(route('owner.announcements.update', $announcement), ['title' => 'Diam-diam diubah'] + $payload)
        ->assertSessionHas('error');
    expect($announcement->fresh()->title)->toBe('Judul revisi');
});

test('menarik pengumuman menghapus notifikasi belum dibaca dan menyembunyikan isinya', function () {
    $owner = systemOwnerUser();
    $adminUnread = adminPrimerUser(Koperasi::create(['nama' => 'Primer Belum Baca']));
    $adminRead = adminPrimerUser(Koperasi::create(['nama' => 'Primer Sudah Baca']));
    $announcement = PlatformAnnouncement::create([
        'created_by' => $owner->id,
        'title' => 'Pengumuman keliru',
        'body' => 'ISI-YANG-DITARIK',
        'priority' => 'info',
    ]);

    $this->actingAs($owner)->patch(route('owner.announcements.publish', $announcement))->assertSessionHas('success');
    DB::table('notifications')->where('notifiable_id', $adminRead->id)->update(['read_at' => now()]);

    $this->patch(route('owner.announcements.withdraw', $announcement))->assertSessionHas('success');

    expect($announcement->fresh()->status())->toBe('ditarik')
        ->and(DB::table('notifications')->where('notifiable_id', $adminUnread->id)->count())->toBe(0)
        ->and(DB::table('notifications')->where('notifiable_id', $adminRead->id)->count())->toBe(1);

    $this->actingAs($adminRead)->get(route('announcements.show', $announcement))
        ->assertOk()
        ->assertSee('Pengumuman ini sudah ditarik')
        ->assertDontSee('ISI-YANG-DITARIK');

    $this->actingAs($owner)->patch(route('owner.announcements.withdraw', $announcement))->assertSessionHas('error');
});

test('status pengumuman dihitung dari jadwal tayang', function () {
    $base = ['created_by' => null, 'title' => 'x', 'body' => 'x', 'priority' => 'info'];

    expect((new PlatformAnnouncement($base))->status())->toBe('draf')
        ->and((new PlatformAnnouncement($base + ['published_at' => now(), 'starts_at' => now()->addDay()]))->status())->toBe('terjadwal')
        ->and((new PlatformAnnouncement($base + ['published_at' => now()]))->status())->toBe('tayang')
        ->and((new PlatformAnnouncement($base + ['published_at' => now()->subDays(3), 'ends_at' => now()->subDay()]))->status())->toBe('berakhir')
        ->and((new PlatformAnnouncement($base + ['published_at' => now(), 'withdrawn_at' => now()]))->status())->toBe('ditarik');
});

// ---------------------------------------------------------------------------
// Daftar Pengguna: login terakhir
// ---------------------------------------------------------------------------

test('login mencatat waktu login terakhir tetapi impersonasi owner tidak', function () {
    $admin = adminPrimerUser(null, ['email' => 'primer@login.test', 'password' => 'password']);

    $this->post('/login', ['email' => 'primer@login.test', 'password' => 'password'])->assertRedirect();
    expect($admin->fresh()->last_login_at)->not->toBeNull();

    auth()->logout();
    $target = adminPrimerUser();
    $this->actingAs(systemOwnerUser())
        ->post(route('owner.impersonate.enter', $target))
        ->assertRedirect(route('dashboard'));

    expect($target->fresh()->last_login_at)->toBeNull();
});

test('daftar pengguna bisa memfilter akun yang tidak login lebih dari 30 hari', function () {
    $owner = systemOwnerUser();
    $koperasi = Koperasi::create(['nama' => 'Koperasi Aktivitas']);
    $active = adminPrimerUser($koperasi, ['email' => 'aktif@aktivitas.test']);
    $stale = adminPrimerUser($koperasi, ['email' => 'lama@aktivitas.test']);
    $never = adminPrimerUser($koperasi, ['email' => 'belum@aktivitas.test']);
    DB::table('users')->where('id', $active->id)->update(['last_login_at' => now()->subDay()]);
    DB::table('users')->where('id', $stale->id)->update(['last_login_at' => now()->subDays(45)]);

    $this->actingAs($owner)
        ->get(route('owner.userlist.index', ['aktivitas' => 'tidak-login-30-hari']))
        ->assertOk()
        ->assertSee($stale->email)
        ->assertSee($never->email)
        ->assertDontSee($active->email)
        ->assertSee('Login terakhir');
});

// ---------------------------------------------------------------------------
// Log Aktivitas: ekspor CSV
// ---------------------------------------------------------------------------

test('ekspor csv log aktivitas mengikuti filter dan aman dari formula spreadsheet', function () {
    $owner = systemOwnerUser();
    $koperasiA = Koperasi::create(['nama' => 'Koperasi Ekspor A']);
    $koperasiB = Koperasi::create(['nama' => 'Koperasi Ekspor B']);
    ActivityLog::create(['actor_user_id' => $owner->id, 'koperasi_id' => $koperasiA->id, 'action' => '=HYPERLINK("x")', 'route' => 'POST barang', 'response_status' => 302]);
    ActivityLog::create(['actor_user_id' => $owner->id, 'koperasi_id' => $koperasiB->id, 'action' => 'aksi.koperasi.b', 'route' => 'POST barang', 'response_status' => 302]);

    $response = $this->actingAs($owner)
        ->get(route('owner.activity-logs.export', ['koperasi_id' => $koperasiA->id]))
        ->assertOk();

    $csv = $response->streamedContent();
    expect($response->headers->get('Content-Disposition'))->toContain('log-aktivitas-'.now()->format('Ymd').'.csv')
        ->and($csv)->toContain('Waktu,Aktor')
        ->and($csv)->toContain("'=HYPERLINK")
        ->and($csv)->not->toContain('aksi.koperasi.b');

    $this->actingAs(adminPrimerUser())->get(route('owner.activity-logs.export'))->assertForbidden();
});

// ---------------------------------------------------------------------------
// Akses Fitur: override per koperasi
// ---------------------------------------------------------------------------

test('akses fitur menampilkan koperasi yang meng-override status global', function () {
    $featureKey = array_key_first(config('platform_features.features'));
    Koperasi::create(['nama' => 'Koperasi Override', 'feature_overrides' => [$featureKey => false]]);

    $this->actingAs(systemOwnerUser())
        ->get(route('owner.features.index'))
        ->assertOk()
        ->assertSee('Di-override di 1 koperasi')
        ->assertSee('Koperasi Override')
        ->assertSee('Ditutup');
});

test('status kapasitas storage memakai ambang config yang sama untuk kesehatan dan panel tindakan', function () {
    config([
        'owner_observability.storage.warning_free_percent' => 25,
        'owner_observability.storage.critical_free_percent' => 5,
    ]);
    $storage = app(\App\Services\StorageUsageService::class);
    $volume = fn (float $free) => ['status' => 'available', 'free_percent' => $free, 'used_percent' => 100 - $free];

    expect($storage->capacityStatus($volume(50)))->toBe('healthy')
        ->and($storage->capacityStatus($volume(20)))->toBe('warning')
        ->and($storage->capacityStatus($volume(4)))->toBe('critical')
        ->and($storage->capacityStatus(['status' => 'unavailable', 'free_percent' => null]))->toBe('unknown');

    // Ambang dari env production harus ikut dipakai, bukan angka tetap.
    config(['owner_observability.storage.warning_free_percent' => 40]);
    expect($storage->capacityStatus($volume(30)))->toBe('warning');
});
