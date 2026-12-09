<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Charger;
use App\Models\ChargingSession;
use App\Models\NotificationLog;
use App\Models\Tarif;
use App\Models\Transaksi;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;

class FinanceController extends Controller
{
    private function notifyAdmins(string $judul, string $pesan, string $kategori = 'info', ?string $url = null): void
    {
        $recipientIds = collect([Auth::id()])->filter();

        if (Schema::hasTable('users')) {
            $roleCol = Schema::hasColumn('users', 'peran') ? 'peran' : (Schema::hasColumn('users', 'role') ? 'role' : null);
            if ($roleCol) {
                $adminIds = User::where($roleCol, 'Admin')->pluck((new User)->getKeyName());
                $recipientIds = $recipientIds->merge($adminIds);
            }
        }

        foreach ($recipientIds->unique()->filter() as $uid) {
            NotificationLog::catat($uid, $judul, $pesan, $kategori, $url);
        }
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

    private function syncCompletedSessionsToTransactions(): void
    {
        if (!class_exists(Transaksi::class) || !$this->resolveTransactionTable()) {
            return;
        }

        $unrecordedSessions = ChargingSession::where('status', 'Selesai')
            ->where('total_biaya', '>', 0)
            ->whereDoesntHave('transaksi')
            ->get();

        foreach ($unrecordedSessions as $s) {
            $sessionId = $s->id_sesi ?? $s->id_session ?? $s->id ?? $s->getKey();
            Transaksi::create([
                'kode_transaksi'    => 'TRX-' . str_pad((string) $sessionId, 6, '0', STR_PAD_LEFT),
                'id_sesi'           => $sessionId,
                'id_user'           => $s->id_user,
                'metode_pembayaran' => $s->metode_pembayaran ?: 'QRIS',
                'subtotal_energi'   => (float) $s->total_biaya,
                'biaya_admin'       => 0,
                'biaya_parkir'      => 0,
                'total_bayar'       => (float) $s->total_biaya,
                'status_pembayaran' => 'Berhasil',
                'created_at'        => $s->waktu_selesai ?? now(),
            ]);
        }
    }

    public function index(Request $request)
    {
        $this->syncCompletedSessionsToTransactions();

        $tariffs = (Schema::hasTable('tarifs') || Schema::hasTable('tarif'))
            ? Tarif::orderBy('id_tarif')->get()->map(function ($t) {
                $isActive = (bool) ($t->is_active ?? true);
                return (object) [
                    'id_tarif'      => $t->id_tarif ?? $t->id,
                    'nama_skema'    => $t->nama_tarif ?? $t->nama_skema ?? 'Skema Tarif',
                    'kategori_daya' => $t->kategori_daya ?? 'Standar EV',
                    'cakupan'       => $t->keterangan ?? $t->cakupan ?? 'Seluruh Cabang SPKLU',
                    'harga_per_kwh' => (float) ($t->harga_per_kwh ?? 2467),
                    'biaya_admin'   => (float) ($t->biaya_admin ?? 0),
                    'biaya_parkir'  => (float) ($t->biaya_parkir ?? 0),
                    'status_tarif'  => $isActive ? 'Aktif' : 'Nonaktif',
                    'updated_at'    => $t->updated_at,
                ];
            })
            : collect();

        $transactions = collect();
        if ($this->resolveTransactionTable()) {
            $query = Transaksi::with(['user', 'sesi.charger.stasiun'])->orderByDesc('created_at');

            if ($request->filled('search')) {
                $kw = $request->search;
                $query->where(function ($q) use ($kw) {
                    $q->where('kode_transaksi', 'like', "%{$kw}%")
                      ->orWhereHas('user', fn ($u) => $u->where('nama_lengkap', 'like', "%{$kw}%"));
                });
            }

            if ($request->filled('status')) {
                $query->where('status_pembayaran', $request->status);
            }

            if ($request->filled('metode')) {
                $query->where('metode_pembayaran', $request->metode);
            }

            $transactions = $query->get()->map(function (Transaksi $t) {
                $sesi = $t->sesi;
                $kwh  = (float) ($sesi->kwh_terisi ?? ($sesi->energi_kwh ?? 0));
                $biaya = (float) ($t->total_bayar ?? $t->total_tagihan ?? 0);
                $tarifSnap = (float) ($sesi->tarif_per_kwh_snapshot ?? 0);

                if ($kwh <= 0 && $biaya > 0 && $tarifSnap > 0) {
                    $kwh = round($biaya / $tarifSnap, 2);
                }
                if ($tarifSnap <= 0 && $kwh > 0 && $biaya > 0) {
                    $tarifSnap = round($biaya / $kwh);
                }

                $stasiunNama = $sesi->stasiun_nama
                    ?? ($sesi->charger->stasiun->nama_stasiun ?? 'SPKLU EVChargeHub');
                $kodeUnit = $sesi->charger->kode_perangkat
                    ?? ($sesi->tipe_konektor ?? 'PORT');
                $kendaraan = trim(
                    ($sesi->kendaraan_nama ?? 'Kendaraan Listrik') .
                    (!empty($sesi->kendaraan_plat) && $sesi->kendaraan_plat !== '-' ? ' (' . $sesi->kendaraan_plat . ')' : '')
                );

                return (object) [
                    'id_transaksi'           => $t->id_transaksi ?? $t->id,
                    'kode_invoice'           => $t->kode_transaksi,
                    'waktu'                  => $t->created_at ? Carbon::parse($t->created_at)->format('d M Y, H:i') : '-',
                    'pengemudi'              => $t->user->nama_lengkap ?? 'Pengemudi EV',
                    'kendaraan'              => $kendaraan,
                    'stasiun'                => $stasiunNama,
                    'kode_unit_qr'           => $kodeUnit,
                    'kwh_terpakai'           => $kwh,
                    'tarif_per_kwh_snapshot' => $tarifSnap > 0 ? $tarifSnap : 2467,
                    'biaya_admin'            => (float) ($t->biaya_admin ?? 0),
                    'biaya_parkir'           => (float) ($t->biaya_parkir ?? 0),
                    'total_tagihan'          => $biaya,
                    'metode_pembayaran'      => $t->metode_pembayaran ?: 'QRIS',
                    'status_pembayaran'      => $t->status_pembayaran ?: 'Berhasil',
                    'created_at'             => $t->created_at,
                ];
            });
        }

        return view('admin.finance', compact('tariffs', 'transactions'));
    }

    public function storeTarif(Request $request)
    {
        $request->merge([
            'nama_tarif'    => $request->input('nama_tarif', $request->input('nama_skema')),
            'kategori_daya' => $request->input('kategori_daya', 'CCS2 / AC'),
            'keterangan'    => $request->input('keterangan', $request->input('cakupan')),
        ]);

        $validated = $request->validate([
            'nama_tarif'    => 'required|string|max:120',
            'kategori_daya' => 'required|string|max:100',
            'harga_per_kwh' => 'required|numeric|min:100',
            'biaya_admin'   => 'nullable|numeric|min:0',
            'biaya_parkir'  => 'nullable|numeric|min:0',
            'keterangan'    => 'nullable|string|max:255',
        ]);

        $tarif = Tarif::create([
            'nama_tarif'    => $validated['nama_tarif'],
            'kategori_daya' => $validated['kategori_daya'],
            'harga_per_kwh' => $validated['harga_per_kwh'],
            'biaya_admin'   => $validated['biaya_admin'] ?? 0,
            'biaya_parkir'  => $validated['biaya_parkir'] ?? 0,
            'is_active'     => true,
            'keterangan'    => $validated['keterangan'] ?? null,
        ]);

        if (method_exists(Charger::class, 'syncAllToKonektors')) {
            Charger::syncAllToKonektors();
        }

        if (class_exists(AuditLog::class)) {
            AuditLog::record(
                'Tambah Skema Tarif',
                'Keuangan & Tarif',
                $tarif->nama_tarif,
                'Menetapkan tarif Rp ' . number_format((float) $tarif->harga_per_kwh, 0, ',', '.') . '/kWh',
                'success'
            );
        }

        $this->notifyAdmins(
            'Skema Tarif Ditambahkan',
            "Tarif {$tarif->nama_tarif} (Rp " . number_format((float) $tarif->harga_per_kwh, 0, ',', '.') . '/kWh) berhasil disimpan.',
            'success',
            url('/admin/finance')
        );

        return back()->with('success', "Skema tarif {$tarif->nama_tarif} berhasil disimpan.");
    }

    public function updateTarif(Request $request, $id)
    {
        $tarif = Tarif::findOrFail($id);

        $statusInput = $request->input('status_tarif');
        $isActive = $statusInput !== null
            ? ($statusInput === 'Aktif')
            : ($request->has('is_active') ? (bool) $request->is_active : (bool) ($tarif->is_active ?? true));

        $request->merge([
            'nama_tarif'    => $request->input('nama_tarif', $request->input('nama_skema', $tarif->nama_tarif)),
            'kategori_daya' => $request->input('kategori_daya', $tarif->kategori_daya ?? 'CCS2 / AC'),
            'keterangan'    => $request->input('keterangan', $request->input('cakupan', $tarif->keterangan)),
            'is_active'     => $isActive,
        ]);

        $validated = $request->validate([
            'nama_tarif'    => 'required|string|max:120',
            'kategori_daya' => 'required|string|max:100',
            'harga_per_kwh' => 'required|numeric|min:100',
            'biaya_admin'   => 'nullable|numeric|min:0',
            'biaya_parkir'  => 'nullable|numeric|min:0',
            'is_active'     => 'nullable|boolean',
            'keterangan'    => 'nullable|string|max:255',
        ]);

        $oldPrice = (float) $tarif->harga_per_kwh;

        $tarif->update([
            'nama_tarif'    => $validated['nama_tarif'],
            'kategori_daya' => $validated['kategori_daya'],
            'harga_per_kwh' => $validated['harga_per_kwh'],
            'biaya_admin'   => $validated['biaya_admin'] ?? 0,
            'biaya_parkir'  => $validated['biaya_parkir'] ?? 0,
            'is_active'     => (bool) ($validated['is_active'] ?? true),
            'keterangan'    => $validated['keterangan'] ?? $tarif->keterangan,
        ]);

        if (method_exists(Charger::class, 'syncAllToKonektors')) {
            Charger::syncAllToKonektors();
        }

        if (class_exists(AuditLog::class)) {
            AuditLog::record(
                'Perubahan Tarif Energi',
                'Keuangan & Tarif',
                $tarif->nama_tarif,
                'Harga/kWh diubah dari Rp ' . number_format($oldPrice, 0, ',', '.') . ' menjadi Rp ' . number_format((float) $tarif->harga_per_kwh, 0, ',', '.'),
                'warning'
            );
        }

        $this->notifyAdmins(
            'Tarif Energi Diperbarui',
            "Tarif {$tarif->nama_tarif} diubah dari Rp " . number_format($oldPrice, 0, ',', '.') . ' menjadi Rp ' . number_format((float) $tarif->harga_per_kwh, 0, ',', '.') . '/kWh.',
            'warning',
            url('/admin/finance')
        );

        return back()->with('success', "Tarif {$tarif->nama_tarif} berhasil diperbarui.");
    }

    public function verifyTransaksi($id)
    {
        $transaksi = Transaksi::findOrFail($id);
        $transaksi->status_pembayaran = 'Berhasil';
        if (Schema::hasColumn($transaksi->getTable(), 'verified_by')) {
            $transaksi->verified_by = Auth::id();
        }
        if (Schema::hasColumn($transaksi->getTable(), 'verified_at')) {
            $transaksi->verified_at = now();
        }
        $transaksi->save();

        if (class_exists(AuditLog::class)) {
            AuditLog::record(
                'Verifikasi Pembayaran Manual',
                'Keuangan & Tarif',
                $transaksi->kode_transaksi,
                'Transaksi senilai Rp ' . number_format((float) ($transaksi->total_bayar ?? $transaksi->total_tagihan ?? 0), 0, ',', '.') . ' diverifikasi Berhasil',
                'success'
            );
        }

        $this->notifyAdmins(
            'Transaksi Diverifikasi',
            "Pembayaran {$transaksi->kode_transaksi} senilai Rp " . number_format((float) ($transaksi->total_bayar ?? $transaksi->total_tagihan ?? 0), 0, ',', '.') . ' ditandai Berhasil.',
            'success',
            url('/admin/finance')
        );

        return back()->with('success', "Transaksi {$transaksi->kode_transaksi} berhasil diverifikasi.");
    }
}