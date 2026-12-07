<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Http\Requests\Owner\UpdateMaintenanceRequest;
use App\Services\PlatformMaintenanceService;
use App\Support\OwnerNavigationBadges;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MaintenanceController extends Controller
{
    public function __construct(private PlatformMaintenanceService $maintenanceService) {}

    public function edit(): View
    {
        $setting = $this->maintenanceService->setting();

        return view('owner.maintenance', [
            'setting' => $setting,
            'state' => $this->state($setting),
        ]);
    }

    public function update(UpdateMaintenanceRequest $request): RedirectResponse
    {
        $this->maintenanceService->enable($request->user(), $request->validated());
        OwnerNavigationBadges::forget();

        return back()->with('success', 'Soft maintenance berhasil diaktifkan atau dijadwalkan.');
    }

    public function destroy(Request $request): RedirectResponse
    {
        abort_unless($request->user()?->isSystemOwner(), 403);
        $this->maintenanceService->disable($request->user());
        OwnerNavigationBadges::forget();

        return back()->with('success', 'Soft maintenance berhasil dinonaktifkan.');
    }

    /**
     * Status yang dilihat owner: aktif sekarang, terjadwal (mulai di masa
     * depan), sudah berakhir (masih "enabled" tetapi lewat waktu selesai),
     * atau nonaktif.
     */
    private function state(mixed $setting): string
    {
        if (! $setting?->enabled) {
            return 'nonaktif';
        }

        if ($this->maintenanceService->isActive($setting)) {
            return 'aktif';
        }

        return $setting->starts_at && $setting->starts_at->isFuture() ? 'terjadwal' : 'berakhir';
    }
}
