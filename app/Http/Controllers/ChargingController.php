<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Charger;
use App\Models\ChargingSession;
use App\Models\NotificationLog;
use App\Models\Stasiun;
use App\Models\Tarif;
use App\Models\Transaksi;
use App\Models\Wallet;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;

class ChargingController extends Controller
{
    // Helper mengambil ID sesi pengisian secara aman
    private function getSessionId($session)
    {
        return $session->id_sesi ?? $session->id_session ?? $session->id ?? $session->getKey();
    }

    // Helper normalisasi nama tipe konektor agar akurat saat dibandingkan
    private function normalizeConnector(?string $raw): string
    {
        if (!$raw) {
            return '';
        }
        $withoutParen = preg_replace('/\([^)]*\)/', '', $raw);
        $clean = preg_replace('/[^a-z0-9]/', '', strtolower($withoutParen));
        if ($clean === 'ccscombo2') {
            $clean = 'ccs2';
        }
        return $clean;
    }

    // Helper memilih nilai ENUM yang valid jika kolom di database bertipe ENUM
    private function pickEnumOption(string $colType, array $preferredKeywords): ?string
    {
        if (!preg_match("/^enum\((.*)\)$/i", $colType, $matches)) {
            return null;
        }

        preg_match_all("/'([^']*)'/", $matches[1], $enumMatches);
        $options = $enumMatches[1] ?? [];

        if (empty($options)) {
            return null;
        }

        foreach ($preferredKeywords as $kw) {
            foreach ($options as $opt) {
                if (str_contains(strtolower($opt), strtolower($kw))) {
                    return $opt;
                }
            }
        }

        return $options[0];
    }

    /**
     * Mencocokkan unit Charger asli di tabel `charger` milik Stasiun yang dipilih Pengemudi
     * agar data sesi & pendapatan langsung masuk ke Dashboard Operator stasiun tersebut.
     */
    private function resolveTargetCharger($requestedChargerId, ?string $stasiunNama, ?string $tipeKonektor): ?Charger
    {
        $stasiun = null;
        if (!empty($stasiunNama) && $stasiunNama !== 'SPKLU EVChargeHub') {
            $stasiun = Stasiun::where('nama_stasiun', $stasiunNama)->first()
                ?? Stasiun::where('nama_stasiun', 'like', '%' . trim($stasiunNama) . '%')->first();
        }

        $targetNorm = $this->normalizeConnector($tipeKonektor);

        if ($stasiun) {
            $stationChargers = Charger::where('id_stasiun', $stasiun->id_stasiun)
                ->orderBy('id_charger')
                ->get();

            if ($stationChargers->isNotEmpty()) {
                // 1. Jika id_charger memang milik stasiun ini dan tersedia
                if ($requestedChargerId) {
                    $exact = $stationChargers->firstWhere('id_charger', (int) $requestedChargerId);
                    if ($exact && $exact->status === 'Tersedia') {
                        return $exact;
                    }
                }

                // 2. Cari unit 'Tersedia' di stasiun ini dengan konektor yang cocok
                if ($targetNorm !== '') {
                    $matchedAvailable = $stationChargers->first(function (Charger $c) use ($targetNorm) {
                        if ($c->status !== 'Tersedia') {
                            return false;
                        }
                        $cNorm = $this->normalizeConnector($c->tipe_konektor);
                        return $cNorm === $targetNorm
                            || str_contains($cNorm, $targetNorm)
                            || str_contains($targetNorm, $cNorm);
                    });

                    if ($matchedAvailable) {
                        return $matchedAvailable;
                    }
                }

                // 3. Fallback ke unit manapun yang 'Tersedia' di stasiun ini
                $anyAvailable = $stationChargers->firstWhere('status', 'Tersedia');
                if ($anyAvailable) {
                    return $anyAvailable;
                }

                // 4. Jika semua sedang dipakai/perbaikan, kembalikan unit yang cocok konektornya untuk validasi status
                if ($targetNorm !== '') {
                    $matchedAny = $stationChargers->first(function (Charger $c) use ($targetNorm) {
                        $cNorm = $this->normalizeConnector($c->tipe_konektor);
                        return $cNorm === $targetNorm
                            || str_contains($cNorm, $targetNorm)
                            || str_contains($targetNorm, $cNorm);
                    });
                    if ($matchedAny) {
                        return $matchedAny;
                    }
                }

                return $stationChargers->first();
            }
        }

        // Fallback jika nama stasiun tidak dikirim di query string
        if ($requestedChargerId) {
            $byId = Charger::find((int) $requestedChargerId);
            if ($byId) {
                return $byId;
            }
        }

        return Charger::where('status', 'Tersedia')->first() ?? Charger::first();
    }

    // Mengambil tarif aktif dari database (sinkron dengan pengaturan Admin Finance & Charger)
    private function resolveEffectiveTariff(?Charger $charger, float $fallbackTarif = 2467): float
    {
        if ($charger && !empty($charger->tarif_per_kwh) && (float) $charger->tarif_per_kwh > 0) {
            return (float) $charger->tarif_per_kwh;
        }

        if (Schema::hasTable('tarifs') || Schema::hasTable('tarif')) {
            try {
                $activeTarifs = Tarif::where('is_active', true)->get();
                if ($activeTarifs->isNotEmpty()) {
                    $daya = (int) ($charger->daya_kw ?? 50);
                    $kategori = $daya >= 100 ? 'Ultra Fast' : ($daya >= 40 ? 'Fast' : 'Reguler');

                    $matched = $activeTarifs->first(fn ($t) => str_contains(strtolower((string) $t->kategori_daya), strtolower($kategori)))
                        ?? $activeTarifs->first();

                    if ($matched && (float) $matched->harga_per_kwh > 0) {
                        return (float) $matched->harga_per_kwh;
                    }
                }
            } catch (\Throwable $e) {
                // Gunakan fallback tarif jika tabel tarif belum dimigrasi
            }
        }

        return $fallbackTarif > 0 ? $fallbackTarif : 2467;
    }

