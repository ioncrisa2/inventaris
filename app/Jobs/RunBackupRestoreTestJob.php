<?php

namespace App\Jobs;

use App\Services\LocalBackupService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Throwable;

/**
 * Uji restore yang dipicu System Owner dari halaman Backup & Restore.
 * Hasil (berhasil/gagal) dicatat ke metadata backup oleh service, jadi job
 * tidak diulang otomatis bila gagal: owner cukup menjalankan ulang.
 */
class RunBackupRestoreTestJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $timeout = 3600;

    public int $tries = 1;

    public function handle(LocalBackupService $backupService): void
    {
        try {
            $backupService->restoreTest();
        } catch (Throwable $exception) {
            report($exception);
        }
    }
}
