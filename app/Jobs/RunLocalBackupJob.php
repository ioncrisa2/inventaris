<?php

namespace App\Jobs;

use App\Services\LocalBackupService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Throwable;

class RunLocalBackupJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $timeout = 3600; // 1 hour timeout for massive backups

    /** Status gagal sudah tercatat di metadata; owner menjalankan ulang secara sadar. */
    public int $tries = 1;

    public function handle(LocalBackupService $backupService): void
    {
        try {
            $backupService->backup();
        } catch (Throwable $exception) {
            report($exception);
        }
    }
}
