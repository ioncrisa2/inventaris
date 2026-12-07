<?php

namespace App\Services;

use App\Repositories\OwnerAnalyticsRepository;
use App\Repositories\OwnerProductRequestRepository;
use Carbon\CarbonImmutable;
use Throwable;

/**
 * Panel "Perlu tindakan" di Ringkasan Platform: satu daftar hal yang
 * menuntut keputusan owner, diurutkan dari yang paling mendesak. Semua
 * sumber memakai data yang sudah tersedia/ter-cache — tidak menjalankan
 * pemeriksaan kesehatan penuh atau mengukur ulang storage.
 */
class OwnerAttentionService
{
    private const SEVERITY_ORDER = ['danger' => 0, 'warning' => 1, 'info' => 2];

    public function __construct(
        private SystemHealthService $systemHealth,
        private LocalBackupService $backup,
        private OwnerAnalyticsRepository $analytics,
        private OwnerProductRequestRepository $productRequests,
        private PlatformMaintenanceService $maintenance,
        private StorageUsageService $storage,
    ) {}

    /**
     * @return list<array{severity: string, icon: string, title: string, detail: ?string, url: string, action: string}>
     */
    public function items(): array
    {
        $items = [
            ...$this->safely(fn (): array => $this->healthItems()),
            ...$this->safely(fn (): array => $this->backupItems()),
            ...$this->safely(fn (): array => $this->koperasiItems()),
            ...$this->safely(fn (): array => $this->requestItems()),
            ...$this->safely(fn (): array => $this->maintenanceItems()),
            ...$this->safely(fn (): array => $this->storageItems()),
        ];

        usort($items, fn (array $a, array $b) => self::SEVERITY_ORDER[$a['severity']] <=> self::SEVERITY_ORDER[$b['severity']]);

        return $items;
    }

    /** @return list<array<string, mixed>> */
    private function healthItems(): array
    {
        $health = $this->systemHealth->lastKnownStatus();
        $url = route('owner.system-health');

        return match ($health['status'] ?? null) {
            'critical' => [$this->item('danger', 'bi-heart-pulse', 'Kesehatan sistem kritis', 'Satu atau lebih pemeriksaan gagal pada pengecekan terakhir.', $url, 'Periksa')],
            'warning' => [$this->item('warning', 'bi-heart-pulse', 'Kesehatan sistem perlu perhatian', 'Ada pemeriksaan berstatus peringatan pada pengecekan terakhir.', $url, 'Periksa')],
            null => [$this->item('info', 'bi-heart-pulse', 'Kesehatan sistem belum diperiksa hari ini', null, $url, 'Periksa sekarang')],
            default => [],
        };
    }

    /** @return list<array<string, mixed>> */
    private function backupItems(): array
    {
        $metadata = $this->backup->readMetadata();
        $url = route('owner.backup.index');

        if ($metadata === []) {
            return [$this->item('info', 'bi-safe', 'Belum ada catatan backup', 'Jalankan backup pertama atau aktifkan backup terjadwal.', $url, 'Buka backup')];
        }

        $status = $metadata['status'] ?? null;
        if ($status === 'failed') {
            return [$this->item('danger', 'bi-safe', 'Backup terakhir gagal', null, $url, 'Buka backup')];
        }

        if ($status !== 'success') {
            return [];
        }

        $items = [];
        $completedAt = $this->date($metadata['completed_at'] ?? null);
        if ($completedAt) {
            $ageHours = (int) floor($completedAt->diffInHours(now(), true));
            $warning = max(1, (int) config('owner_observability.backup.warning_after_hours', 26));
            $critical = max($warning, (int) config('owner_observability.backup.critical_after_hours', 72));

            if ($ageHours >= $warning) {
                $items[] = $this->item(
                    $ageHours >= $critical ? 'danger' : 'warning',
                    'bi-safe',
                    'Backup terakhir sudah '.$completedAt->locale('id')->diffForHumans(),
                    'Melewati batas '.$warning.' jam antar-backup.',
                    $url,
                    'Buka backup',
                );
            }
        }

        $restoreStatus = $metadata['restore_test_status'] ?? null;
        $restoreTestedAt = $this->date($metadata['restore_tested_at'] ?? null);
        $restoreDays = max(1, (int) config('owner_observability.backup.warning_restore_after_days', 8));

        if ($restoreStatus === 'failed') {
            $items[] = $this->item('danger', 'bi-arrow-counterclockwise', 'Uji restore terakhir gagal', 'Backup belum terbukti bisa dipulihkan.', $url, 'Uji ulang');
        } elseif ($restoreStatus !== 'running' && (! $restoreTestedAt || $restoreTestedAt->diffInDays(now(), true) >= $restoreDays)) {
            $items[] = $this->item('warning', 'bi-arrow-counterclockwise', 'Uji restore belum dilakukan dalam '.$restoreDays.' hari', null, $url, 'Uji restore');
        }

        return $items;
    }

