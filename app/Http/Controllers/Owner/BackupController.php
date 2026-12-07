<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Jobs\RunBackupRestoreTestJob;
use App\Jobs\RunLocalBackupJob;
use App\Services\LocalBackupService;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;
use Throwable;

class BackupController extends Controller
{
    /** Penahan klik ganda selama job belum sempat menandai dirinya "running". */
    private const REQUEST_LOCK_SECONDS = 60;

    public function __construct(private LocalBackupService $backupService) {}

    public function index(): View
    {
        $metadata = $this->backupService->readMetadata();
        $startedAt = $this->date($metadata['started_at'] ?? null);
        $completedAt = $this->date($metadata['completed_at'] ?? null);
        $status = $metadata['status'] ?? 'none';

        return view('owner.backup.index', [
            'enabled' => (bool) config('backup.enabled', false),
            'running' => $this->backupService->runningOperation($metadata),
            'backup' => [
                'status' => is_string($status) ? $status : 'none',
                'started_at' => $startedAt,
                'completed_at' => $completedAt,
                'duration_seconds' => $startedAt && $completedAt && $status !== 'running'
                    ? (int) $startedAt->diffInSeconds($completedAt, true)
                    : null,
                'size_bytes' => is_numeric($metadata['size_bytes'] ?? null) ? (int) $metadata['size_bytes'] : null,
                'files_count' => is_numeric($metadata['files_count'] ?? null) ? (int) $metadata['files_count'] : null,
                'snapshot_id' => is_string($metadata['snapshot_id'] ?? null) ? $metadata['snapshot_id'] : null,
            ],
            'restore' => [
                'status' => is_string($metadata['restore_test_status'] ?? null) ? $metadata['restore_test_status'] : 'none',
                'tested_at' => $this->date($metadata['restore_tested_at'] ?? null),
                'started_at' => $this->date($metadata['restore_test_started_at'] ?? null),
            ],
            'check' => [
                'status' => is_string($metadata['restic_check_status'] ?? null) ? $metadata['restic_check_status'] : 'none',
                'checked_at' => $this->date($metadata['restic_checked_at'] ?? null),
            ],
        ]);
    }

    public function store(): RedirectResponse
    {
        if ($error = $this->blockedReason()) {
            return redirect()->route('owner.backup.index')->withErrors([$error]);
        }

        RunLocalBackupJob::dispatch();

        return redirect()->route('owner.backup.index')
            ->with('success', 'Backup dimulai di latar belakang. Muat ulang halaman ini untuk melihat hasilnya.');
    }

    public function restoreTest(): RedirectResponse
    {
        if (($this->backupService->readMetadata()['status'] ?? null) !== 'success') {
            return redirect()->route('owner.backup.index')
                ->withErrors(['Belum ada backup berhasil yang bisa diuji. Jalankan backup terlebih dahulu.']);
        }

        if ($error = $this->blockedReason()) {
            return redirect()->route('owner.backup.index')->withErrors([$error]);
        }

        RunBackupRestoreTestJob::dispatch();

        return redirect()->route('owner.backup.index')
            ->with('success', 'Uji restore dimulai di latar belakang. Muat ulang halaman ini untuk melihat hasilnya.');
    }

    private function blockedReason(): ?string
    {
        $running = $this->backupService->runningOperation();
        if ($running !== null) {
            return $running === 'backup'
                ? 'Backup sedang berjalan. Tunggu hingga selesai sebelum memulai proses lain.'
                : 'Uji restore sedang berjalan. Tunggu hingga selesai sebelum memulai proses lain.';
        }

        // Backup dan uji restore memakai repository yang sama; satu kunci
        // untuk keduanya mencegah dua proses Restic berjalan bersamaan.
        if (! Cache::lock('owner-backup:request', self::REQUEST_LOCK_SECONDS)->get()) {
            return 'Proses backup atau uji restore baru saja diminta. Coba lagi dalam satu menit.';
        }

        return null;
    }

    private function date(mixed $value): ?CarbonImmutable
    {
        if (! is_string($value) || $value === '') {
            return null;
        }

        try {
            return CarbonImmutable::parse($value);
        } catch (Throwable) {
            return null;
        }
    }
}
