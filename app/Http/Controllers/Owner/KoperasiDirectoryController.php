<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\Koperasi;
use App\Repositories\OwnerAnalyticsRepository;
use App\Services\PlatformFeatureService;
use App\Services\StorageUsageService;
use App\Support\KoperasiStatus;
use App\Support\PerPage;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class KoperasiDirectoryController extends Controller
{
    public function __construct(
        private OwnerAnalyticsRepository $analytics,
        private PlatformFeatureService $features,
        private StorageUsageService $storage,
    ) {}

    /**
     * Daftar koperasi baca-saja untuk System Owner: status langganan, masa
     * aktif, jumlah pengguna, pemakaian storage, dan override fitur.
     * Perubahan masa aktif/status tetap dilakukan Super Admin.
     */
    public function __invoke(Request $request): View
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in(KoperasiStatus::FILTERS)],
        ]);
        $now = now();
        $definitions = $this->features->definitions();

        $koperasis = Koperasi::query()
            ->withCount('users')
            ->when($filters['search'] ?? null, fn ($query, $search) => $query
                ->where('nama', 'like', '%'.$search.'%'))
            ->when($filters['status'] ?? null, fn ($query, $status) => KoperasiStatus::scope($query, $status, $now))
            // Masa aktif terdekat di atas; koperasi tanpa batas di bawah.
            ->orderByRaw('CASE WHEN expires_at IS NULL THEN 1 ELSE 0 END')
            ->orderBy('expires_at')
            ->orderBy('nama')
            ->paginate(PerPage::resolve($request, 25))
            ->withQueryString();

        $koperasis->through(fn (Koperasi $koperasi) => [
            'model' => $koperasi,
            'status' => KoperasiStatus::of($koperasi, $now),
            'storage_bytes' => $this->storage->tenantUsage($koperasi->id),
            'overrides' => collect($koperasi->feature_overrides ?? [])
                ->filter(fn ($enabled, $key) => array_key_exists($key, $definitions))
                ->map(fn ($enabled, $key) => [
                    'label' => $definitions[$key]['label'] ?? $key,
                    'enabled' => (bool) $enabled,
                ])
                ->values(),
        ]);

        return view('owner.koperasi.index', [
            'koperasis' => $koperasis,
            'summary' => $this->analytics->koperasiSummary($now),
            'filters' => $filters,
            'quotaBytes' => StorageUsageService::TENANT_QUOTA_BYTES,
        ]);
    }
}