    // Helper mengambil detail Stasiun & Konektor dari database berdasarkan id_charger
    private function resolveChargerDetails($idCharger): array
    {
        $result = [
            'stasiun_nama'  => 'SPKLU EVChargeHub',
            'alamat'        => '-',
            'tipe_konektor' => 'CCS2',
        ];

        $charger = Charger::with('stasiun')->find($idCharger);
        if (!$charger) {
            return $result;
        }

        $konektor = $charger->tipe_konektor ?: 'CCS2';
        $daya     = $charger->daya_kw ?? null;
        $result['tipe_konektor'] = $daya ? "{$konektor} ({$daya} kW)" : $konektor;

        if ($charger->stasiun) {
            $result['stasiun_nama'] = $charger->stasiun->nama_stasiun ?? $result['stasiun_nama'];
            $result['alamat']       = $charger->stasiun->alamat ?? '-';
        }

        return $result;
    }

    // Helper mencatat riwayat transaksi dompet saat pembayaran sesi selesai
    private function recordWalletTransaction($walletId, $userId, string $kind, float $amount, string $description): void
    {
        if (!Schema::hasTable('wallet_transactions')) {
            return;
        }

        $columnsInfo = DB::select("SHOW COLUMNS FROM wallet_transactions");
        $colMap = [];
        foreach ($columnsInfo as $col) {
            $colMap[$col->Field] = $col;
        }

        $data = [];

        if (isset($colMap['wallet_id'])) {
            $data['wallet_id'] = $walletId;
        }
        if (isset($colMap['user_id'])) {
            $data['user_id'] = $userId;
        }
        if (isset($colMap['amount'])) {
            $data['amount'] = $amount;
        }
        if (isset($colMap['nominal'])) {
            $data['nominal'] = $amount;
        }

        foreach (['transaction_type', 'type', 'jenis', 'jenis_transaksi'] as $typeCol) {
            if (isset($colMap[$typeCol])) {
                $enumVal = $this->pickEnumOption(
                    $colMap[$typeCol]->Type,
                    $kind === 'topup'
                        ? ['credit', 'topup', 'in', 'masuk']
                        : ['debit', 'out', 'keluar', 'charging', 'payment']
                );
                $data[$typeCol] = $enumVal ?? ($kind === 'topup' ? 'credit' : 'debit');
            }
        }

        if (isset($colMap['payment_method'])) {
            $enumVal = $this->pickEnumOption($colMap['payment_method']->Type, ['wallet', 'dompet', 'saldo']);
            $data['payment_method'] = $enumVal ?? 'Dompet EV';
        }
        if (isset($colMap['metode_pembayaran'])) {
            $data['metode_pembayaran'] = 'Dompet EV';
        }
        if (isset($colMap['description'])) {
            $data['description'] = $description;
        }
        if (isset($colMap['keterangan'])) {
            $data['keterangan'] = $description;
        }
        if (isset($colMap['status'])) {
            $enumVal = $this->pickEnumOption($colMap['status']->Type, ['success', 'berhasil', 'completed', 'paid', 'selesai']);
            $data['status'] = $enumVal ?? 'Berhasil';
        }

        $uniqueRef = ($kind === 'topup' ? 'TOPUP-' : 'CHG-') . strtoupper(uniqid());
        foreach (['reference_number', 'reference_code', 'kode_transaksi', 'transaction_code', 'no_referensi'] as $refCol) {
            if (isset($colMap[$refCol])) {
                $data[$refCol] = $uniqueRef;
            }
        }

        if (isset($colMap['created_at'])) {
            $data['created_at'] = Carbon::now();
        }
        if (isset($colMap['updated_at'])) {
            $data['updated_at'] = Carbon::now();
        }

        foreach ($columnsInfo as $col) {
            $field = $col->Field;
            if (array_key_exists($field, $data)) {
                continue;
            }
            if ($col->Null === 'NO' && $col->Default === null && !str_contains(strtolower($col->Extra), 'auto_increment')) {
                $type = strtolower($col->Type);
                if (str_starts_with($type, 'enum(')) {
                    $data[$field] = $this->pickEnumOption($col->Type, []) ?? '';
                } elseif (preg_match('/(int|decimal|float|double|numeric)/', $type)) {
                    $data[$field] = 0;
                } elseif (preg_match('/(date|time)/', $type)) {
                    $data[$field] = Carbon::now();
                } elseif (($col->Key ?? '') === 'UNI') {
                    $data[$field] = 'REF-' . strtoupper(uniqid());
                } else {
                    $data[$field] = '-';
                }
            }
        }

        DB::table('wallet_transactions')->insert($data);
    }

