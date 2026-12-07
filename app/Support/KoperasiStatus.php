<?php

namespace App\Support;

use App\Models\Koperasi;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;

/**
 * Status langganan koperasi untuk control plane owner. Definisinya sama
 * dengan OwnerAnalyticsRepository::koperasiSummary() supaya angka di
 * dashboard dan isi Daftar Koperasi selalu cocok:
 * - aktif: is_active dan belum kedaluwarsa (termasuk yang segera berakhir),
 * - segera-berakhir: aktif dan kedaluwarsa dalam EXPIRING_DAYS hari,
 * - kedaluwarsa: is_active tetapi expires_at sudah lewat,
 * - nonaktif: is_active = false.
 */
class KoperasiStatus
{
    public const EXPIRING_DAYS = 30;

    public const FILTERS = ['aktif', 'segera-berakhir', 'kedaluwarsa', 'nonaktif'];

    public const LABELS = [
        'aktif' => 'Aktif',
        'segera-berakhir' => 'Segera berakhir',
        'kedaluwarsa' => 'Kedaluwarsa',
        'nonaktif' => 'Nonaktif',
    ];

    public const BADGES = [
        'aktif' => 'bg-success',
        'segera-berakhir' => 'bg-warning',
        'kedaluwarsa' => 'bg-danger',
        'nonaktif' => 'bg-secondary',
    ];

    /** Status tampilan satu koperasi (segera-berakhir lebih spesifik daripada aktif). */
    public static function of(Koperasi $koperasi, CarbonInterface $now): string
    {
        if (! $koperasi->is_active) {
            return 'nonaktif';
        }

        if ($koperasi->expires_at === null) {
            return 'aktif';
        }

        if ($koperasi->expires_at->lte($now)) {
            return 'kedaluwarsa';
        }

        return $koperasi->expires_at->lte($now->copy()->addDays(self::EXPIRING_DAYS))
            ? 'segera-berakhir'
            : 'aktif';
    }

    /** @param  Builder<Koperasi>  $query */
    public static function scope(Builder $query, string $status, CarbonInterface $now): Builder
    {
        $limit = $now->copy()->addDays(self::EXPIRING_DAYS);

        return match ($status) {
            'nonaktif' => $query->where('is_active', false),
            'kedaluwarsa' => $query->where('is_active', true)
                ->whereNotNull('expires_at')
                ->where('expires_at', '<=', $now),
            'segera-berakhir' => $query->where('is_active', true)
                ->where('expires_at', '>', $now)
                ->where('expires_at', '<=', $limit),
            'aktif' => $query->where('is_active', true)
                ->where(fn (Builder $query) => $query
                    ->whereNull('expires_at')
                    ->orWhere('expires_at', '>', $now)),
            default => $query,
        };
    }
}
