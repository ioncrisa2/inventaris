<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'created_by',
    'target_koperasi_id',
    'title',
    'body',
    'priority',
    'starts_at',
    'ends_at',
    'published_at',
    'withdrawn_at',
])]
class PlatformAnnouncement extends Model
{
    public const PRIORITIES = ['info', 'warning', 'critical'];

    public const PRIORITY_LABELS = [
        'info' => 'Informasi',
        'warning' => 'Peringatan',
        'critical' => 'Kritis',
    ];

    /** Label dan warna badge per status tayang (lihat status()). */
    public const STATUS_BADGES = [
        'draf' => ['label' => 'Draf', 'color' => 'bg-secondary'],
        'terjadwal' => ['label' => 'Terjadwal', 'color' => 'bg-info'],
        'tayang' => ['label' => 'Tayang', 'color' => 'bg-success'],
        'berakhir' => ['label' => 'Berakhir', 'color' => 'bg-secondary'],
        'ditarik' => ['label' => 'Ditarik', 'color' => 'bg-danger'],
    ];

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'published_at' => 'datetime',
            'withdrawn_at' => 'datetime',
        ];
    }

    public function isDraft(): bool
    {
        return $this->published_at === null;
    }

    public function isWithdrawn(): bool
    {
        return $this->withdrawn_at !== null;
    }

    public function isVisibleNow(): bool
    {
        $now = now();

        return $this->published_at !== null
            && $this->withdrawn_at === null
            && (! $this->starts_at || $this->starts_at->lte($now))
            && (! $this->ends_at || $this->ends_at->gt($now));
    }

    /** Status tayang yang dihitung dari data: draf, terjadwal, tayang, berakhir, atau ditarik. */
    public function status(): string
    {
        $now = now();

        return match (true) {
            $this->isDraft() => 'draf',
            $this->isWithdrawn() => 'ditarik',
            $this->ends_at !== null && $this->ends_at->lte($now) => 'berakhir',
            $this->starts_at !== null && $this->starts_at->gt($now) => 'terjadwal',
            default => 'tayang',
        };
    }
}