    // 0. Proses Scan QR atau Input Manual Kode Unit Charger
    public function scanQr(Request $request)
    {
        $kode = trim((string) $request->query('kode_unit_qr', ''));

        if ($kode === '') {
            return back()->with('error', 'Silakan masukkan atau pindai kode QR unit charger.');
        }

        $chargerTable = (new Charger)->getTable();
        $cols = Schema::getColumnListing($chargerTable);

        // Deteksi otomatis kolom kode QR yang tersedia di tabel charger
        $codeColumns = array_values(array_intersect(
            ['kode_unit_qr', 'kode_perangkat', 'kode_qr', 'kode_charger'],
            $cols
        ));

        $charger = Charger::with('stasiun')
            ->where(function ($query) use ($kode, $codeColumns) {
                foreach ($codeColumns as $col) {
                    $query->orWhereRaw("LOWER({$col}) = ?", [strtolower($kode)]);
                }

                // Dukungan jika pengguna mengetik angka ID atau format QR-CHG-001
                $numericId = preg_replace('/[^0-9]/', '', $kode);
                if ($numericId !== '' && ctype_digit($numericId)) {
                    $query->orWhere('id_charger', (int) $numericId);
                }
            })
            ->first();

        if (!$charger) {
            return back()->with('error', "Unit charger dengan kode QR \"{$kode}\" tidak ditemukan.");
        }

        if ($charger->status !== 'Tersedia') {
            $pesanStatus = in_array($charger->status, ['Terpakai', 'Digunakan'], true)
                ? "Unit charger {$kode} sedang digunakan pengemudi lain."
                : "Unit charger {$kode} sedang tidak tersedia ({$charger->status}).";

            return back()->with('error', $pesanStatus);
        }

        $stasiunNama  = $charger->stasiun->nama_stasiun ?? 'SPKLU EVChargeHub';
        $tipeKonektor = $charger->daya_kw
            ? "{$charger->tipe_konektor} ({$charger->daya_kw} kW)"
            : ($charger->tipe_konektor ?: 'CCS2');
        $tarifPerKwh  = $this->resolveEffectiveTariff($charger, 2467);

        return redirect()->route('charging.confirm', [
            'id_charger' => $charger->id_charger,
            'stasiun'    => $stasiunNama,
            'konektor'   => $tipeKonektor,
            'tarif'      => $tarifPerKwh,
        ]);
    }

