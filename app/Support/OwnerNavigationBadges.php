<?php

namespace App\Support;

use App\Repositories\OwnerProductRequestRepository;
use App\Services\PlatformMaintenanceService;
use App\Services\SystemHealthService;
use Illuminate\Support\Facades\Cache;
use Throwable;

/**
 * Badge kecil di menu owner: jumlah request baru, status maintenance, dan
 * status kesehatan sistem terakhir. Dihitung paling sering sekali per menit
 * supaya render sidebar tidak menambah query di setiap halaman.
 */
class OwnerNavigationBadges
{
    public const CACHE_KEY = 'owner-navigation:v1:badges';

    private const CACHE_SECONDS = 60;

    public function __construct(
        private OwnerProductRequestRepository $productRequests,
        private PlatformMaintenanceService $maintenance,
        private SystemHealthService $systemHealth,
    ) {}

    /**
     * @return array<string, array{label: string, tone: string, sr: string}>
     */
    public function all(): array
    {
        try {
            return Cache::remember(self::CACHE_KEY, self::CACHE_SECONDS, fn (): array => $this->compute());
        } catch (Throwable) {
            // Badge hanya penanda; kegagalan cache/query tidak boleh
            // menjatuhkan seluruh halaman owner.
            return [];
        }
    }

    public static function forget(): void
    {
        try {
            Cache::forget(self::CACHE_KEY);
        } catch (Throwable) {
            // Lihat all(): badge bersifat best effort.
        }
    }

    /**
     * @return array<string, array{label: string, tone: string, sr: string}>
     */
    private function compute(): array
    {
        $badges = [];

        $newRequests = (int) ($this->productRequests->statistics()['submitted'] ?? 0);
        if ($newRequests > 0) {
            $badges['owner.product-requests.index'] = [
                'label' => $newRequests > 99 ? '99+' : (string) $newRequests,
                'tone' => 'info',
                'sr' => "{$newRequests} request baru",
            ];
        }

        $setting = $this->maintenance->setting();
        if ($setting?->enabled) {
            $active = $this->maintenance->isActive($setting);
            $badges['owner.maintenance.edit'] = [
                'label' => $active ? 'Aktif' : 'Terjadwal',
                'tone' => $active ? 'warning' : 'info',
                'sr' => $active ? 'Maintenance sedang aktif' : 'Maintenance terjadwal',
            ];
        }

        $health = $this->systemHealth->lastKnownStatus();
        if (in_array($health['status'] ?? null, ['warning', 'critical'], true)) {
            $critical = $health['status'] === 'critical';
            $badges['owner.system-health'] = [
                'label' => $critical ? 'Kritis' : 'Perhatian',
                'tone' => $critical ? 'danger' : 'warning',
                'sr' => $critical ? 'Status sistem kritis' : 'Status sistem perlu perhatian',
            ];
        }

        return $badges;
    }
}