    /** @return list<array<string, mixed>> */
    private function koperasiItems(): array
    {
        $summary = $this->analytics->koperasiSummary(now());
        $items = [];

        if ($summary['kedaluwarsa'] > 0) {
            $items[] = $this->item(
                'danger',
                'bi-calendar-x',
                $summary['kedaluwarsa'].' koperasi sudah kedaluwarsa',
                'Pengguna koperasi ini tidak bisa memakai aplikasi sampai masa aktif diperpanjang Super Admin.',
                route('owner.koperasi.index', ['status' => 'kedaluwarsa']),
                'Lihat koperasi',
            );
        }

        if ($summary['akan_kedaluwarsa'] > 0) {
            $items[] = $this->item(
                'warning',
                'bi-hourglass-split',
                $summary['akan_kedaluwarsa'].' koperasi berakhir dalam 30 hari',
                null,
                route('owner.koperasi.index', ['status' => 'segera-berakhir']),
                'Lihat koperasi',
            );
        }

        return $items;
    }

    /** @return list<array<string, mixed>> */
    private function requestItems(): array
    {
        $submitted = (int) ($this->productRequests->statistics()['submitted'] ?? 0);

        return $submitted > 0
            ? [$this->item('info', 'bi-inboxes', $submitted.' request produk baru belum ditriase', null, route('owner.product-requests.index', ['status' => 'submitted']), 'Triase')]
            : [];
    }

    /** @return list<array<string, mixed>> */
    private function maintenanceItems(): array
    {
        $setting = $this->maintenance->setting();
        if (! $setting?->enabled) {
            return [];
        }

        $url = route('owner.maintenance.edit');

        if ($this->maintenance->isActive($setting)) {
            return [$this->item('warning', 'bi-tools', 'Mode maintenance sedang aktif', 'Pengguna tenant melihat halaman maintenance.', $url, 'Kelola')];
        }

        $startsAt = $setting->starts_at?->translatedFormat('j M Y H:i');

        return [$this->item('info', 'bi-tools', 'Maintenance terjadwal'.($startsAt ? ' mulai '.$startsAt : ''), null, $url, 'Kelola')];
    }

    /** @return list<array<string, mixed>> */
    private function storageItems(): array
    {
        $capacity = $this->storage->capacitySnapshot();
        $status = $this->storage->capacityStatus($capacity);

        if (! in_array($status, ['warning', 'critical'], true)) {
            return [];
        }

        $critical = $status === 'critical';

        return [$this->item(
            $critical ? 'danger' : 'warning',
            'bi-device-ssd',
            'Volume penyimpanan terpakai '.number_format((float) $capacity['used_percent'], 0, ',', '.').'%',
            $critical ? 'Upload akan ditolak otomatis saat ruang bebas melewati batas darurat.' : null,
            route('owner.storage'),
            'Lihat storage',
        )];
    }

    /** @return array{severity: string, icon: string, title: string, detail: ?string, url: string, action: string} */
    private function item(string $severity, string $icon, string $title, ?string $detail, string $url, string $action): array
    {
        return compact('severity', 'icon', 'title', 'detail', 'url', 'action');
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

    /**
     * Satu sumber yang gagal tidak boleh mengosongkan seluruh panel.
     *
     * @param  callable(): list<array<string, mixed>>  $callback
     * @return list<array<string, mixed>>
     */
    private function safely(callable $callback): array
    {
        try {
            return $callback();
        } catch (Throwable $exception) {
            // Tetap dilaporkan: tanpa ini sumber yang rusak di production
            // hanya terlihat sebagai panel "Semua aman".
            report($exception);

            return [];
        }
    }
}