    // 1. Halaman Konfirmasi Target, Kendaraan Utama & Cek Saldo
    public function confirm(Request $request)
    {
        $rawStasiun   = $request->query('stasiun', 'SPKLU EVChargeHub');
        $rawKonektor  = $request->query('konektor', 'CCS2 (Fast)');
        $rawTarif     = (float) $request->query('tarif', 2467);
        $rawChargerId = $request->query('id_charger');

        $targetCharger = $this->resolveTargetCharger($rawChargerId, $rawStasiun, $rawKonektor);

        if ($targetCharger) {
            $targetCharger->loadMissing('stasiun');
            $idCharger    = $targetCharger->id_charger;
            $stasiunNama  = $targetCharger->stasiun->nama_stasiun ?? $rawStasiun;
            $tipeKonektor = $targetCharger->daya_kw
                ? "{$targetCharger->tipe_konektor} ({$targetCharger->daya_kw} kW)"
                : ($targetCharger->tipe_konektor ?: $rawKonektor);
            $tarifPerKwh  = $this->resolveEffectiveTariff($targetCharger, $rawTarif);
        } else {
            $idCharger    = (int) ($rawChargerId ?: 1);
            $stasiunNama  = $rawStasiun;
            $tipeKonektor = $rawKonektor;
            $tarifPerKwh  = $rawTarif > 0 ? $rawTarif : 2467;
        }

        $user    = Auth::user();
        $userIds = array_values(array_unique(array_filter([
            Auth::id(),
            $user->id_user ?? null,
            $user->id ?? null,
        ])));

        $wallet      = Wallet::whereIn('user_id', $userIds)->first();
        $userBalance = $wallet ? (float) $wallet->balance : 0;

        $vehicleTable = null;
        $candidateTables = ['kendaraans', 'kendaraan', 'vehicles', 'mobil'];

        if (class_exists(\App\Models\Kendaraan::class)) {
            array_unshift($candidateTables, (new \App\Models\Kendaraan)->getTable());
        } elseif (class_exists(\App\Models\Vehicle::class)) {
            array_unshift($candidateTables, (new \App\Models\Vehicle)->getTable());
        }

        foreach (array_unique($candidateTables) as $tbl) {
            if (Schema::hasTable($tbl)) {
                $vehicleTable = $tbl;
                break;
            }
        }

        $allVehicles = [];
        if ($vehicleTable) {
            $cols    = Schema::getColumnListing($vehicleTable);
            $userCol = null;

            foreach (['user_id', 'id_user', 'pengemudi_id', 'id_pengemudi'] as $candidateCol) {
                if (in_array($candidateCol, $cols)) {
                    $userCol = $candidateCol;
                    break;
                }
            }

            if ($userCol) {
                $query = DB::table($vehicleTable)->whereIn($userCol, $userIds);
                if (in_array('deleted_at', $cols)) {
                    $query->whereNull('deleted_at');
                }
                $rows = $query->get();

                foreach ($rows as $row) {
                    $arr = (array) $row;

                    $merk = $arr['merk']
                        ?? $arr['merek']
                        ?? $arr['merk_kendaraan']
                        ?? $arr['merk_mobil']
                        ?? $arr['brand']
                        ?? '';

                    $model = $arr['model']
                        ?? $arr['model_kendaraan']
                        ?? $arr['model_mobil']
                        ?? $arr['nama_kendaraan']
                        ?? $arr['nama_mobil']
                        ?? $arr['tipe_kendaraan']
                        ?? $arr['tipe_mobil']
                        ?? $arr['tipe']
                        ?? $arr['varian']
                        ?? $arr['nama']
                        ?? '';

                    $fullName = trim($merk . ' ' . $model);

                    if ($fullName === '') {
                        $nameParts = [];
                        foreach ($arr as $colKey => $colVal) {
                            if (
                                is_string($colVal) &&
                                trim($colVal) !== '' &&
                                preg_match('/(merk|merek|brand|model|nama|tipe|varian)/i', $colKey) &&
                                !preg_match('/(konektor|charger|port|plat|polisi|foto|gambar)/i', $colKey)
                            ) {
                                $nameParts[] = trim($colVal);
                            }
                        }
                        $fullName = implode(' ', array_unique($nameParts));
                    }

                    if ($fullName === '') {
                        $fullName = 'Kendaraan Listrik #' . ($arr['id_kendaraan'] ?? $arr['id'] ?? 1);
                    }

                    $plat = $arr['plat_nomor']
                        ?? $arr['nomor_plat']
                        ?? $arr['no_plat']
                        ?? $arr['nomor_polisi']
                        ?? $arr['no_polisi']
                        ?? $arr['nopol']
                        ?? '-';

                    $konektor = $arr['tipe_konektor']
                        ?? $arr['jenis_konektor']
                        ?? $arr['konektor']
                        ?? $arr['tipe_charger']
                        ?? $arr['jenis_charger']
                        ?? $arr['port_charger']
                        ?? 'CCS2';

                    $kapasitas = (float) (
                        $arr['kapasitas_baterai']
                        ?? $arr['kapasitas_baterai_kwh']
                        ?? $arr['kapasitas_kwh']
                        ?? $arr['baterai_kwh']
                        ?? $arr['kapasitas']
                        ?? 60
                    );

                    $rawUtama = $arr['is_utama']
                        ?? $arr['utama']
                        ?? $arr['status_utama']
                        ?? $arr['is_primary']
                        ?? $arr['primary']
                        ?? false;

                    $isUtama = $rawUtama === true
                        || $rawUtama === 1
                        || in_array(strtolower((string) $rawUtama), ['1', 'true', 'ya', 'yes', 'utama', 'aktif'], true);

                    $allVehicles[] = [
                        'id'        => $arr['id_kendaraan'] ?? $arr['id'] ?? 1,
                        'nama'      => $fullName,
                        'plat'      => $plat,
                        'konektor'  => $konektor,
                        'kapasitas' => $kapasitas > 0 ? $kapasitas : 60,
                        'is_utama'  => $isUtama,
                    ];
                }
            }
        }

        usort($allVehicles, fn ($a, $b) => ($b['is_utama'] <=> $a['is_utama']));

        $hasRegisteredVehicle = !empty($allVehicles);

        if ($hasRegisteredVehicle) {
            $primaryVehicle = $allVehicles[0];
        } else {
            $primaryVehicle = [
                'id'        => 0,
                'nama'      => 'Hyundai IONIQ 5 Prime (Demo)',
                'plat'      => 'AB 1842 XY',
                'konektor'  => 'CCS2',
                'kapasitas' => 72.6,
                'is_utama'  => true,
            ];
        }

        $stationNorm = $this->normalizeConnector($tipeKonektor);
        $carNorm     = $this->normalizeConnector($primaryVehicle['konektor']);

        $isPortCompatible = ($carNorm !== '' && $stationNorm !== '' && (
            $carNorm === $stationNorm ||
            str_contains($stationNorm, $carNorm) ||
            str_contains($carNorm, $stationNorm)
        ));

        $initialBattery = 28;

        return view('charging.confirm', compact(
            'stasiunNama',
            'tipeKonektor',
            'tarifPerKwh',
            'idCharger',
            'userBalance',
            'primaryVehicle',
            'hasRegisteredVehicle',
            'isPortCompatible',
            'initialBattery'
        ));
    }

