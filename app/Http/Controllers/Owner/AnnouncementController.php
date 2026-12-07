<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Http\Requests\Owner\StoreAnnouncementRequest;
use App\Models\Koperasi;
use App\Models\PlatformAnnouncement;
use App\Services\PlatformAnnouncementService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class AnnouncementController extends Controller
{
    public function __construct(private PlatformAnnouncementService $announcementService) {}

    public function index(): View
    {
        return view('owner.announcements.index', [
            'announcements' => PlatformAnnouncement::query()->latest()->paginate(20),
            'koperasis' => Koperasi::query()->orderBy('nama')->get(['id', 'nama']),
        ]);
    }

    public function store(StoreAnnouncementRequest $request): RedirectResponse
    {
        $this->announcementService->create($request->user(), $request->validated());

        return back()->with('success', 'Draf pengumuman berhasil dibuat.');
    }

    public function edit(PlatformAnnouncement $announcement): View|RedirectResponse
    {
        if (! $announcement->isDraft()) {
            return redirect()->route('owner.announcements.index')
                ->with('error', 'Pengumuman yang sudah diterbitkan tidak dapat diubah.');
        }

        return view('owner.announcements.edit', [
            'announcement' => $announcement,
            'koperasis' => Koperasi::query()->orderBy('nama')->get(['id', 'nama']),
        ]);
    }

    public function update(StoreAnnouncementRequest $request, PlatformAnnouncement $announcement): RedirectResponse
    {
        try {
            $this->announcementService->update($announcement, $request->validated());
        } catch (\DomainException $exception) {
            return redirect()->route('owner.announcements.index')->with('error', $exception->getMessage());
        }

        return redirect()->route('owner.announcements.index')->with('success', 'Draf pengumuman berhasil diperbarui.');
    }

    public function publish(PlatformAnnouncement $announcement): RedirectResponse
    {
        try {
            $this->announcementService->publish($announcement);
        } catch (\DomainException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with('success', 'Pengumuman berhasil diterbitkan kepada Admin Primer yang ditargetkan.');
    }

    public function withdraw(PlatformAnnouncement $announcement): RedirectResponse
    {
        try {
            $this->announcementService->withdraw($announcement);
        } catch (\DomainException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with('success', 'Pengumuman ditarik. Notifikasi yang belum dibaca sudah dihapus.');
    }
}
