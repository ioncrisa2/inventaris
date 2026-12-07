<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Koperasi;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ActivityLogController extends Controller
{
    /** Batas baris ekspor supaya satu unduhan tidak membebani server. */
    public const EXPORT_MAX_ROWS = 50000;

    public const FILTER_KEYS = ['actor_user_id', 'koperasi_id', 'action', 'method', 'response_status', 'date_from', 'date_to'];

    public function __invoke(Request $request): View
    {
        $filters = $this->filters($request);

        return view('owner.activity-logs.index', [
            'logs' => $this->query($filters)->latest('id')->paginate(25)->withQueryString(),
            'owners' => User::query()
                ->whereIn('id', ActivityLog::query()->select('actor_user_id')->whereNotNull('actor_user_id'))
                ->orderBy('name')
                ->get(['id', 'name']),
            'koperasis' => Koperasi::query()->orderBy('nama')->get(['id', 'nama']),
            'exportMaxRows' => self::EXPORT_MAX_ROWS,
        ]);
    }

    /**
     * Ekspor CSV dengan filter yang sama seperti halaman. Data dialirkan per
     * batch (bukan dimuat sekaligus) dan dibatasi EXPORT_MAX_ROWS baris
     * terbaru. Nama route berakhiran ".export" sehingga unduhan ini ikut
     * tercatat oleh middleware AuditUserActivity.
     */
    public function export(Request $request): StreamedResponse
    {
        $filters = $this->filters($request);
        $filename = 'log-aktivitas-'.now()->format('Ymd').'.csv';

        return response()->streamDownload(function () use ($filters): void {
            $output = fopen('php://output', 'w');
            // BOM supaya Excel membaca UTF-8 dengan benar.
            fwrite($output, "\xEF\xBB\xBF");
            fputcsv($output, ['Waktu', 'Aktor', 'Email aktor', 'Aksi', 'Route', 'Koperasi', 'Status HTTP', 'Alamat IP', 'Filter'], escape: '');

            $this->query($filters)
                ->with(['actor:id,name,email', 'koperasi:id,nama'])
                ->lazyByIdDesc(1000)
                ->take(self::EXPORT_MAX_ROWS)
                ->each(function (ActivityLog $log) use ($output): void {
                    fputcsv($output, array_map(self::csvSafe(...), [
                        $log->created_at?->toDateTimeString(),
                        $log->actor?->name ?? 'User telah dihapus',
                        $log->actor?->email,
                        $log->action,
                        $log->route,
                        $log->koperasi?->nama ?? 'Platform',
                        $log->response_status,
                        $log->ip_address,
                        $log->filters ? collect($log->filters)->map(fn ($value, $key) => $key.'='.(is_scalar($value) ? $value : json_encode($value)))->implode('; ') : null,
                    ]), escape: '');
                });

            fclose($output);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** @return array<string, mixed> */
    private function filters(Request $request): array
    {
        return $request->validate([
            'actor_user_id' => ['nullable', 'integer', Rule::exists('users', 'id')],
            'koperasi_id' => ['nullable', 'integer', Rule::exists('koperasi', 'id')],
            'action' => ['nullable', 'string', 'max:100'],
            'method' => ['nullable', Rule::in(['GET', 'POST', 'PUT', 'PATCH', 'DELETE'])],
            'response_status' => ['nullable', 'integer', 'between:100,599'],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
        ]);
    }

    /** @param  array<string, mixed>  $filters */
    private function query(array $filters): Builder
    {
        return ActivityLog::query()
            ->with(['actor:id,name,email', 'koperasi:id,nama'])
            ->when($filters['actor_user_id'] ?? null, fn ($query, $actorId) => $query->where('actor_user_id', $actorId))
            ->when($filters['koperasi_id'] ?? null, fn ($query, $koperasiId) => $query->where('koperasi_id', $koperasiId))
            ->when($filters['action'] ?? null, fn ($query, $action) => $query->where('action', 'like', '%'.$action.'%'))
            ->when($filters['method'] ?? null, fn ($query, $method) => $query->where('route', 'like', $method.' %'))
            ->when($filters['response_status'] ?? null, fn ($query, $status) => $query->where('response_status', $status))
            ->when($filters['date_from'] ?? null, fn ($query, $date) => $query->whereDate('created_at', '>=', $date))
            ->when($filters['date_to'] ?? null, fn ($query, $date) => $query->whereDate('created_at', '<=', $date));
    }

    /** Cegah formula injection saat CSV dibuka di aplikasi spreadsheet. */
    private static function csvSafe(mixed $value): string
    {
        $value = (string) ($value ?? '');

        return $value !== '' && in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true)
            ? "'".$value
            : $value;
    }
}