    // 2. Memulai Sesi Pengisian Daya & Kunci Port Charger untuk Sinkronisasi Operator
    public function start(Request $request)
    {
        $request->validate([
            'id_charger'    => 'required',
            'tarif_per_kwh' => 'required|numeric',
        ]);

        $user    = Auth::user();
        $userId  = $user->id_user ?? $user->id;
        $userIds = array_values(array_unique(array_filter([
            Auth::id(),
            $user->id_user ?? null,
            $user->id ?? null,
        ])));

        $wallet        = Wallet::whereIn('user_id', $userIds)->first();
        $userBalance   = $wallet ? (float) $wallet->balance : 0;
        $estimasiBiaya = (float) $request->input('estimasi_biaya', 0);

        if ($userBalance <= 0 || ($estimasiBiaya > 0 && $userBalance < $estimasiBiaya)) {
            return back()->with('error', 'Saldo dompet tidak mencukupi. Silakan lakukan Top Up saldo terlebih dahulu.');
        }

        // Cocokkan ke unit Charger asli milik stasiun yang dipilih
        $resolvedCharger = $this->resolveTargetCharger(
            $request->id_charger,
            $request->stasiun_nama,
            $request->tipe_konektor
        );

        if (!$resolvedCharger) {
            return back()->with('error', 'Unit charger tidak ditemukan di sistem.');
        }

        $session = DB::transaction(function () use ($request, $user, $userId, $resolvedCharger, $estimasiBiaya) {
            $charger = Charger::with('stasiun')
                ->where('id_charger', $resolvedCharger->id_charger)
                ->lockForUpdate()
                ->first();

            if (!$charger) {
                return null;
            }

            if ($charger->status !== 'Tersedia') {
                return 'UNAVAILABLE:' . $charger->status;
            }

            $stasiunNama  = $charger->stasiun->nama_stasiun ?? ($request->stasiun_nama ?: 'SPKLU EVChargeHub');
            $tipeKonektor = $charger->daya_kw
                ? "{$charger->tipe_konektor} ({$charger->daya_kw} kW)"
                : ($charger->tipe_konektor ?: ($request->tipe_konektor ?: 'CCS2'));
            $tarifSnapshot = $this->resolveEffectiveTariff($charger, (float) $request->tarif_per_kwh);

            // Ubah status unit charger menjadi 'Terpakai' agar langsung terlihat di Dashboard Operator
            $charger->status = 'Terpakai';
            $charger->save();
            if (method_exists($charger, 'syncToKonektor')) {
                $charger->syncToKonektor();
            }

            $tableCols = Schema::getColumnListing('sesi_charging');
            $payload = [
                'id_user'                => $userId,
                'id_charger'             => $charger->id_charger,
                'waktu_mulai'            => Carbon::now(),
                'tarif_per_kwh_snapshot' => $tarifSnapshot,
                'status'                 => 'Berjalan',
            ];

            if (in_array('stasiun_nama', $tableCols)) {
                $payload['stasiun_nama'] = $stasiunNama;
            }
            if (in_array('tipe_konektor', $tableCols)) {
                $payload['tipe_konektor'] = $tipeKonektor;
            }
            if (in_array('kwh_terisi', $tableCols)) {
                $payload['kwh_terisi'] = 0;
            }
            if (in_array('energi_kwh', $tableCols)) {
                $payload['energi_kwh'] = 0;
            }
            if (in_array('estimasi_biaya', $tableCols)) {
                $payload['estimasi_biaya'] = $estimasiBiaya;
            }
            if (in_array('total_biaya', $tableCols)) {
                $payload['total_biaya'] = 0;
            }
            if (in_array('kendaraan_nama', $tableCols)) {
                $payload['kendaraan_nama'] = $request->kendaraan_nama ?? 'Kendaraan Utama';
            }
            if (in_array('kendaraan_plat', $tableCols)) {
                $payload['kendaraan_plat'] = $request->kendaraan_plat ?? '-';
            }
            if (in_array('target_type', $tableCols)) {
                $payload['target_type'] = $request->target_type ?? 'full';
            }
            if (in_array('target_val', $tableCols)) {
                $payload['target_val'] = (float) ($request->target_value ?? 0);
            }
            if (in_array('baterai_awal', $tableCols)) {
                $payload['baterai_awal'] = (int) ($request->baterai_awal ?? 28);
            }
            if (in_array('metode_pembayaran', $tableCols)) {
                $payload['metode_pembayaran'] = 'Dompet EV';
            }

            $created = ChargingSession::create($payload);

            try {
                if (class_exists(AuditLog::class)) {
                    AuditLog::record(
                        'Mulai Sesi Charging',
                        'Operasional Charger',
                        $charger->kode_perangkat ?? ('Port #' . $charger->id_charger),
                        "Pengemudi {$user->nama_lengkap} memulai pengisian daya di {$stasiunNama}",
                        'info'
                    );
                }
            } catch (\Throwable $e) {
                // Abaikan jika log tidak tersedia
            }

            session([
                'stasiun_nama'      => $stasiunNama,
                'tipe_konektor'     => $tipeKonektor,
                'target_type'       => $request->target_type ?? 'full',
                'target_val'        => $request->target_value ?? 0,
                'kendaraan_nama'    => $request->kendaraan_nama ?? 'Kendaraan Utama',
                'kendaraan_plat'    => $request->kendaraan_plat ?? '-',
                'baterai_awal'      => (int) ($request->baterai_awal ?? 28),
                'kapasitas_baterai' => (float) ($request->kapasitas_baterai ?? 60),
            ]);

            return $created;
        });

        if (is_string($session) && str_starts_with($session, 'UNAVAILABLE:')) {
            $status = substr($session, strlen('UNAVAILABLE:'));
            $msg = in_array($status, ['Terpakai', 'Digunakan'], true)
                ? 'Unit charger sedang digunakan pengemudi lain. Silakan pilih port yang tersedia.'
                : 'Unit charger sedang dalam perawatan teknis (' . $status . ').';
            return back()->with('error', $msg);
        }

        if (!$session) {
            return back()->with('error', 'Gagal memulai sesi pengisian daya.');
        }

        $sessionId = $this->getSessionId($session);
        NotificationLog::catat(
            $userId,
            'Sesi Charging Dimulai',
            'Pengisian daya telah dimulai pada sesi #' . $sessionId . '.',
            'info',
            route('charging.session', ['id' => $sessionId])
        );

        return redirect()->route('charging.session', ['id' => $sessionId]);
    }

