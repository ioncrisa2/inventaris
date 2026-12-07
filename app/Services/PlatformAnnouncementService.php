<?php

namespace App\Services;

use App\Models\PlatformAnnouncement;
use App\Models\User;
use App\Notifications\PlatformAnnouncementPublished;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class PlatformAnnouncementService
{
    public function create(User $actor, array $data): PlatformAnnouncement
    {
        return PlatformAnnouncement::query()->create([
            ...$data,
            'created_by' => $actor->id,
        ]);
    }

    /** Hanya draf yang boleh diubah: isi yang sudah terkirim tidak boleh berubah diam-diam. */
    public function update(PlatformAnnouncement $announcement, array $data): PlatformAnnouncement
    {
        return DB::transaction(function () use ($announcement, $data) {
            $locked = PlatformAnnouncement::query()->whereKey($announcement->id)->lockForUpdate()->firstOrFail();

            if (! $locked->isDraft()) {
                throw new \DomainException('Pengumuman yang sudah diterbitkan tidak dapat diubah. Tarik lalu buat pengumuman baru.');
            }

            $locked->fill([
                'title' => $data['title'],
                'body' => $data['body'],
                'priority' => $data['priority'],
                'target_koperasi_id' => $data['target_koperasi_id'] ?? null,
                'starts_at' => $data['starts_at'] ?? null,
                'ends_at' => $data['ends_at'] ?? null,
            ])->save();

            return $locked;
        }, 3);
    }

    public function publish(PlatformAnnouncement $announcement): PlatformAnnouncement
    {
        return DB::transaction(function () use ($announcement) {
            $locked = PlatformAnnouncement::query()->whereKey($announcement->id)->lockForUpdate()->firstOrFail();

            if ($locked->published_at !== null) {
                throw new \DomainException('Pengumuman sudah diterbitkan.');
            }

            $locked->published_at = now();
            $locked->save();

            DB::afterCommit(function () use ($locked) {
                $this->recipientQuery($locked)->eachById(
                    fn (User $recipient) => $recipient->notify(new PlatformAnnouncementPublished($locked)),
                );
            });

            return $locked;
        }, 3);
    }

    /**
     * Menarik pengumuman yang sudah terbit: berhenti tampil ke tenant dan
     * notifikasi yang belum dibaca dihapus. Notifikasi yang sudah dibaca
     * dibiarkan sebagai jejak; tautannya menampilkan "sudah ditarik".
     */
    public function withdraw(PlatformAnnouncement $announcement): PlatformAnnouncement
    {
        return DB::transaction(function () use ($announcement) {
            $locked = PlatformAnnouncement::query()->whereKey($announcement->id)->lockForUpdate()->firstOrFail();

            if ($locked->isDraft()) {
                throw new \DomainException('Draf belum diterbitkan, jadi tidak perlu ditarik.');
            }

            if ($locked->isWithdrawn()) {
                throw new \DomainException('Pengumuman sudah ditarik.');
            }

            $locked->withdrawn_at = now();
            $locked->save();

            $url = route('announcements.show', $locked);
            DB::table('notifications')
                ->where('type', PlatformAnnouncementPublished::class)
                ->whereNull('read_at')
                ->where(fn ($query) => $query
                    ->where('data->announcement_id', $locked->id)
                    ->orWhere('data->url', $url))
                ->delete();

            return $locked;
        }, 3);
    }

    private function recipientQuery(PlatformAnnouncement $announcement): Builder
    {
        return User::query()
            ->whereNotNull('koperasi_id')
            ->when(
                $announcement->target_koperasi_id !== null,
                fn (Builder $query) => $query->where('koperasi_id', $announcement->target_koperasi_id),
            )
            ->whereHas('roles', fn (Builder $query) => $query
                ->where('roles.name', 'admin_primer')
                ->whereColumn('roles.koperasi_id', 'users.koperasi_id'));
    }
}
