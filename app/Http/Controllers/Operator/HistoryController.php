<?php

namespace App\Http\Controllers\Operator;

use App\Http\Controllers\Controller;
use App\Models\Charger;
use App\Models\ChargingSession;
use App\Models\Stasiun;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class HistoryController extends Controller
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

    public function index(Request $request)
    {
        $stasiun = $this->resolveStation();
        $stasiunId = $stasiun->id_stasiun ?? 0;

        $chargers = Charger::withTrashed()
            ->where('id_stasiun', $stasiunId)
            ->orderBy('id_charger')
            ->get();

        $chargerIds = $chargers->pluck('id_charger')->all();

        $baseQuery = !empty($chargerIds)
            ? ChargingSession::with(['user', 'charger'])->whereIn('id_charger', $chargerIds)
            : ChargingSession::whereRaw('1 = 0');

        $allSessions     = (clone $baseQuery)->get();
        $totalSesi       = $allSessions->count();
        $totalEnergi     = (float) $allSessions->where('status', 'Selesai')->sum('kwh_terisi');
        $totalPendapatan = (float) $allSessions->where('status', 'Selesai')->sum('total_biaya');

        if ($request->filled('charger')) {
            $baseQuery->where('id_charger', $request->charger);
        }

        if ($request->filled('status')) {
            $statusMap = [
                'Selesai'     => ['Selesai'],
                'Berlangsung' => ['Berjalan', 'Berlangsung'],
                'Dihentikan'  => ['Batal', 'Dihentikan'],
            ];
            $targets = $statusMap[$request->status] ?? [$request->status];
            $baseQuery->whereIn('status', $targets);
        }

        if ($request->filled('search')) {
            $kw = $request->search;
            $baseQuery->where(function ($q) use ($kw) {
                $q->whereHas('user', fn ($u) => $u->where('nama_lengkap', 'like', "%{$kw}%"))
                  ->orWhereHas('charger', fn ($c) => $c->where('kode_perangkat', 'like', "%{$kw}%"));
            });
        }

        $riwayatSesi = $baseQuery->orderByDesc('waktu_mulai')->get()->map(function ($s) {
            $statusLabel = match ($s->status) {
                'Berjalan' => 'Berlangsung',
                'Batal'    => 'Dihentikan',
                default    => $s->status,
            };

            return (object) [
                'id_sesi'        => $s->id_sesi,
                'waktu_mulai'    => $s->waktu_mulai,
                'waktu_selesai'  => $s->waktu_selesai,
                'kode_perangkat' => $s->charger->kode_perangkat ?? ('Port #' . $s->id_charger),
                'tipe_konektor'  => $s->tipe_konektor ?: ($s->charger->tipe_konektor ?? 'CCS2'),
                'nama_pengemudi' => $s->user->nama_lengkap ?? 'Pengemudi EV',
                'energi_val'     => (float) ($s->kwh_terisi ?? 0),
                'biaya_val'      => (float) ($s->total_biaya ?? 0),
                'metode_bayar'   => $s->metode_pembayaran ?? 'Dompet EV',
                'status_val'     => $statusLabel,
            ];
        });

        return view('operator.history', compact(
            'stasiun',
            'chargers',
            'riwayatSesi',
            'totalSesi',
            'totalEnergi',
            'totalPendapatan'
        ));
    }
}