    // 3. Tampilan Live Session
    public function session($id)
    {
        $session = ChargingSession::findOrFail($id);

        if ($session->status !== 'Berjalan') {
            return redirect()->route('charging.summary', ['id' => $this->getSessionId($session)]);
        }

        $details      = $this->resolveChargerDetails($session->id_charger);
        $stasiunNama  = !empty($session->stasiun_nama)
            ? $session->stasiun_nama
            : session('stasiun_nama', $details['stasiun_nama']);
        $tipeKonektor = !empty($session->tipe_konektor)
            ? $session->tipe_konektor
            : session('tipe_konektor', $details['tipe_konektor']);
        $targetType   = $session->target_type ?? session('target_type', 'full');
        $targetVal    = $session->target_val ?? session('target_val', 0);

        return view('charging.session', compact('session', 'stasiunNama', 'tipeKonektor', 'targetType', 'targetVal'));
    }

    // 4. Hentikan Pengisian, Bebaskan Port Charger, Potong Saldo, & Sinkronkan Transaksi Operator/Admin
    public function stop(Request $request, $id)
    {
        $session   = ChargingSession::findOrFail($id);
        $sessionId = $this->getSessionId($session);

        if ($session->status === 'Selesai') {
            return redirect()->route('charging.summary', ['id' => $sessionId, 'from' => 'charging']);
        }

        $user    = Auth::user();
        $userId  = $user->id_user ?? $user->id;
        $userIds = array_values(array_unique(array_filter([
            Auth::id(),
            $user->id_user ?? null,
            $user->id ?? null,
        ])));

        $tarif    = (float) ($session->tarif_per_kwh_snapshot ?: 2467);
        $rawKwh   = (float) $request->input('energi_kwh', $request->input('total_kwh', 0));
        $rawBiaya = (float) $request->input('total_biaya', 0);
        $durasi   = max(1, (int) $request->input('durasi_detik', 1));

        if ($rawKwh <= 0 && $rawBiaya > 0) {
            $rawKwh = $rawBiaya / $tarif;
        } elseif ($rawKwh <= 0) {
            $rawKwh = round(max(0.5, $durasi * 0.35), 2);
        }

        $energiKwh  = max(0.01, round($rawKwh, 2));
        $totalBiaya = $rawBiaya > 0
            ? (int) round($rawBiaya)
            : (int) round($energiKwh * $tarif);

        $kapasitas    = (float) session('kapasitas_baterai', 60);
        $bateraiAwal  = (int) ($session->baterai_awal ?? session('baterai_awal', 28));
        $bateraiAkhir = min(100, (int) round($bateraiAwal + (($energiKwh / max(1, $kapasitas)) * 100)));

        DB::transaction(function () use ($session, $sessionId, $user, $userIds, $userId, $energiKwh, $totalBiaya, $durasi, $bateraiAkhir) {
            $tableCols = Schema::getColumnListing($session->getTable());

            if (in_array('waktu_selesai', $tableCols)) {
                $session->waktu_selesai = Carbon::now();
            }
            if (in_array('durasi_detik', $tableCols)) {
                $session->durasi_detik = $durasi;
            }
            if (in_array('baterai_akhir', $tableCols)) {
                $session->baterai_akhir = $bateraiAkhir;
            }

            foreach (['kwh_terisi', 'energi_kwh', 'total_kwh', 'jumlah_kwh', 'kwh'] as $kwhCol) {
                if (in_array($kwhCol, $tableCols)) {
                    $session->{$kwhCol} = $energiKwh;
                }
            }

            foreach (['total_biaya', 'estimasi_biaya', 'biaya', 'total_bayar', 'biaya_total'] as $costCol) {
                if (in_array($costCol, $tableCols)) {
                    $session->{$costCol} = $totalBiaya;
                }
            }

            if (in_array('status', $tableCols)) {
                $session->status = 'Selesai';
            }
            $session->save();

            // Kembalikan status unit charger menjadi 'Tersedia' di Dashboard Operator
            $charger = Charger::find($session->id_charger);
            if ($charger) {
                $charger->status = 'Tersedia';
                $charger->save();
                if (method_exists($charger, 'syncToKonektor')) {
                    $charger->syncToKonektor();
                }
            }

            // Potong saldo dompet pengemudi
            $wallet = Wallet::whereIn('user_id', $userIds)->first();
            if ($wallet) {
                $wallet->balance = max(0, $wallet->balance - $totalBiaya);
                $wallet->save();

                $details     = $this->resolveChargerDetails($session->id_charger);
                $stasiunNama = !empty($session->stasiun_nama)
                    ? $session->stasiun_nama
                    : session('stasiun_nama', $details['stasiun_nama']);

                $this->recordWalletTransaction(
                    $wallet->id,
                    $userId,
                    'charging',
                    $totalBiaya,
                    'Pengisian Daya di ' . $stasiunNama
                );
            }

            // Catat ke tabel transaksi agar langsung tersinkronisasi dengan laporan Keuangan & Operator
            try {
                if (class_exists(Transaksi::class) && (Schema::hasTable('transaksis') || Schema::hasTable('transaksi'))) {
                    Transaksi::firstOrCreate(
                        ['id_sesi' => $sessionId],
                        [
                            'kode_transaksi'    => 'TRX-' . str_pad((string) $sessionId, 6, '0', STR_PAD_LEFT),
                            'id_user'           => $userId,
                            'metode_pembayaran' => $session->metode_pembayaran ?: 'Dompet EV',
                            'subtotal_energi'   => (float) $totalBiaya,
                            'biaya_admin'       => 0,
                            'biaya_parkir'      => 0,
                            'total_bayar'       => (float) $totalBiaya,
                            'status_pembayaran' => 'Berhasil',
                            'created_at'        => Carbon::now(),
                        ]
                    );
                }
            } catch (\Throwable $e) {
                // Abaikan jika struktur tabel transaksi berbeda
            }

            // Catat log aktivitas sistem
            try {
                if (class_exists(AuditLog::class)) {
                    AuditLog::record(
                        'Selesai Sesi Charging',
                        'Operasional Charger',
                        $charger->kode_perangkat ?? ('Port #' . $session->id_charger),
                        "Sesi #{$sessionId} oleh {$user->nama_lengkap} selesai ({$energiKwh} kWh • Rp " . number_format($totalBiaya, 0, ',', '.') . ')',
                        'success'
                    );
                }
            } catch (\Throwable $e) {
                // Abaikan jika log tidak tersedia
            }
        });

        NotificationLog::catat(
            $userId,
            'Sesi Charging Selesai',
            'Pengisian daya selesai (' . $energiKwh . ' kWh • Rp ' . number_format($totalBiaya, 0, ',', '.') . ').',
            'success',
            route('charging.summary', ['id' => $sessionId, 'from' => 'charging'])
        );

        session(['summary_origin_' . $sessionId => 'charging']);

        return redirect()->route('charging.summary', ['id' => $sessionId, 'from' => 'charging']);
    }

