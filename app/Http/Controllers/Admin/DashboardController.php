<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Charger;
use App\Models\ChargingSession;
use App\Models\LogGangguan;
use App\Models\Stasiun;
use App\Models\Tarif;
use App\Models\Transaksi;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class DashboardController extends Controller
{
    private function extractSessionKwh(ChargingSession $s): float
    {
        $kwh = (float) ($s->kwh_terisi ?: ($s->energi_kwh ?? ($s->total_kwh ?? 0)));
        if ($kwh <= 0 && (float) $s->total_biaya > 0 && (float) $s->tarif_per_kwh_snapshot > 0) {
            $kwh = round((float) $s->total_biaya / (float) $s->tarif_per_kwh_snapshot, 2);
        }
        return $kwh;
    }

    private function resolveTransactionTable(): ?string
    {
        foreach (['transaksis', 'transaksi'] as $tbl) {
            if (Schema::hasTable($tbl)) {
                return $tbl;
            }
        }
        return null;
    }

    private function buildFaultReports(): array
    {
        if (!Schema::hasTable('log_gangguan')) {
            return [];
        }

        $cols = Schema::getColumnListing('log_gangguan');
        $query = DB::table('log_gangguan')->orderByDesc('created_at')->limit(6);

        if (in_array('id_charger', $cols) && Schema::hasTable('charger')) {
            $chargerCols = Schema::getColumnListing('charger');
            $query->leftJoin('charger', 'log_gangguan.id_charger', '=', 'charger.id_charger');

            if (in_array('id_stasiun', $chargerCols) && Schema::hasTable('stasiuns')) {
                $query->leftJoin('stasiuns', 'charger.id_stasiun', '=', 'stasiuns.id_stasiun');
            } elseif (in_array('id_stasiun', $cols) && Schema::hasTable('stasiuns')) {
                $query->leftJoin('stasiuns', 'log_gangguan.id_stasiun', '=', 'stasiuns.id_stasiun');
            }
        } elseif (in_array('id_stasiun', $cols) && Schema::hasTable('stasiuns')) {
            $query->leftJoin('stasiuns', 'log_gangguan.id_stasiun', '=', 'stasiuns.id_stasiun');
        }

        $selects = ['log_gangguan.*'];
        if (Schema::hasTable('charger') && Schema::hasColumn('charger', 'kode_perangkat')) {
            $selects[] = 'charger.kode_perangkat';
        }
        if (Schema::hasTable('stasiuns') && Schema::hasColumn('stasiuns', 'nama_stasiun')) {
            $selects[] = 'stasiuns.nama_stasiun';
        }

        return $query->select($selects)->get()->map(function ($row) {
            $arr = (array) $row;
            $id  = $arr['id_gangguan'] ?? $arr['id_log'] ?? $arr['id'] ?? 0;

            $kode = $arr['kode_tiket']
                ?? $arr['kode_gangguan']
                ?? $arr['kode_perangkat']
                ?? ('GNG-' . str_pad((string) $id, 4, '0', STR_PAD_LEFT));

            $masalah = $arr['deskripsi_gangguan']
                ?? $arr['jenis_gangguan']
                ?? $arr['keluhan']
                ?? $arr['catatan']
                ?? 'Gangguan perangkat charger';

            $rawStatus = strtolower(trim((string) ($arr['status_perbaikan'] ?? $arr['status'] ?? 'Dilaporkan')));
            $status = in_array($rawStatus, ['selesai', 'completed', 'resolved'], true)
                ? 'Selesai'
                : 'Dalam Perbaikan';

            $stasiun = $arr['nama_stasiun'] ?? 'SPKLU EVChargeHub';
            $waktu   = !empty($arr['created_at'])
                ? Carbon::parse($arr['created_at'])->translatedFormat('d M, H:i')
                : '-';

            return [
                'kode'    => $kode,
                'masalah' => $masalah,
                'status'  => $status,
                'stasiun' => $stasiun,
                'waktu'   => $waktu,
            ];
        })->all();
    }

    public function index()
    {
        $completedSessions = ChargingSession::where('status', 'Selesai')->get();
        $energiSesiKwh     = round((float) $completedSessions->sum(fn (ChargingSession $s) => $this->extractSessionKwh($s)), 1);

        $trxTable = $this->resolveTransactionTable();
        if ($trxTable) {
            $trxCols = Schema::getColumnListing($trxTable);
            $amountCol = in_array('total_bayar', $trxCols)
                ? 'total_bayar'
                : (in_array('total_tagihan', $trxCols) ? 'total_tagihan' : 'subtotal_energi');
            $statusCol = in_array('status_pembayaran', $trxCols) ? 'status_pembayaran' : null;

            $trxQuery = DB::table($trxTable);
            if ($statusCol) {
                $trxQuery->where($statusCol, 'Berhasil');
            }
            $totalPendapatan = (float) $trxQuery->sum($amountCol);
        } else {
            $totalPendapatan = (float) $completedSessions->sum('total_biaya');
        }

        if ($totalPendapatan <= 0) {
            $totalPendapatan = (float) $completedSessions->sum('total_biaya');
        }

        $allChargers   = Charger::all();
        $totalPort     = $allChargers->count();
        $portTersedia  = $allChargers->where('status', 'Tersedia')->count();
        $portDigunakan = $allChargers->whereIn('status', ['Terpakai', 'Digunakan'])->count();
        $portPerbaikan = $allChargers->whereIn('status', ['Dalam Perbaikan', 'Perbaikan', 'Maintenance'])->count();
        $portOffline   = $allChargers->whereNotIn('status', [
            'Tersedia', 'Terpakai', 'Digunakan', 'Dalam Perbaikan', 'Perbaikan', 'Maintenance',
        ])->count();

        $totalStasiun  = Stasiun::count();
        $totalUser     = User::count();
        $totalOperator = User::where('peran', 'Operator')->count();

        $tarifStandar = 2467;
        if (Schema::hasTable('tarifs') || Schema::hasTable('tarif')) {
            try {
                $activeTarif = Tarif::where('is_active', true)->orderBy('id_tarif')->first()
                    ?? Tarif::orderBy('id_tarif')->first();
                if ($activeTarif && (float) $activeTarif->harga_per_kwh > 0) {
                    $tarifStandar = (float) $activeTarif->harga_per_kwh;
                }
            } catch (\Throwable $e) {
                // Gunakan nilai default jika struktur tabel berbeda
            }
        }

        $kpi = [
            'pendapatan'     => $totalPendapatan,
            'energi_kwh'     => $energiSesiKwh,
            'total_stasiun'  => $totalStasiun,
            'total_port'     => $totalPort,
            'port_aktif'     => $portTersedia,
            'port_tersedia'  => $portTersedia,
            'port_digunakan' => $portDigunakan,
            'port_perbaikan' => $portPerbaikan,
            'port_offline'   => $portOffline,
            'total_user'     => $totalUser,
            'total_operator' => $totalOperator,
            'tarif_standar'  => $tarifStandar,
        ];

        $chartLabels = [];
        $chartEnergi = [];

        $cabangSpklu = Stasiun::with(['chargers', 'operators'])->orderBy('id_stasiun')->get()->map(function (Stasiun $s) use (&$chartLabels, &$chartEnergi) {
            $chargerIds   = $s->chargers->pluck('id_charger')->all();
            $totalUnit    = $s->chargers->count();
            $tersediaUnit = $s->chargers->where('status', 'Tersedia')->count();

            $sessions = !empty($chargerIds)
                ? ChargingSession::whereIn('id_charger', $chargerIds)->where('status', 'Selesai')->get()
                : collect();

            $energi     = round((float) $sessions->sum(fn (ChargingSession $ses) => $this->extractSessionKwh($ses)), 1);
            $pendapatan = (float) $sessions->sum('total_biaya');

            $op = $s->operators->first();
            $statusLabel = $s->status === 'Aktif'
                ? ($tersediaUnit < $totalUnit && $totalUnit > 0 ? 'Cek Port' : 'Aktif')
                : $s->status;

            $chartLabels[] = $s->nama_stasiun;
            $chartEnergi[] = $energi;

            return [
                'nama'       => $s->nama_stasiun,
                'kota'       => $s->kota ?? '-',
                'energi'     => $energi,
                'operator'   => $op->nama_lengkap ?? 'Belum Ditugaskan',
                'port_aktif' => "{$tersediaUnit}/{$totalUnit}",
                'pendapatan' => $pendapatan,
                'status'     => $statusLabel,
            ];
        })->values()->all();

        $laporanGangguan = $this->buildFaultReports();

        return view('admin.dashboard', compact(
            'kpi',
            'cabangSpklu',
            'laporanGangguan',
            'chartLabels',
            'chartEnergi'
        ));
    }
}