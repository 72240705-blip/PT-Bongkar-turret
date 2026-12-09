<?php

namespace App\Http\Controllers\Operator;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Charger;
use App\Models\ChargingSession;
use App\Models\LogGangguan;
use App\Models\NotificationLog;
use App\Models\Stasiun;
use App\Models\Transaksi;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class DashboardController extends Controller
{
    private function resolveStation()
    {
        $user = Auth::user();
        if ($user && $user->stasiun_id) {
            $stasiun = Stasiun::find($user->stasiun_id);
            if ($stasiun) {
                return $stasiun;
            }
        }
        return Stasiun::first();
    }

    private function notifyOperators(?int $stasiunId, string $judul, string $pesan, string $kategori = 'info', ?string $url = null): void
    {
        $recipientIds = collect([Auth::id()])->filter();

        if ($stasiunId && Schema::hasTable('users')) {
            $roleCol = Schema::hasColumn('users', 'peran') ? 'peran' : (Schema::hasColumn('users', 'role') ? 'role' : null);
            if ($roleCol && Schema::hasColumn('users', 'stasiun_id')) {
                $stationOps = User::where($roleCol, 'Operator')
                    ->where('stasiun_id', $stasiunId)
                    ->pluck((new User)->getKeyName());
                $recipientIds = $recipientIds->merge($stationOps);
            }
        }

        foreach ($recipientIds->unique()->filter() as $uid) {
            NotificationLog::catat($uid, $judul, $pesan, $kategori, $url);
        }
    }

    private function extractSessionKwh(ChargingSession $s): float
    {
        $kwh = (float) ($s->kwh_terisi ?: ($s->energi_kwh ?? ($s->total_kwh ?? 0)));
        if ($kwh <= 0 && (float) $s->total_biaya > 0 && (float) $s->tarif_per_kwh_snapshot > 0) {
            $kwh = round((float) $s->total_biaya / (float) $s->tarif_per_kwh_snapshot, 2);
        }
        return $kwh;
    }

    private function formatDurationText(Carbon $start, Carbon $end): string
    {
        $totalMinutes = max(1, (int) $start->diffInMinutes($end));
        if ($totalMinutes < 60) {
            return $totalMinutes . ' menit';
        }
        $hours = intdiv($totalMinutes, 60);
        $mins  = $totalMinutes % 60;
        return $mins > 0 ? "{$hours} jam {$mins} menit" : "{$hours} jam";
    }

    public function index()
    {
        $stasiun = $this->resolveStation();
        $chargers = $stasiun
            ? Charger::where('id_stasiun', $stasiun->id_stasiun)->orderBy('id_charger')->get()
            : collect();

        $chargerIds = $chargers->pluck('id_charger')->all();

        $activeSessions = !empty($chargerIds)
            ? ChargingSession::with(['user', 'charger'])
                ->whereIn('id_charger', $chargerIds)
                ->where('status', 'Berjalan')
                ->orderByDesc('waktu_mulai')
                ->get()
            : collect();

        // Pulihkan otomatis port yang berstatus Terpakai/Digunakan jika tidak ada sesi 'Berjalan'
        $activeChargerIds = $activeSessions->pluck('id_charger')->map(fn ($id) => (int) $id)->all();
        foreach ($chargers as $chg) {
            if (in_array($chg->status, ['Terpakai', 'Digunakan'], true) && !in_array((int) $chg->id_charger, $activeChargerIds, true)) {
                $chg->status = 'Tersedia';
                $chg->save();
                if (method_exists($chg, 'syncToKonektor')) {
                    $chg->syncToKonektor();
                }
            }
        }

        $completedSessions = !empty($chargerIds)
            ? ChargingSession::whereIn('id_charger', $chargerIds)->where('status', 'Selesai')->get()
            : collect();

        $pendapatanHariIni = (float) $completedSessions->sum('total_biaya');
        $energiHariIni     = round((float) $completedSessions->sum(fn (ChargingSession $s) => $this->extractSessionKwh($s)), 2);
        $sesiHariIni       = !empty($chargerIds)
            ? ChargingSession::whereIn('id_charger', $chargerIds)->count()
            : 0;

        $hariIndo    = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];
        $chartLabels = [];
        $chartData   = [];

        for ($i = 6; $i >= 0; $i--) {
            $date = Carbon::today()->subDays($i);
            $chartLabels[] = $hariIndo[$date->dayOfWeek] . ' ' . $date->format('d/m');

            if (!empty($chargerIds)) {
                $dayCompleted = ChargingSession::whereIn('id_charger', $chargerIds)
                    ->where('status', 'Selesai')
                    ->whereDate('waktu_mulai', $date->toDateString())
                    ->get();

                $kwh = $dayCompleted->sum(fn (ChargingSession $s) => $this->extractSessionKwh($s));
                $chartData[] = round((float) $kwh, 2);
            } else {
                $chartData[] = 0;
            }
        }

        return view('operator.dashboard', compact(
            'stasiun',
            'chargers',
            'activeSessions',
            'pendapatanHariIni',
            'energiHariIni',
            'sesiHariIni',
            'chartLabels',
            'chartData'
        ));
    }

    public function updateChargerStatus(Request $request, $id)
    {
        $stasiun = $this->resolveStation();
        $charger = Charger::where('id_charger', $id)
            ->when($stasiun, fn ($q) => $q->where('id_stasiun', $stasiun->id_stasiun))
            ->firstOrFail();

        if (in_array($charger->status, ['Terpakai', 'Digunakan'], true)) {
            return back()->with('error', 'Status unit tidak dapat diubah karena sedang digunakan pengemudi.');
        }

        $newStatus = $request->input('status', 'Tersedia');
        $now = now();

        if ($newStatus === 'Dalam Perbaikan') {
            $alasan = trim((string) ($request->input('catatan_teknis') ?: 'Pengecekan teknis melalui kontrol cepat dashboard.'));
            $charger->status         = 'Dalam Perbaikan';
            $charger->kondisi        = 'Perlu Pengecekan';
            $charger->catatan_teknis = "Maintenance sejak {$now->format('d M Y, H:i')} WIB — {$alasan}";
            $charger->save();
            if (method_exists($charger, 'syncToKonektor')) {
                $charger->syncToKonektor();
            }

            $existingOpen = LogGangguan::where('id_charger', $charger->id_charger)
                ->where('status_perbaikan', '!=', 'Selesai')
                ->first();

            if (!$existingOpen) {
                $payload = [
                    'id_charger'         => $charger->id_charger,
                    'id_stasiun'         => $charger->id_stasiun,
                    'dilaporkan_oleh'    => Auth::id(),
                    'deskripsi_gangguan' => "{$alasan} • Mulai maintenance: {$now->format('d M Y, H:i')} WIB",
                    'status_perbaikan'   => 'Dalam Perbaikan',
                ];
                if (Schema::hasColumn('log_gangguan', 'tindakan_perbaikan')) {
                    $payload['tindakan_perbaikan'] = "Sedang dalam penanganan teknisi sejak {$now->format('H:i')} WIB";
                }
                $log = LogGangguan::create($payload);
                $log->created_at = $now;
                $log->updated_at = $now;
                $log->save();
            }

            AuditLog::record(
                'Mulai Maintenance Charger',
                'Operasional Charger',
                $charger->kode_perangkat,
                "Maintenance dimulai pada {$now->format('d M Y, H:i')} WIB",
                'warning'
            );

            $this->notifyOperators(
                $charger->id_stasiun,
                'Mode Maintenance Aktif',
                "Unit {$charger->kode_perangkat} masuk maintenance pada {$now->format('H:i')} WIB ({$alasan}).",
                'warning',
                url('/operator/dashboard')
            );

            return back()->with('success', "Unit {$charger->kode_perangkat} masuk mode Maintenance pada pukul {$now->format('H:i')} WIB.");
        }

        // Ketika status diubah kembali menjadi 'Tersedia'
        $charger->status         = 'Tersedia';
        $charger->kondisi        = 'Sehat';
        $charger->catatan_teknis = "Terakhir diperbaiki & aktif kembali pada {$now->format('d M Y, H:i')} WIB";
        $charger->save();
        if (method_exists($charger, 'syncToKonektor')) {
            $charger->syncToKonektor();
        }

        $openLogs = LogGangguan::where('id_charger', $charger->id_charger)
            ->where('status_perbaikan', '!=', 'Selesai')
            ->get();

        foreach ($openLogs as $log) {
            $mulai = $log->created_at ? Carbon::parse($log->created_at) : $now;
            $durasiText = $this->formatDurationText($mulai, $now);

            $rawDesc = (string) $log->deskripsi_gangguan;
            $cleanDesc = trim((string) preg_replace('/\s*•\s*Mulai maintenance:.*$/i', '', $rawDesc));
            if ($cleanDesc === '' || strcasecmp($cleanDesc, 'Sedang dalam perbaikan') === 0) {
                $cleanDesc = 'Pemeliharaan & pengecekan teknis unit';
            }

            $log->deskripsi_gangguan = "{$cleanDesc} — Mulai {$mulai->format('H:i')} WIB, Selesai {$now->format('d M Y, H:i')} WIB ({$durasiText})";
            if (Schema::hasColumn('log_gangguan', 'tindakan_perbaikan')) {
                $log->tindakan_perbaikan = "Selesai diperbaiki pada {$now->format('d M Y, H:i')} WIB (Durasi: {$durasiText})";
            }
            if (Schema::hasColumn('log_gangguan', 'waktu_selesai')) {
                $log->waktu_selesai = $now;
            }
            $log->status_perbaikan = 'Selesai';
            $log->updated_at = $now;
            $log->save();
        }

        AuditLog::record(
            'Selesai Maintenance Charger',
            'Operasional Charger',
            $charger->kode_perangkat,
            "Unit aktif kembali pada {$now->format('d M Y, H:i')} WIB",
            'success'
        );

        $this->notifyOperators(
            $charger->id_stasiun,
            'Maintenance Selesai',
            "Unit {$charger->kode_perangkat} selesai maintenance pada {$now->format('H:i')} WIB dan kini Tersedia.",
            'success',
            url('/operator/dashboard')
        );

        return back()->with('success', "Unit {$charger->kode_perangkat} selesai maintenance pada pukul {$now->format('H:i')} WIB dan kini Tersedia.");
    }

    public function forceStopSession(Request $request, $id)
    {
        $session = ChargingSession::findOrFail($id);

        if ($session->status !== 'Berjalan') {
            return back()->with('error', 'Sesi pengisian ini sudah berakhir.');
        }

        $mulai  = $session->waktu_mulai ? Carbon::parse($session->waktu_mulai) : now()->subMinutes(5);
        $durasi = max(60, (int) $mulai->diffInSeconds(now()));
        $tarif  = (float) ($session->tarif_per_kwh_snapshot ?: 2467);
        $kwh    = (float) $session->kwh_terisi > 0
            ? (float) $session->kwh_terisi
            : round(max(1.0, ($durasi / 60) * 0.45), 2);
        $biaya  = (int) round($kwh * $tarif);

        DB::transaction(function () use ($session, $durasi, $kwh, $biaya) {
            $session->waktu_selesai = now();
            $session->durasi_detik  = $durasi;
            $session->kwh_terisi    = $kwh;
            $session->total_biaya   = $biaya;
            $session->baterai_akhir = min(100, (int) ($session->baterai_awal ?? 28) + 15);
            $session->status        = 'Selesai';
            $session->save();

            $charger = Charger::find($session->id_charger);
            if ($charger) {
                $charger->status = 'Tersedia';
                $charger->save();
                if (method_exists($charger, 'syncToKonektor')) {
                    $charger->syncToKonektor();
                }
            }

            if (class_exists(Transaksi::class) && (Schema::hasTable('transaksis') || Schema::hasTable('transaksi'))) {
                Transaksi::firstOrCreate(
                    ['id_sesi' => $session->id_sesi],
                    [
                        'kode_transaksi'    => 'TRX-' . str_pad((string) $session->id_sesi, 6, '0', STR_PAD_LEFT),
                        'id_user'           => $session->id_user,
                        'metode_pembayaran' => $session->metode_pembayaran ?: 'Dompet EV',
                        'subtotal_energi'   => (float) $biaya,
                        'biaya_admin'       => 0,
                        'biaya_parkir'      => 0,
                        'total_bayar'       => (float) $biaya,
                        'status_pembayaran' => 'Berhasil',
                        'created_at'        => now(),
                    ]
                );
            }
        });

        AuditLog::record(
            'Force Stop Sesi Charging',
            'Operasional Charger',
            'Sesi #' . $session->id_sesi,
            "Sesi dihentikan paksa oleh operator ({$kwh} kWh • Rp " . number_format($biaya, 0, ',', '.') . ')',
            'danger'
        );

        $chargerModel = Charger::find($session->id_charger);
        $this->notifyOperators(
            $chargerModel->id_stasiun ?? null,
            'Sesi Charging Dihentikan Paksa',
            "Sesi #{$session->id_sesi} dihentikan ({$kwh} kWh • Rp " . number_format($biaya, 0, ',', '.') . ').',
            'danger',
            url('/operator/dashboard')
        );

        return back()->with('success', "Sesi pengisian #{$session->id_sesi} berhasil dihentikan dan unit kembali tersedia.");
    }
}