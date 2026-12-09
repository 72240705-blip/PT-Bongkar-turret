<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Carbon\Carbon;
use Illuminate\Http\Request;

class AuditLogController extends Controller
{
    private function buildFilteredQuery(Request $request)
    {
        $query = AuditLog::orderByDesc('created_at');

        if ($request->filled('search')) {
            $kw = $request->search;
            $query->where(function ($q) use ($kw) {
                $q->where('aktor_nama', 'like', "%{$kw}%")
                  ->orWhere('aksi', 'like', "%{$kw}%")
                  ->orWhere('target', 'like', "%{$kw}%")
                  ->orWhere('detail', 'like', "%{$kw}%");
            });
        }

        if ($request->filled('role')) {
            $query->where('aktor_role', $request->role);
        }

        if ($request->filled('kategori')) {
            $query->where('kategori', $request->kategori);
        }

        if ($request->filled('tanggal')) {
            $query->whereDate('created_at', $request->tanggal);
        }

        return $query;
    }

    private function mapSeverity(?string $kategori, string $aksi = ''): string
    {
        $cat = strtolower(trim((string) $kategori));
        if (in_array($cat, ['danger', 'critical', 'error'], true) || stripos($aksi, 'blokir') !== false) {
            return 'Critical';
        }
        if (in_array($cat, ['warning', 'warn'], true)) {
            return 'Warning';
        }
        return 'Info';
    }

    private function mapModule(?string $modul): string
    {
        $m = strtolower(trim((string) $modul));
        return match (true) {
            str_contains($m, 'pengguna'), str_contains($m, 'user'), str_contains($m, 'akun') => 'Kontrol Pengguna',
            str_contains($m, 'tarif'), str_contains($m, 'keuangan'), str_contains($m, 'finance') => 'Kebijakan Tarif',
            str_contains($m, 'charger'), str_contains($m, 'operasional'), str_contains($m, 'sesi') => 'Operasional Charger',
            str_contains($m, 'spklu'), str_contains($m, 'stasiun') => 'Manajemen SPKLU',
            str_contains($m, 'auth'), str_contains($m, 'login') => 'Autentikasi',
            default => $modul ?: 'Operasional Charger',
        };
    }

    private function normalizeRole(?string $role): string
    {
        $r = strtolower(trim((string) $role));
        return match ($r) {
            'admin', 'administrator' => 'Admin',
            'operator' => 'Operator',
            'pengemudi', 'driver', 'ev driver' => 'Pengemudi',
            default => $role ?: 'Admin',
        };
    }

    public function index(Request $request)
    {
        $rawLogs = $this->buildFilteredQuery($request)->limit(100)->get();

        $logs = $rawLogs->map(function (AuditLog $log) {
            $id = $log->id_log ?? $log->id ?? $log->getKey();
            $ts = $log->created_at ? Carbon::parse($log->created_at) : now();
            $severitas = $this->mapSeverity($log->kategori ?? 'info', (string) ($log->aksi ?? ''));
            $modul     = $this->mapModule($log->modul ?? '');
            $peran     = $this->normalizeRole($log->aktor_role ?? 'Admin');

            return [
                'kode_event'   => 'AUD-' . $ts->format('Ymd') . '-' . str_pad((string) $id, 4, '0', STR_PAD_LEFT),
                'pelaku'       => $log->aktor_nama ?? 'Administrator Pusat',
                'email_pelaku' => $log->aktor_email ?? 'admin@evchargehub.id',
                'peran'        => $peran,
                'modul'        => $modul,
                'severitas'    => $severitas,
                'aksi'         => $log->aksi ?? 'Aktivitas Sistem',
                'ringkasan'    => $log->detail ?? '-',
                'entitas'      => $log->target ?? '-',
                'ip_address'   => $log->ip_address ?? '127.0.0.1',
                'user_agent'   => $log->user_agent ?? request()->userAgent() ?? 'EVChargeHub Web Client',
                'timestamp'    => $ts->translatedFormat('d M Y • H:i:s') . ' WIB',
                'before'       => [
                    'status_event' => 'Tercatat di DB',
                    'modul_asal'   => $log->modul ?? '-',
                ],
                'after'        => [
                    'aksi'      => $log->aksi ?? '-',
                    'severitas' => $severitas,
                ],
            ];
        })->values()->all();

        return view('admin.audit', compact('logs'));
    }

    public function export(Request $request)
    {
        $logs = $this->buildFilteredQuery($request)->get();
        $filename = 'evchargehub-audit-log-' . now()->format('Ymd-His') . '.csv';

        if (class_exists(AuditLog::class)) {
            AuditLog::record(
                'Ekspor Laporan Audit CSV',
                'Audit & Keamanan',
                $filename,
                "Mengekspor {$logs->count()} baris log aktivitas sistem",
                'info'
            );
        }

        return response()->streamDownload(function () use ($logs) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['ID Log', 'Waktu', 'Aktor', 'Email', 'Peran', 'Modul', 'Aksi', 'Target', 'Detail', 'IP Address', 'Kategori']);

            foreach ($logs as $log) {
                fputcsv($handle, [
                    $log->id_log ?? $log->id ?? '-',
                    $log->created_at ? $log->created_at->format('Y-m-d H:i:s') : '-',
                    $log->aktor_nama,
                    $log->aktor_email,
                    $log->aktor_role,
                    $log->modul,
                    $log->aksi,
                    $log->target,
                    $log->detail,
                    $log->ip_address,
                    $log->kategori,
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}