    // 5. Struk / Ringkasan Transaksi Akhir
    public function summary(Request $request, $id)
    {
        $session   = ChargingSession::findOrFail($id);
        $sessionId = $this->getSessionId($session);

        $tarif      = (float) ($session->tarif_per_kwh_snapshot ?: 2467);
        $totalBiaya = (float) ($session->total_biaya ?: ($session->estimasi_biaya ?? ($session->biaya ?? 0)));
        $totalKwh   = (float) (
            $session->kwh_terisi
            ?: ($session->energi_kwh
            ?? ($session->total_kwh
            ?? ($session->jumlah_kwh
            ?? ($session->kwh ?? 0))))
        );

        if ($totalKwh <= 0 && $totalBiaya > 0 && $tarif > 0) {
            $totalKwh = round($totalBiaya / $tarif, 2);

            $tableCols  = Schema::getColumnListing($session->getTable());
            $updateData = [];
            foreach (['kwh_terisi', 'energi_kwh', 'total_kwh', 'jumlah_kwh', 'kwh'] as $kwhCol) {
                if (in_array($kwhCol, $tableCols)) {
                    $updateData[$kwhCol] = $totalKwh;
                }
            }

            if (!empty($updateData)) {
                DB::table($session->getTable())
                    ->where($session->getKeyName(), $sessionId)
                    ->update($updateData);
            }
        }

        $session->id_session  = $sessionId;
        $session->total_biaya = $totalBiaya;
        $session->kwh_terisi  = $totalKwh;

        $fromParam = $request->query('from');
        $prevUrl   = strtolower(url()->previous());

        if ($fromParam === 'history') {
            $fromHistory = true;
            session(['summary_origin_' . $sessionId => 'history']);
        } elseif ($fromParam === 'charging') {
            $fromHistory = false;
            session(['summary_origin_' . $sessionId => 'charging']);
        } elseif (str_contains($prevUrl, 'riwayat') || str_contains($prevUrl, 'history')) {
            $fromHistory = true;
            session(['summary_origin_' . $sessionId => 'history']);
        } else {
            $fromHistory = session('summary_origin_' . $sessionId) === 'history';
        }

        $historyRouteName = collect([
            'driver.history',
            'pengemudi.riwayat',
            'pengemudi.history',
            'charging.history',
            'riwayat',
            'history',
        ])->first(fn ($name) => Route::has($name));

        if ($historyRouteName) {
            $historyUrl = route($historyRouteName);
        } else {
            $matchedHistory = collect(Route::getRoutes()->get('GET') ?? [])
                ->first(fn ($r) => !str_contains($r->uri(), '{') && (
                    str_contains($r->uri(), 'riwayat') ||
                    str_contains($r->uri(), 'history')
                ));
            $historyUrl = $matchedHistory ? url($matchedHistory->uri()) : url('/pengemudi/history');
        }

        $user    = Auth::user();
        $userIds = array_values(array_unique(array_filter([
            Auth::id(),
            $user->id_user ?? null,
            $user->id ?? null,
        ])));
        $wallet  = Wallet::whereIn('user_id', $userIds)->first();

        $details      = $this->resolveChargerDetails($session->id_charger);
        $stasiunNama  = !empty($session->stasiun_nama)
            ? $session->stasiun_nama
            : ($details['stasiun_nama'] !== 'SPKLU EVChargeHub'
                ? $details['stasiun_nama']
                : session('stasiun_nama', 'SPKLU EVChargeHub'));

        $tipeKonektor = !empty($session->tipe_konektor)
            ? $session->tipe_konektor
            : ($details['tipe_konektor'] !== 'CCS2'
                ? $details['tipe_konektor']
                : session('tipe_konektor', 'CCS2'));

        return view('charging.summary', compact(
            'session',
            'wallet',
            'stasiunNama',
            'tipeKonektor',
            'fromHistory',
            'historyUrl'
        ));
    }

