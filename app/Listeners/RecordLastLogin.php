<?php

namespace App\Listeners;

use Illuminate\Auth\Events\Login;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Mencatat waktu login terakhir untuk Daftar Pengguna milik System Owner.
 *
 * Impersonasi owner (session "impersonated_by") tidak dihitung sebagai
 * login pengguna. Ditulis lewat query builder supaya tidak mengubah
 * updated_at atau memicu observer model User, dan kegagalan pencatatan
 * tidak boleh menggagalkan login itu sendiri.
 */
class RecordLastLogin
{
    public function handle(Login $event): void
    {
        $request = request();
        if ($request->hasSession() && $request->session()->has('impersonated_by')) {
            return;
        }

        try {
            DB::table('users')
                ->where('id', $event->user->getAuthIdentifier())
                ->update(['last_login_at' => now()]);
        } catch (Throwable $exception) {
            Log::warning('Gagal mencatat waktu login terakhir.', ['exception' => $exception::class]);
        }
    }
}
