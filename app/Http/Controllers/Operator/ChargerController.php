<?php

namespace App\Http\Controllers\Operator;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Charger;
use App\Models\LogGangguan;
use App\Models\NotificationLog;
use App\Models\Stasiun;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ChargerController extends Controller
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

    private function isHealthyCondition(?string $kondisi): bool
    {
        $norm = strtolower(trim((string) $kondisi));
        return $norm === '' || in_array($norm, ['sehat', 'normal', 'baik'], true);
    }

    /**
     * Membaca opsi ENUM valid pada kolom `status_perbaikan` di tabel `log_gangguan`
     * agar tidak terjadi error SQLSTATE[01000] Data truncated.
     */
    private function resolveRepairStatus(bool $isCompleted = false): string
    {
        try {
            $cols = DB::select("SHOW COLUMNS FROM log_gangguan WHERE Field = 'status_perbaikan'");
            if (!empty($cols) && preg_match("/^enum\((.*)\)$/i", $cols[0]->Type, $matches)) {
                preg_match_all("/'([^']*)'/", $matches[1], $enumMatches);
                $options = $enumMatches[1] ?? [];

                if (!empty($options)) {
                    $targets = $isCompleted
                        ? ['selesai', 'completed', 'done']
                        : ['diproses', 'ditangani', 'proses', 'dilaporkan'];

                    foreach ($targets as $kw) {
                        foreach ($options as $opt) {
                            if (str_contains(strtolower($opt), $kw)) {
                                return $opt;
                            }
                        }
                    }

                    return $isCompleted ? end($options) : $options[0];
                }
            }
        } catch (\Throwable $e) {
            // Fallback ke nilai bawaan schema
        }

        return $isCompleted ? 'Selesai' : 'Dilaporkan';
    }

    /**
     * Menentukan prefix kode perangkat seragam berdasarkan stasiun (misal: CHG-TUGU-)
     */
    private function buildStationPrefix(Stasiun $stasiun): string
    {
        $existingCodes = Charger::where('id_stasiun', $stasiun->id_stasiun)
            ->pluck('kode_perangkat')
            ->filter();

        foreach ($existingCodes as $code) {
            if (preg_match('/^CHG-([A-Z]{2,})-\d+$/i', trim((string) $code), $m)) {
                return 'CHG-' . strtoupper($m[1]) . '-';
            }
        }

        $nama = trim((string) $stasiun->nama_stasiun);
        if (preg_match('/\(([^)]+)\)/', $nama, $m)) {
            $slug = preg_replace('/[^A-Z0-9]/', '', strtoupper($m[1]));
            if ($slug !== '') {
                return 'CHG-' . $slug . '-';
            }
        }

        $words = preg_split('/\s+/', preg_replace('/[^A-Za-z0-9\s]/', '', $nama));
        $words = array_values(array_filter($words, fn ($w) => !in_array(strtoupper($w), ['SPKLU', 'PLN', 'UP3', 'STASIUN', 'EV'], true)));
        $lastWord = !empty($words) ? strtoupper(end($words)) : '';

        if ($lastWord !== '') {
            return 'CHG-' . $lastWord . '-';
        }

        return 'CHG-' . str_pad((string) $stasiun->id_stasiun, 2, '0', STR_PAD_LEFT) . '-';
    }

    /**
     * Menyeragamkan nama unit perangkat dalam 1 stasiun agar identik (CHG-TUGU-01, CHG-TUGU-02, dst.)
     */
    private function normalizeStationUnitCodes(?Stasiun $stasiun): void
    {
        if (!$stasiun) {
            return;
        }

        $chargers = Charger::where('id_stasiun', $stasiun->id_stasiun)
            ->orderBy('id_charger')
            ->get();

        if ($chargers->isEmpty()) {
            return;
        }

        $prefix = $this->buildStationPrefix($stasiun);
        $needsNormalization = false;
        $seen = [];

        foreach ($chargers as $c) {
            $code = strtoupper(trim((string) $c->kode_perangkat));
            if (!str_starts_with($code, $prefix) || isset($seen[$code])) {
                $needsNormalization = true;
                break;
            }
            $seen[$code] = true;
        }

        if (!$needsNormalization) {
            return;
        }

        $counter = 1;
        foreach ($chargers as $c) {
            $newCode = $prefix . str_pad((string) $counter, 2, '0', STR_PAD_LEFT);
            if ($c->kode_perangkat !== $newCode) {
                $c->kode_perangkat = $newCode;
                $c->save();
                if (method_exists($c, 'syncToKonektor')) {
                    $c->syncToKonektor();
                }
            }
            $counter++;
        }
    }

    /**
     * Sinkronisasi otomatis unit yang kondisinya 'Gangguan' agar langsung tercatat di Log Gangguan
     */
    private function syncFaultyUnitsToLogs(?Stasiun $stasiun): void
    {
        if (!$stasiun) {
            return;
        }

        $chargers = Charger::where('id_stasiun', $stasiun->id_stasiun)->get();

        foreach ($chargers as $c) {
            if (in_array($c->status, ['Terpakai', 'Digunakan'], true)) {
                continue;
            }

            if (!$this->isHealthyCondition($c->kondisi)) {
                if ($c->status !== 'Dalam Perbaikan') {
                    $c->status = 'Dalam Perbaikan';
                    $c->save();
                    if (method_exists($c, 'syncToKonektor')) {
                        $c->syncToKonektor();
                    }
                }

                $hasOpenLog = LogGangguan::where('id_charger', $c->id_charger)
                    ->where('status_perbaikan', '!=', 'Selesai')
                    ->exists();

                if (!$hasOpenLog) {
                    $waktuMulai = $c->updated_at ? Carbon::parse($c->updated_at) : now();
                    $rawNote = trim((string) preg_replace('/^Maintenance sejak .*? WIB\s*—\s*/i', '', (string) $c->catatan_teknis));
                    $keluhan = $rawNote !== '' ? $rawNote : "Gangguan teknis unit ({$c->kondisi})";
                    $this->createMaintenanceLog($c, $keluhan, $waktuMulai);
                }
            }
        }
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

    private function createMaintenanceLog(Charger $charger, string $keluhan, Carbon $waktuMulai): void
    {
        $activeStatus = $this->resolveRepairStatus(false);

        $existingOpen = LogGangguan::where('id_charger', $charger->id_charger)
            ->where('status_perbaikan', '!=', 'Selesai')
            ->first();

        $jamMulaiLabel = $waktuMulai->format('d M Y, H:i') . ' WIB';
        $deskripsiLengkap = "{$keluhan} • Mulai maintenance: {$jamMulaiLabel}";

        if ($existingOpen) {
            $existingOpen->deskripsi_gangguan = $deskripsiLengkap;
            if (Schema::hasColumn('log_gangguan', 'tindakan_perbaikan')) {
                $existingOpen->tindakan_perbaikan = "Sedang dalam penanganan teknis sejak {$waktuMulai->format('H:i')} WIB";
            }
            $existingOpen->status_perbaikan = $activeStatus;
            $existingOpen->save();
            return;
        }

        $payload = [
            'id_charger'         => $charger->id_charger,
            'id_stasiun'         => $charger->id_stasiun,
            'dilaporkan_oleh'    => Auth::id(),
            'deskripsi_gangguan' => $deskripsiLengkap,
            'status_perbaikan'   => $activeStatus,
        ];

        if (Schema::hasColumn('log_gangguan', 'tindakan_perbaikan')) {
            $payload['tindakan_perbaikan'] = "Sedang dalam penanganan teknis sejak {$waktuMulai->format('H:i')} WIB";
        }
        if (Schema::hasColumn('log_gangguan', 'waktu_mulai')) {
            $payload['waktu_mulai'] = $waktuMulai;
        }

        $log = LogGangguan::create($payload);
        $log->created_at = $waktuMulai;
        $log->updated_at = $waktuMulai;
        $log->save();
    }

    private function closeMaintenanceLogs(Charger $charger, Carbon $waktuSelesai): void
    {
        $doneStatus = $this->resolveRepairStatus(true);

        $openLogs = LogGangguan::where('id_charger', $charger->id_charger)
            ->where('status_perbaikan', '!=', 'Selesai')
            ->get();

        foreach ($openLogs as $log) {
            $mulai = $log->created_at ? Carbon::parse($log->created_at) : $waktuSelesai;
            $durasiText = $this->formatDurationText($mulai, $waktuSelesai);

            $rawDesc = (string) $log->deskripsi_gangguan;
            $cleanDesc = trim((string) preg_replace('/\s*•\s*Mulai maintenance:.*$/i', '', $rawDesc));
            if ($cleanDesc === '' || strcasecmp($cleanDesc, 'Sedang dalam perbaikan') === 0) {
                $cleanDesc = 'Pemeliharaan & pengecekan teknis unit';
            }

            $tindakanText = "Selesai diperbaiki pada {$waktuSelesai->format('d M Y, H:i')} WIB (Durasi: {$durasiText})";
            $log->deskripsi_gangguan = "{$cleanDesc} — Mulai {$mulai->format('H:i')} WIB, Selesai {$waktuSelesai->format('d M Y, H:i')} WIB ({$durasiText})";

            if (Schema::hasColumn('log_gangguan', 'tindakan_perbaikan')) {
                $log->tindakan_perbaikan = $tindakanText;
            }
            if (Schema::hasColumn('log_gangguan', 'waktu_selesai')) {
                $log->waktu_selesai = $waktuSelesai;
            }

            $log->status_perbaikan = $doneStatus;
            $log->updated_at = $waktuSelesai;
            $log->save();
        }
    }

    public function index(Request $request)
    {
        $stasiun = $this->resolveStation();
        $this->normalizeStationUnitCodes($stasiun);
        $this->syncFaultyUnitsToLogs($stasiun);

        $stasiunId = $stasiun->id_stasiun ?? 0;

        $allStationChargers = Charger::where('id_stasiun', $stasiunId)->get();
        $connectorTypes = $allStationChargers->pluck('tipe_konektor')->filter()->unique()->values();

        $query = Charger::where('id_stasiun', $stasiunId)->orderBy('id_charger');

        if ($request->filled('search')) {
            $kw = $request->search;
            $query->where(function ($q) use ($kw) {
                $q->where('kode_perangkat', 'like', "%{$kw}%")
                  ->orWhere('tipe_konektor', 'like', "%{$kw}%");
            });
        }

        if ($request->filled('konektor')) {
            $query->where('tipe_konektor', $request->konektor);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $chargers = $query->get();

        $repairLogs = DB::table('log_gangguan')
            ->join('charger', 'log_gangguan.id_charger', '=', 'charger.id_charger')
            ->where('charger.id_stasiun', $stasiunId)
            ->select(
                'log_gangguan.*',
                'charger.kode_perangkat'
            )
            ->orderByDesc('log_gangguan.created_at')
            ->limit(15)
            ->get()
            ->map(function ($log) {
                $mulai = $log->created_at ? Carbon::parse($log->created_at) : null;
                $selesai = !empty($log->waktu_selesai) ? Carbon::parse($log->waktu_selesai) : null;

                if ($log->status_perbaikan === 'Selesai' && stripos((string) $log->deskripsi_gangguan, 'Sedang dalam perbaikan') !== false) {
                    $waktuSelesaiStr = $selesai
                        ? $selesai->format('d M Y, H:i') . ' WIB'
                        : ($mulai ? $mulai->format('d M Y, H:i') . ' WIB' : '-');
                    $log->deskripsi_gangguan = "Pemeliharaan unit selesai pada {$waktuSelesaiStr}";
                }

                $log->waktu_mulai_label   = $mulai ? $mulai->format('d M Y • H:i') . ' WIB' : '-';
                $log->waktu_selesai_label = $selesai ? $selesai->format('d M Y • H:i') . ' WIB' : 'Masih Berlangsung';
                return $log;
            });

        return view('operator.chargers', compact(
            'stasiun',
            'chargers',
            'connectorTypes',
            'repairLogs'
        ));
    }

    public function store(Request $request)
    {
        $stasiun = $this->resolveStation();
        if (!$stasiun) {
            return back()->with('error', 'Akun operator belum ditugaskan ke stasiun SPKLU.');
        }

        $validated = $request->validate([
            'kode_perangkat' => 'required|string|max:50',
            'daya_kw'        => 'required|integer|min:1|max:1000',
            'tipe_konektor'  => 'required|string|max:100',
            'tarif_per_kwh'  => 'nullable|numeric|min:0',
            'status'         => 'required|in:Tersedia,Dalam Perbaikan',
            'kondisi'        => 'nullable|string|max:50',
            'catatan_teknis' => 'nullable|string|max:255',
        ]);

        $prefix = $this->buildStationPrefix($stasiun);
        $rawCode = strtoupper(trim($validated['kode_perangkat']));

        if (!str_starts_with($rawCode, $prefix)) {
            $nextNumber = Charger::where('id_stasiun', $stasiun->id_stasiun)->count() + 1;
            $rawCode = $prefix . str_pad((string) $nextNumber, 2, '0', STR_PAD_LEFT);
        }

        $now = now();
        $kondisiInput = trim((string) ($validated['kondisi'] ?? 'Sehat'));
        $isFaulty = $validated['status'] === 'Dalam Perbaikan' || !$this->isHealthyCondition($kondisiInput);
        $alasan = trim((string) ($validated['catatan_teknis'] ?? 'Unit ditambahkan dalam status perawatan.'));

        $charger = Charger::create([
            'id_stasiun'     => $stasiun->id_stasiun,
            'kode_perangkat' => $rawCode,
            'tipe_konektor'  => trim($validated['tipe_konektor']),
            'daya_kw'        => (int) $validated['daya_kw'],
            'tarif_per_kwh'  => $validated['tarif_per_kwh'] ?? null,
            'status'         => $isFaulty ? 'Dalam Perbaikan' : 'Tersedia',
            'kondisi'        => $isFaulty ? ($this->isHealthyCondition($kondisiInput) ? 'Perlu Pengecekan' : $kondisiInput) : 'Sehat',
            'catatan_teknis' => $isFaulty
                ? "Maintenance sejak {$now->format('d M Y, H:i')} WIB — {$alasan}"
                : ($validated['catatan_teknis'] ?? null),
        ]);

        if (method_exists($charger, 'syncToKonektor')) {
            $charger->syncToKonektor();
        }

        if ($isFaulty) {
            $this->createMaintenanceLog($charger, $alasan, $now);
        }

        AuditLog::record(
            'Tambah Unit Charger',
            'Manajemen Charger',
            $charger->kode_perangkat,
            "Menambahkan {$charger->tipe_konektor} ({$charger->daya_kw} kW) di {$stasiun->nama_stasiun}",
            'success'
        );

        $this->notifyOperators(
            $stasiun->id_stasiun,
            'Unit Charger Ditambahkan',
            "Unit {$charger->kode_perangkat} ({$charger->tipe_konektor}, {$charger->daya_kw} kW) ditambahkan di {$stasiun->nama_stasiun}.",
            $isFaulty ? 'warning' : 'success',
            url('/operator/chargers')
        );

        return back()->with('success', "Unit charger {$charger->kode_perangkat} berhasil ditambahkan.");
    }

    public function update(Request $request, $id)
    {
        $stasiun = $this->resolveStation();
        $charger = Charger::where('id_charger', $id)
            ->when($stasiun, fn ($q) => $q->where('id_stasiun', $stasiun->id_stasiun))
            ->firstOrFail();

        if (in_array($charger->status, ['Terpakai', 'Digunakan'], true)) {
            return back()->with('error', 'Spesifikasi unit tidak dapat diubah selama sesi pengisian aktif.');
        }

        $validated = $request->validate([
            'kode_perangkat' => 'required|string|max:50',
            'daya_kw'        => 'required|integer|min:1|max:1000',
            'tipe_konektor'  => 'required|string|max:100',
            'tarif_per_kwh'  => 'nullable|numeric|min:0',
            'kondisi'        => 'nullable|string|max:50',
            'catatan_teknis' => 'nullable|string|max:255',
        ]);

        $now = now();
        $kondisiBaru = trim((string) ($validated['kondisi'] ?? $charger->kondisi));
        $isGangguan = !$this->isHealthyCondition($kondisiBaru);
        $catatanInput = trim((string) ($validated['catatan_teknis'] ?? ''));

        $charger->kode_perangkat = strtoupper(trim($validated['kode_perangkat']));
        $charger->daya_kw        = (int) $validated['daya_kw'];
        $charger->tipe_konektor  = trim($validated['tipe_konektor']);
        $charger->tarif_per_kwh  = $validated['tarif_per_kwh'] ?? null;

        if ($isGangguan) {
            $cleanAlasan = trim((string) preg_replace('/^Maintenance sejak .*? WIB\s*—\s*/i', '', $catatanInput));
            $alasan = $cleanAlasan !== ''
                ? $cleanAlasan
                : "Gangguan teknis terdeteksi ({$kondisiBaru}) melalui Edit Spesifikasi.";

            $charger->status         = 'Dalam Perbaikan';
            $charger->kondisi        = $kondisiBaru;
            $charger->catatan_teknis = "Maintenance sejak {$now->format('d M Y, H:i')} WIB — {$alasan}";
            $charger->save();

            $this->createMaintenanceLog($charger, $alasan, $now);

            if (method_exists($charger, 'syncToKonektor')) {
                $charger->syncToKonektor();
            }

            AuditLog::record(
                'Laporan Gangguan Unit Charger',
                'Manajemen Charger',
                $charger->kode_perangkat,
                "Kondisi diubah menjadi {$kondisiBaru} pada {$now->format('d M Y, H:i')} WIB ({$alasan})",
                'warning'
            );

            $this->notifyOperators(
                $charger->id_stasiun,
                'Gangguan Unit Charger',
                "Unit {$charger->kode_perangkat} ditandai {$kondisiBaru} ({$alasan}).",
                'warning',
                url('/operator/chargers')
            );

            return back()->with('success', "Unit {$charger->kode_perangkat} ditandai {$kondisiBaru} pada {$now->format('H:i')} WIB dan tercatat di Log Gangguan.");
        }

        $wasInRepair = $charger->status === 'Dalam Perbaikan'
            || !$this->isHealthyCondition($charger->kondisi)
            || LogGangguan::where('id_charger', $charger->id_charger)->where('status_perbaikan', '!=', 'Selesai')->exists();

        $charger->kondisi = 'Sehat';

        if ($wasInRepair) {
            $charger->status         = 'Tersedia';
            $charger->catatan_teknis = $catatanInput !== ''
                ? $catatanInput
                : "Terakhir diperbaiki & aktif kembali pada {$now->format('d M Y, H:i')} WIB";
            $charger->save();

            $this->closeMaintenanceLogs($charger, $now);
        } else {
            $charger->catatan_teknis = $catatanInput !== '' ? $catatanInput : null;
            $charger->save();
        }

        if (method_exists($charger, 'syncToKonektor')) {
            $charger->syncToKonektor();
        }

        AuditLog::record(
            'Update Spesifikasi Charger',
            'Manajemen Charger',
            $charger->kode_perangkat,
            "Memperbarui konektor {$charger->tipe_konektor} ({$charger->daya_kw} kW) — Kondisi: {$charger->kondisi}",
            'info'
        );

        $this->notifyOperators(
            $charger->id_stasiun,
            'Spesifikasi Charger Diperbarui',
            "Unit {$charger->kode_perangkat} diperbarui ({$charger->tipe_konektor}, {$charger->daya_kw} kW • Kondisi: {$charger->kondisi}).",
            $wasInRepair ? 'success' : 'info',
            url('/operator/chargers')
        );

        return back()->with('success', "Spesifikasi unit {$charger->kode_perangkat} berhasil diperbarui.");
    }

    public function destroy($id)
    {
        $stasiun = $this->resolveStation();
        $charger = Charger::where('id_charger', $id)
            ->when($stasiun, fn ($q) => $q->where('id_stasiun', $stasiun->id_stasiun))
            ->firstOrFail();

        if (in_array($charger->status, ['Terpakai', 'Digunakan'], true)) {
            return back()->with('error', 'Unit sedang digunakan dan tidak dapat dihapus.');
        }

        $kode = $charger->kode_perangkat;
        $stasiunId = $charger->id_stasiun ?? ($stasiun->id_stasiun ?? null);
        if (method_exists($charger, 'removeFromKonektor')) {
            $charger->removeFromKonektor();
        }
        $charger->delete();

        AuditLog::record(
            'Hapus Unit Charger',
            'Manajemen Charger',
            $kode,
            "Unit charger {$kode} dihapus dari inventaris stasiun",
            'danger'
        );

        $this->notifyOperators(
            $stasiunId,
            'Unit Charger Dihapus',
            "Unit charger {$kode} dihapus dari inventaris stasiun.",
            'danger',
            url('/operator/chargers')
        );

        return back()->with('success', "Unit charger {$kode} berhasil dihapus.");
    }

    public function updateStatus(Request $request, $id)
    {
        $stasiun = $this->resolveStation();
        $charger = Charger::where('id_charger', $id)
            ->when($stasiun, fn ($q) => $q->where('id_stasiun', $stasiun->id_stasiun))
            ->firstOrFail();

        if (in_array($charger->status, ['Terpakai', 'Digunakan'], true)) {
            return back()->with('error', 'Unit sedang aktif digunakan pengemudi dan terkunci.');
        }

        $request->validate([
            'status'         => 'required|in:Tersedia,Dalam Perbaikan',
            'kondisi'        => 'nullable|string|max:50',
            'catatan_teknis' => 'nullable|string|max:255',
        ]);

        $newStatus = $request->status;
        $now = now();

        if ($newStatus === 'Dalam Perbaikan') {
            $alasan = trim((string) ($request->input('catatan_teknis') ?: 'Pengecekan rutin & perawatan teknis unit.'));
            $charger->status         = 'Dalam Perbaikan';
            $charger->kondisi        = $request->input('kondisi', 'Perlu Pengecekan');
            $charger->catatan_teknis = "Maintenance sejak {$now->format('d M Y, H:i')} WIB — {$alasan}";
            $charger->save();

            $this->createMaintenanceLog($charger, $alasan, $now);

            AuditLog::record(
                'Mulai Maintenance Charger',
                'Manajemen Charger',
                $charger->kode_perangkat,
                "Unit masuk mode maintenance pada {$now->format('d M Y, H:i')} WIB ({$alasan})",
                'warning'
            );

            $this->notifyOperators(
                $charger->id_stasiun,
                'Mode Maintenance Aktif',
                "Unit {$charger->kode_perangkat} masuk maintenance pada {$now->format('H:i')} WIB ({$alasan}).",
                'warning',
                url('/operator/chargers')
            );

            if (method_exists($charger, 'syncToKonektor')) {
                $charger->syncToKonektor();
            }

            return back()->with('success', "Unit {$charger->kode_perangkat} masuk mode Maintenance pada pukul {$now->format('H:i')} WIB.");
        }

        $charger->status         = 'Tersedia';
        $charger->kondisi        = 'Sehat';
        $charger->catatan_teknis = "Terakhir diperbaiki & aktif kembali pada {$now->format('d M Y, H:i')} WIB";
        $charger->save();

        $this->closeMaintenanceLogs($charger, $now);

        if (method_exists($charger, 'syncToKonektor')) {
            $charger->syncToKonektor();
        }

        AuditLog::record(
            'Selesai Maintenance Charger',
            'Manajemen Charger',
            $charger->kode_perangkat,
            "Perbaikan selesai dan unit aktif kembali pada {$now->format('d M Y, H:i')} WIB",
            'success'
        );

        $this->notifyOperators(
            $charger->id_stasiun,
            'Maintenance Selesai',
            "Perbaikan {$charger->kode_perangkat} selesai pada {$now->format('H:i')} WIB dan unit kini Tersedia.",
            'success',
            url('/operator/chargers')
        );

        return back()->with('success', "Perbaikan {$charger->kode_perangkat} selesai pada pukul {$now->format('H:i')} WIB. Unit kini Tersedia.");
    }
}