    // 6. Halaman Riwayat Pengisian Daya Pengemudi
    public function history(Request $request)
    {
        $user    = Auth::user();
        $userIds = array_values(array_unique(array_filter([
            Auth::id(),
            $user->id_user ?? null,
            $user->id ?? null,
        ])));

        $statusFilter  = $request->query('status', 'semua');
        $vehicleFilter = trim((string) $request->query('kendaraan', 'semua'));
        $searchQuery   = trim((string) $request->query('search', ''));

        $rawSessions = ChargingSession::whereIn('id_user', $userIds)
            ->where(function ($q) {
                $q->where('status', '!=', 'Selesai')
                  ->orWhere('total_biaya', '>', 0);
            })
            ->orderByDesc('waktu_mulai')
            ->get();

        $resolveSessionMetrics = function ($s) {
            $tarif = (float) ($s->tarif_per_kwh_snapshot ?: 2467);
            $biaya = (float) ($s->total_biaya ?: ($s->estimasi_biaya ?? 0));
            $kwh   = (float) ($s->kwh_terisi ?: ($s->energi_kwh ?? 0));
            if ($kwh <= 0 && $biaya > 0 && $tarif > 0) {
                $kwh = round($biaya / $tarif, 2);
            }
            return ['kwh' => $kwh, 'biaya' => $biaya, 'tarif' => $tarif];
        };

        $totalSesi  = $rawSessions->count();
        $totalKwh   = (float) $rawSessions->where('status', 'Selesai')->sum(fn ($s) => $resolveSessionMetrics($s)['kwh']);
        $totalBiaya = (float) $rawSessions->where('status', 'Selesai')->sum(fn ($s) => $resolveSessionMetrics($s)['biaya']);

        $chargerCache = [];
        $histories = $rawSessions->map(function ($s) use (&$chargerCache, $resolveSessionMetrics) {
            if (!isset($chargerCache[$s->id_charger])) {
                $chargerCache[$s->id_charger] = $this->resolveChargerDetails($s->id_charger);
            }
            $info    = $chargerCache[$s->id_charger];
            $metrics = $resolveSessionMetrics($s);

            $mulai   = $s->waktu_mulai ? Carbon::parse($s->waktu_mulai) : null;
            $selesai = $s->waktu_selesai ? Carbon::parse($s->waktu_selesai) : null;
            $durasiMenit = ($mulai && $selesai)
                ? max(1, (int) $mulai->diffInMinutes($selesai))
                : ($mulai ? max(1, (int) $mulai->diffInMinutes(Carbon::now())) : 0);

            $namaMobil = trim((string) ($s->kendaraan_nama ?? ''));
            if ($namaMobil === '' || $namaMobil === '#') {
                $namaMobil = 'Kendaraan Listrik';
            }

            $platMobil = trim((string) ($s->kendaraan_plat ?? ''));
            if ($platMobil === '-' || $platMobil === '#') {
                $platMobil = '';
            }

            return [
                'id'                => $this->getSessionId($s),
                'id_charger'        => $s->id_charger,
                'stasiun_nama'      => !empty($s->stasiun_nama) ? $s->stasiun_nama : $info['stasiun_nama'],
                'alamat'            => $info['alamat'],
                'tipe_konektor'     => !empty($s->tipe_konektor) ? $s->tipe_konektor : $info['tipe_konektor'],
                'kendaraan_nama'    => $namaMobil,
                'kendaraan_plat'    => $platMobil,
                'metode_pembayaran' => !empty($s->metode_pembayaran) ? $s->metode_pembayaran : 'Dompet EV',
                'waktu_mulai'       => $mulai,
                'waktu_selesai'     => $selesai,
                'durasi_menit'      => $durasiMenit,
                'energi_kwh'        => $metrics['kwh'],
                'tarif_kwh'         => $metrics['tarif'],
                'total_biaya'       => $metrics['biaya'],
                'status'            => $s->status,
            ];
        });

        $vehicleOptions = $histories->pluck('kendaraan_nama')
            ->filter()
            ->unique()
            ->values();

        if ($statusFilter !== 'semua') {
            $histories = $histories->filter(fn ($item) => strtolower($item['status']) === strtolower($statusFilter));
        }

        if ($vehicleFilter !== '' && strtolower($vehicleFilter) !== 'semua') {
            $histories = $histories->filter(fn ($item) => strtolower($item['kendaraan_nama']) === strtolower($vehicleFilter));
        }

        if ($searchQuery !== '') {
            $kw = strtolower($searchQuery);
            $histories = $histories->filter(function ($item) use ($kw) {
                return str_contains(strtolower($item['stasiun_nama']), $kw)
                    || str_contains(strtolower($item['tipe_konektor']), $kw)
                    || str_contains(strtolower($item['kendaraan_nama']), $kw)
                    || str_contains(strtolower($item['kendaraan_plat']), $kw)
                    || str_contains(strtolower($item['alamat']), $kw);
            });
        }

        $histories = $histories->values();

        return view('driver.history', compact(
            'histories',
            'totalSesi',
            'totalKwh',
            'totalBiaya',
            'statusFilter',
            'vehicleFilter',
            'vehicleOptions',
            'searchQuery'
        ));
    }
}