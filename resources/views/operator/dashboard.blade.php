<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Operator — EVChargeHub</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@500;600;700&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            -webkit-font-smoothing: antialiased;
        }
        .font-mono-num {
            font-family: 'JetBrains Mono', monospace;
            font-variant-numeric: tabular-nums;
        }
        .tabular-nums {
            font-variant-numeric: tabular-nums;
        }
    </style>
</head>
<body class="bg-slate-100 text-slate-900 h-screen overflow-hidden flex">

    @php
        use App\Models\NotificationLog;
        use Illuminate\Support\Facades\Auth;
        use Illuminate\Support\Facades\DB;
        use Illuminate\Support\Facades\Schema;
        use Illuminate\Support\Facades\Route;
        use Carbon\Carbon;

        $authUser = Auth::user();
        $currentUserId = $authUser->id_user ?? $authUser->id ?? null;

        $notifItems = collect();
        $unreadNotifCount = 0;

        if (!empty($currentUserId) && Schema::hasTable('notification_log')) {
            $baseNotifQuery = NotificationLog::where('user_id', $currentUserId)->latest();
            $unreadNotifCount = (clone $baseNotifQuery)->where('is_read', false)->count();
            $notifItems = (clone $baseNotifQuery)->limit(10)->get();
        }

        $urlNotifBaca = Route::has('notifikasi.baca')
            ? route('notifikasi.baca', ['id' => '__ID__'])
            : '#';
        $urlNotifBacaSemua = Route::has('notifikasi.bacaSemua')
            ? route('notifikasi.bacaSemua')
            : '#';

        $idStasiun = $stasiun->id_stasiun ?? $stasiun->id ?? null;

        // 1. Ambil daftar unit charger milik stasiun
        if (!isset($chargers) && $idStasiun) {
            $queryCharger = DB::table('charger')->where('id_stasiun', $idStasiun);
            if (Schema::hasColumn('charger', 'deleted_at')) {
                $queryCharger->whereNull('deleted_at');
            }
            $listChargers = $queryCharger->get();
        } else {
            $listChargers = $chargers ?? ($stasiun->chargers ?? collect());
        }

        $totalUnit       = $listChargers->count();
        $unitTersedia    = $listChargers->where('status', 'Tersedia')->count();
        $unitTerpakai    = $listChargers->whereIn('status', ['Terpakai', 'Digunakan'])->count();
        $unitMaintenance = $listChargers->whereNotIn('status', ['Tersedia', 'Terpakai', 'Digunakan'])->count();

        // 2. Inisialisasi KPI, Sesi Aktif & Grafik
        $listSesiAktif = $activeSessions ?? $sesiAktif ?? collect();
        $valPendapatan = $pendapatanHariIni ?? $totalPendapatan ?? $revenueToday ?? $pendapatan ?? 0;
        $valEnergi     = $energiHariIni ?? $totalEnergi ?? $kwhToday ?? $totalKwh ?? 0;
        $valSesi       = $sesiHariIni ?? $totalSesi ?? $sessionsToday ?? $jumlahSesi ?? 0;
        $labelsGrafik  = $chartLabels ?? $weeklyLabels ?? [];
        $dataGrafik    = $chartData ?? $weeklyData ?? $weeklyEnergy ?? [];

        try {
            $chargerIds = $listChargers->pluck('id_charger')->filter()->values()->all();

            if (!empty($chargerIds) && Schema::hasTable('sesi_charging')) {
                $kwhCol = null;
                foreach (['energi_kwh', 'total_kwh', 'kwh_terpakai', 'jumlah_kwh'] as $col) {
                    if (Schema::hasColumn('sesi_charging', $col)) {
                        $kwhCol = $col;
                        break;
                    }
                }

                $statusSesiCol = null;
                foreach (['status_sesi', 'status'] as $col) {
                    if (Schema::hasColumn('sesi_charging', $col)) {
                        $statusSesiCol = $col;
                        break;
                    }
                }

                // Total Sesi Pengisian
                if ($valSesi == 0) {
                    $valSesi = DB::table('sesi_charging')->whereIn('id_charger', $chargerIds)->count();
                }

                // Total Energi Tersalurkan (kWh)
                if ($valEnergi == 0 && $kwhCol) {
                    $valEnergi = (float) DB::table('sesi_charging')->whereIn('id_charger', $chargerIds)->sum($kwhCol);
                }

                // Sesi Pengisian Aktif
                if ($listSesiAktif->isEmpty()) {
                    $qAktif = DB::table('sesi_charging')->whereIn('id_charger', $chargerIds);
                    if ($statusSesiCol) {
                        $qAktif->whereIn($statusSesiCol, ['Aktif', 'Berlangsung', 'Mengisi', 'Sedang Mengisi', 'In Progress']);
                    } elseif (Schema::hasColumn('sesi_charging', 'waktu_selesai')) {
                        $qAktif->whereNull('waktu_selesai');
                    }

                    $userPk = Schema::hasColumn('users', 'id_user') ? 'id_user' : 'id';
                    $chargerMap = $listChargers->keyBy('id_charger');

                    $listSesiAktif = $qAktif->get()->map(function ($row) use ($chargerMap, $kwhCol, $userPk) {
                        $uid = $row->id_user ?? $row->user_id ?? null;
                        $row->user = $uid ? DB::table('users')->where($userPk, $uid)->first() : null;
                        $row->charger = $chargerMap->get($row->id_charger);
                        $row->energi_kwh = $kwhCol ? ($row->{$kwhCol} ?? 0) : 0;
                        return $row;
                    });
                }

                // Pendapatan Stasiun dari Transaksi Berhasil
                if ($valPendapatan == 0 && Schema::hasTable('transaksi') && Schema::hasColumn('transaksi', 'id_sesi')) {
                    $payStatusCol = null;
                    foreach (['status_pembayaran', 'status'] as $col) {
                        if (Schema::hasColumn('transaksi', $col)) {
                            $payStatusCol = $col;
                            break;
                        }
                    }

                    $amountCol = null;
                    foreach (['total_bayar', 'jumlah_bayar', 'total_harga', 'nominal', 'total'] as $col) {
                        if (Schema::hasColumn('transaksi', $col)) {
                            $amountCol = $col;
                            break;
                        }
                    }

                    if ($amountCol) {
                        $qTrx = DB::table('transaksi')
                            ->join('sesi_charging', 'transaksi.id_sesi', '=', 'sesi_charging.id_sesi')
                            ->whereIn('sesi_charging.id_charger', $chargerIds);
                        if ($payStatusCol) {
                            $qTrx->where('transaksi.' . $payStatusCol, 'Berhasil');
                        }
                        $valPendapatan = (float) $qTrx->sum('transaksi.' . $amountCol);
                    }
                }

                // Fallback pendapatan dari kolom biaya di sesi_charging jika transaksi masih 0
                if ($valPendapatan == 0) {
                    foreach (['total_biaya', 'total_harga', 'biaya_total'] as $col) {
                        if (Schema::hasColumn('sesi_charging', $col)) {
                            $valPendapatan = (float) DB::table('sesi_charging')->whereIn('id_charger', $chargerIds)->sum($col);
                            break;
                        }
                    }
                }

                // Grafik Konsumsi Energi 7 Hari Terakhir
                if (empty($labelsGrafik) || empty($dataGrafik) || array_sum($dataGrafik) == 0) {
                    $dateCol = Schema::hasColumn('sesi_charging', 'waktu_mulai') ? 'waktu_mulai' : 'created_at';
                    $tmpLabels = [];
                    $tmpData   = [];
                    $hariIndo  = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];

                    for ($i = 6; $i >= 0; $i--) {
                        $tgl = Carbon::today()->subDays($i);
                        $tmpLabels[] = $hariIndo[$tgl->dayOfWeek] . ' ' . $tgl->format('d/m');
                        if ($kwhCol) {
                            $sumHari = DB::table('sesi_charging')
                                ->whereIn('id_charger', $chargerIds)
                                ->whereDate($dateCol, $tgl->toDateString())
                                ->sum($kwhCol);
                            $tmpData[] = round((float) $sumHari, 2);
                        } else {
                            $tmpData[] = 0;
                        }
                    }
                    $labelsGrafik = $tmpLabels;
                    $dataGrafik   = $tmpData;
                }
            }
        } catch (\Throwable $e) {
            // Aman jika ada perbedaan kolom tabel
        }

        if (empty($labelsGrafik)) {
            $labelsGrafik = ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'];
            $dataGrafik   = [0, 0, 0, 0, 0, 0, 0];
        }
    @endphp

    <!-- SIDEBAR NAVIGASI (TERKUNCI DI KIRI) -->
    <aside class="w-56 h-full bg-slate-900 text-slate-300 shrink-0 flex flex-col justify-between border-r border-slate-800 overflow-y-auto">
        <div>
            <div class="h-12 px-4 flex items-center gap-2.5 border-b border-slate-800/90 bg-slate-950/40 shrink-0">
                <div class="w-7 h-7 rounded-lg bg-gradient-to-br from-emerald-400 to-teal-600 text-slate-950 flex items-center justify-center text-xs font-bold shadow-sm shadow-emerald-500/20">
                    <i class="fa-solid fa-bolt"></i>
                </div>
                <div class="leading-none">
                    <span class="font-bold text-xs tracking-tight text-white block">EVChargeHub</span>
                    <span class="text-[10px] text-emerald-400 font-medium mt-0.5 block">Station Console</span>
                </div>
            </div>

            <div class="p-2.5 space-y-1">
                <p class="px-2.5 pt-0.5 pb-1 text-[10px] font-semibold uppercase tracking-wider text-slate-500">Menu Utama</p>

                <a href="{{ route('operator.dashboard') }}"
                   class="flex items-center gap-2.5 px-3 py-2 rounded-lg bg-gradient-to-r from-emerald-600 to-teal-600 text-white text-xs font-semibold shadow-sm shadow-emerald-950/50">
                    <i class="fa-solid fa-chart-pie w-4 text-center text-emerald-100 text-[11px]"></i>
                    <span>Dashboard</span>
                </a>

                <a href="{{ route('operator.chargers.index') }}"
                   class="flex items-center gap-2.5 px-3 py-2 rounded-lg text-slate-400 hover:text-white hover:bg-slate-800/70 text-xs font-medium transition">
                    <i class="fa-solid fa-charging-station w-4 text-center text-slate-400 text-[11px]"></i>
                    <span>Unit Charger</span>
                </a>

                <a href="{{ route('operator.history.index') }}"
                   class="flex items-center gap-2.5 px-3 py-2 rounded-lg text-slate-400 hover:text-white hover:bg-slate-800/70 text-xs font-medium transition">
                    <i class="fa-solid fa-clock-rotate-left w-4 text-center text-slate-400 text-[11px]"></i>
                    <span>Riwayat Pengisian</span>
                </a>

                <a href="{{ route('operator.profile.index') }}"
                   class="flex items-center gap-2.5 px-3 py-2 rounded-lg text-slate-400 hover:text-white hover:bg-slate-800/70 text-xs font-medium transition">
                    <i class="fa-solid fa-user-gear w-4 text-center text-slate-400 text-[11px]"></i>
                    <span>Profil</span>
                </a>
            </div>
        </div>

        <div class="p-2.5 border-t border-slate-800 bg-slate-950/30 space-y-2 shrink-0">
            <div class="px-2.5 py-2 rounded-lg bg-slate-800/70 border border-slate-700/70 flex items-center gap-2">
                <div class="w-7 h-7 rounded-lg bg-gradient-to-br from-blue-500 to-indigo-600 text-white flex items-center justify-center font-semibold text-[11px] shrink-0 shadow-xs">
                    {{ strtoupper(substr(Auth::user()->nama_lengkap ?? 'OP', 0, 2)) }}
                </div>
                <div class="min-w-0 flex-1">
                    <p class="text-[11px] font-semibold text-white truncate">{{ Auth::user()->nama_lengkap ?? 'Operator Stasiun' }}</p>
                    <p class="text-[10px] text-slate-400 truncate">{{ Auth::user()->email ?? 'operator@evchargehub.id' }}</p>
                </div>
            </div>

            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit"
                        class="w-full flex items-center justify-center gap-1.5 px-2.5 py-1.5 rounded-lg border border-slate-800 text-slate-400 hover:text-rose-300 hover:bg-rose-500/15 hover:border-rose-500/30 text-[11px] font-medium transition cursor-pointer">
                    <i class="fa-solid fa-arrow-right-from-bracket text-[10px]"></i>
                    <span>Keluar Sistem</span>
                </button>
            </form>
        </div>
    </aside>

    <!-- AREA KONTEN UTAMA (HANYA PANEL INI YANG BISA DI-SCROLL) -->
    <div class="flex-1 h-full overflow-y-scroll flex flex-col min-w-0">

        <!-- TOP BAR (Z-30 AGAR SELALU DI ATAS KONTEN SAAT DI-SCROLL) -->
        <header class="h-12 bg-white border-b border-slate-200 px-4 lg:px-6 flex items-center justify-between sticky top-0 z-30 shrink-0 shadow-[0_1px_2px_rgba(15,23,42,0.03)]">
            <div class="flex items-center gap-2 min-w-0">
                <span class="text-[11px] font-medium text-slate-400">Operator</span>
                <span class="text-slate-300 text-xs">/</span>
                <span class="text-xs font-semibold text-slate-900">Ringkasan Operasional Stasiun</span>
            </div>

            <div class="flex items-center gap-2">
                <!-- LONCENG & DROPDOWN NOTIFIKASI -->
                <div class="relative" id="notifDropdownWrapper">
                    <button type="button"
                            id="notifBellBtn"
                            onclick="toggleNotifDropdown(event)"
                            aria-expanded="false"
                            class="relative w-8 h-8 rounded-full bg-slate-100 hover:bg-slate-200/80 text-slate-700 flex items-center justify-center text-xs transition cursor-pointer">
                        <i class="fa-regular fa-bell"></i>
                        <span id="notifBadgeCount"
                              class="{{ $unreadNotifCount > 0 ? 'inline-flex' : 'hidden' }} -top-1 -right-1 absolute min-w-[16px] h-[16px] px-1 rounded-full bg-rose-600 text-white font-mono-num text-[9.5px] font-bold items-center justify-center ring-2 ring-white">
                            {{ $unreadNotifCount > 99 ? '99+' : $unreadNotifCount }}
                        </span>
                    </button>

                    <div id="notifDropdownMenu"
                         class="hidden absolute right-0 mt-2 w-80 sm:w-96 bg-white rounded-xl border border-slate-200 shadow-xl z-50 overflow-hidden text-xs">
                        <div class="px-3.5 py-2.5 bg-slate-900 text-white flex items-center justify-between">
                            <div class="flex items-center gap-2">
                                <span class="font-bold text-xs">Notifikasi Sistem</span>
                                <span id="notifHeaderBadge"
                                      class="px-2 py-0.5 rounded-full bg-emerald-500/20 text-emerald-300 font-mono-num text-[10px] font-bold">
                                    {{ $unreadNotifCount }} Baru
                                </span>
                            </div>
                            <button type="button"
                                    onclick="markAllNotificationsRead()"
                                    class="text-[11px] font-semibold text-emerald-300 hover:text-white transition cursor-pointer">
                                Tandai semua dibaca
                            </button>
                        </div>

                        <div id="notifListContainer" class="max-h-80 overflow-y-auto divide-y divide-slate-100">
                            @forelse($notifItems as $notif)
                                @php
                                    $kat = $notif->kategori ?? 'info';
                                    $iconStyle = match($kat) {
                                        'success' => 'bg-emerald-50 text-emerald-600 border-emerald-200',
                                        'warning' => 'bg-amber-50 text-amber-600 border-amber-200',
                                        'danger'  => 'bg-rose-50 text-rose-600 border-rose-200',
                                        default   => 'bg-blue-50 text-blue-600 border-blue-200',
                                    };
                                    $iconClass = match($kat) {
                                        'success' => 'fa-circle-check',
                                        'warning' => 'fa-triangle-exclamation',
                                        'danger'  => 'fa-circle-xmark',
                                        default   => 'fa-circle-info',
                                    };
                                @endphp
                                <button type="button"
                                        data-id="{{ $notif->id }}"
                                        data-url="{{ $notif->url ?? '' }}"
                                        data-read="{{ $notif->is_read ? '1' : '0' }}"
                                        onclick="handleNotificationClick(this)"
                                        class="notif-item w-full text-left px-3.5 py-2.5 flex items-start gap-2.5 transition cursor-pointer {{ $notif->is_read ? 'bg-white hover:bg-slate-50' : 'bg-emerald-50/40 hover:bg-emerald-50/70' }}">
                                    <div class="w-7 h-7 rounded-lg border {{ $iconStyle }} flex items-center justify-center shrink-0 mt-0.5">
                                        <i class="fa-solid {{ $iconClass }} text-[11px]"></i>
                                    </div>
                                    <div class="min-w-0 flex-1">
                                        <div class="flex items-start justify-between gap-2">
                                            <p class="font-bold text-slate-900 truncate {{ $notif->is_read ? 'font-semibold text-slate-700' : '' }}">
                                                {{ $notif->judul }}
                                            </p>
                                            @unless($notif->is_read)
                                                <span class="notif-dot w-2 h-2 rounded-full bg-emerald-600 shrink-0 mt-1.5"></span>
                                            @endunless
                                        </div>
                                        <p class="text-[11px] text-slate-600 mt-0.5 line-clamp-2 leading-relaxed">{{ $notif->pesan }}</p>
                                        <p class="text-[10px] text-slate-400 mt-1">
                                            {{ optional($notif->created_at)->diffForHumans() ?? '-' }}
                                        </p>
                                    </div>
                                </button>
                            @empty
                                <div class="px-4 py-8 text-center text-slate-400">
                                    <i class="fa-regular fa-bell-slash text-lg mb-1.5 block text-slate-300"></i>
                                    <p class="font-semibold text-slate-600">Belum ada notifikasi</p>
                                    <p class="text-[11px] mt-0.5">Aktivitas sistem terbaru akan muncul di sini.</p>
                                </div>
                            @endforelse
                        </div>
                    </div>
                </div>

                <span class="hidden sm:inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-emerald-50 border border-emerald-200/80 text-[11px] text-emerald-800 font-semibold">
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                    <span>Stasiun Online</span>
                </span>
            </div>
        </header>

        <!-- MAIN WORKSPACE -->
        <main class="flex-1 p-4 lg:p-5 max-w-7xl w-full mx-auto space-y-3.5">

            @if(session('success'))
            <div class="px-3.5 py-2 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl flex items-center gap-2 text-xs font-medium shadow-xs">
                <i class="fa-solid fa-circle-check text-emerald-600 text-xs"></i>
                <span>{{ session('success') }}</span>
            </div>
            @endif

            @if(session('error'))
            <div class="px-3.5 py-2 bg-rose-50 border border-rose-200 text-rose-800 rounded-xl flex items-center gap-2 text-xs font-medium shadow-xs">
                <i class="fa-solid fa-circle-exclamation text-rose-600 text-xs"></i>
                <span>{{ session('error') }}</span>
            </div>
            @endif

            <!-- HERO HEADER STASIUN -->
            <div class="bg-gradient-to-r from-slate-900 via-slate-800 to-slate-900 rounded-xl px-4 py-3.5 text-white shadow-xs border border-slate-800">
                <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3">
                    <div class="space-y-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-emerald-500/15 border border-emerald-400/30 text-emerald-300 text-[10.5px] font-semibold">
                                <i class="fa-solid fa-location-dot text-[10px]"></i>
                                <span>{{ $stasiun->kota ?? 'Kota Yogyakarta' }}</span>
                            </span>
                            <span class="text-[11px] text-slate-300">
                                {{ $stasiun->alamat ?? 'Jl. Pangeran Diponegoro No.2, Gowongan, Kec. Jetis, Kota Yogyakarta' }}
                            </span>
                        </div>
                        <h1 class="text-lg lg:text-xl font-bold tracking-tight leading-snug">
                            {{ $stasiun->nama_stasiun ?? 'SPKLU PLN UP3 Yogyakarta Tugu' }}
                        </h1>
                    </div>

                    <div class="flex flex-wrap items-center gap-2 shrink-0">
                        <div class="px-3 py-1.5 rounded-lg bg-white/5 border border-white/10 text-xs">
                            <span class="text-slate-400 block text-[9.5px] uppercase tracking-wider">Jam Operasional</span>
                            <span class="font-mono-num font-semibold text-white text-[11.5px] block">{{ $stasiun->jam_operasional ?? '24 Jam' }}</span>
                        </div>
                        <a href="{{ route('operator.chargers.index') }}"
                           class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-emerald-500 hover:bg-emerald-400 text-slate-950 font-semibold text-xs shadow-2xs transition">
                            <i class="fa-solid fa-sliders text-[11px]"></i>
                            <span>Kelola Unit Charger</span>
                        </a>
                    </div>
                </div>
            </div>

            <!-- 4 KARTU KPI OPERASIONAL -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                <div class="bg-white rounded-xl border border-slate-200/90 p-3.5 shadow-2xs">
                    <div class="flex items-center justify-between">
                        <span class="text-[11px] font-medium text-slate-500">Pendapatan Stasiun</span>
                        <div class="w-7 h-7 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center text-xs">
                            <i class="fa-solid fa-wallet"></i>
                        </div>
                    </div>
                    <p class="font-mono-num text-lg font-bold text-slate-900 mt-1.5 leading-tight">
                        Rp {{ number_format($valPendapatan, 0, ',', '.') }}
                    </p>
                    <p class="text-[10.5px] text-emerald-600 font-medium mt-0.5">Akumulasi transaksi berhasil</p>
                </div>

                <div class="bg-white rounded-xl border border-slate-200/90 p-3.5 shadow-2xs">
                    <div class="flex items-center justify-between">
                        <span class="text-[11px] font-medium text-slate-500">Energi Tersalurkan</span>
                        <div class="w-7 h-7 rounded-lg bg-blue-50 text-blue-600 flex items-center justify-center text-xs">
                            <i class="fa-solid fa-bolt"></i>
                        </div>
                    </div>
                    <p class="font-mono-num text-lg font-bold text-slate-900 mt-1.5 leading-tight">
                        {{ number_format($valEnergi, 1, ',', '.') }} <span class="text-[11px] font-semibold text-slate-500">kWh</span>
                    </p>
                    <p class="text-[10.5px] text-slate-500 mt-0.5">Total daya keluar dari port</p>
                </div>

                <div class="bg-white rounded-xl border border-slate-200/90 p-3.5 shadow-2xs">
                    <div class="flex items-center justify-between">
                        <span class="text-[11px] font-medium text-slate-500">Total Sesi Pengisian</span>
                        <div class="w-7 h-7 rounded-lg bg-indigo-50 text-indigo-600 flex items-center justify-center text-xs">
                            <i class="fa-solid fa-plug-circle-check"></i>
                        </div>
                    </div>
                    <p class="font-mono-num text-lg font-bold text-slate-900 mt-1.5 leading-tight">
                        {{ $valSesi }} <span class="text-[11px] font-semibold text-slate-500">Sesi</span>
                    </p>
                    <p class="text-[10.5px] text-amber-600 font-medium mt-0.5">{{ $listSesiAktif->count() }} sesi sedang aktif</p>
                </div>

                <div class="bg-white rounded-xl border border-slate-200/90 p-3.5 shadow-2xs">
                    <div class="flex items-center justify-between">
                        <span class="text-[11px] font-medium text-slate-500">Ketersediaan Port</span>
                        <div class="w-7 h-7 rounded-lg bg-teal-50 text-teal-600 flex items-center justify-center text-xs">
                            <i class="fa-solid fa-charging-station"></i>
                        </div>
                    </div>
                    <p class="font-mono-num text-lg font-bold text-slate-900 mt-1.5 leading-tight">
                        {{ $unitTersedia }} <span class="text-[11px] font-semibold text-slate-400">/ {{ $totalUnit }} Unit</span>
                    </p>
                    <p class="text-[10.5px] text-slate-500 mt-0.5">
                        {{ $unitTerpakai }} terpakai • {{ $unitMaintenance }} maintenance
                    </p>
                </div>
            </div>

            <!-- GRAFIK PENGGUNAAN MINGGUAN & KONTROL CEPAT UNIT -->
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-3.5">
                <div class="lg:col-span-7 bg-white rounded-xl border border-slate-200/90 p-4 shadow-2xs">
                    <div class="flex items-center justify-between mb-2.5">
                        <div>
                            <h2 class="text-xs font-bold text-slate-900">Tren Konsumsi Energi 7 Hari Terakhir</h2>
                            <p class="text-[11px] text-slate-500">Distribusi penyaluran daya harian (kWh) pada stasiun</p>
                        </div>
                        <span class="px-2 py-0.5 rounded-md bg-slate-100 text-slate-600 text-[10.5px] font-semibold">kWh / Hari</span>
                    </div>
                    <div class="h-48">
                        <canvas id="weeklyUsageChart"></canvas>
                    </div>
                </div>

                <div class="lg:col-span-5 bg-white rounded-xl border border-slate-200/90 p-4 shadow-2xs flex flex-col justify-between">
                    <div>
                        <div class="flex items-center justify-between pb-2 border-b border-slate-100">
                            <div>
                                <h2 class="text-xs font-bold text-slate-900">Kontrol Cepat Port</h2>
                                <p class="text-[11px] text-slate-500">Ubah kesiapan unit secara instan</p>
                            </div>
                        </div>

                        <div class="divide-y divide-slate-100 mt-1">
                            @if($listChargers->count() > 0)
                                @foreach($listChargers as $unit)
                                @php
                                    $statusRoute = Route::has('operator.chargers.updateStatus')
                                        ? route('operator.chargers.updateStatus', $unit->id_charger)
                                        : (Route::has('operator.charger.updateStatus')
                                            ? route('operator.charger.updateStatus', $unit->id_charger)
                                            : url('/operator/chargers/' . $unit->id_charger . '/status'));
                                @endphp
                                <div class="py-2 flex items-center justify-between gap-2">
                                    <div class="min-w-0">
                                        <p class="font-mono-num text-[11.5px] font-bold text-slate-900 truncate">{{ $unit->kode_perangkat }}</p>
                                        <p class="text-[10.5px] text-slate-500 truncate">{{ $unit->tipe_konektor }} • {{ $unit->daya_kw }} kW</p>
                                    </div>

                                    <div class="shrink-0">
                                        @if(in_array($unit->status, ['Terpakai', 'Digunakan']))
                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10.5px] font-semibold bg-amber-50 text-amber-700 border border-amber-200">
                                                <span class="w-1.5 h-1.5 rounded-full bg-amber-500 animate-pulse"></span> Terpakai
                                            </span>
                                        @elseif($unit->status === 'Tersedia')
                                            <form action="{{ $statusRoute }}" method="POST" class="inline">
                                                @csrf
                                                <input type="hidden" name="status" value="Dalam Perbaikan">
                                                <button type="submit"
                                                        class="px-2.5 py-0.5 rounded-lg bg-emerald-50 hover:bg-amber-50 text-emerald-700 hover:text-amber-700 border border-emerald-200 hover:border-amber-200 text-[10.5px] font-semibold transition cursor-pointer"
                                                        title="Klik untuk ubah ke Maintenance">
                                                    Tersedia
                                                </button>
                                            </form>
                                        @else
                                            <form action="{{ $statusRoute }}" method="POST" class="inline">
                                                @csrf
                                                <input type="hidden" name="status" value="Tersedia">
                                                <button type="submit"
                                                        class="px-2.5 py-0.5 rounded-lg bg-rose-50 hover:bg-emerald-50 text-rose-700 hover:text-emerald-700 border border-rose-200 hover:border-emerald-200 text-[10.5px] font-semibold transition cursor-pointer"
                                                        title="Klik untuk aktifkan kembali">
                                                    Maintenance
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </div>
                                @endforeach
                            @else
                                <p class="py-6 text-center text-xs text-slate-400">Belum ada unit charger terdaftar.</p>
                            @endif
                        </div>
                    </div>

                    <a href="{{ route('operator.chargers.index') }}"
                       class="mt-2.5 w-full text-center py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-[11px] font-semibold transition">
                        Lihat Spesifikasi Lengkap &rarr;
                    </a>
                </div>
            </div>

            <!-- TABEL MONITORING SESI PENGISIAN AKTIF (FORCE STOP) -->
            <div class="bg-white rounded-xl border border-slate-200/90 shadow-2xs overflow-hidden">
                <div class="px-4 py-2.5 bg-slate-50/80 border-b border-slate-200/80 flex items-center justify-between">
                    <div class="flex items-center gap-2">
                        <div class="w-6 h-6 rounded-lg bg-amber-500/15 text-amber-600 flex items-center justify-center text-[11px] shrink-0">
                            <i class="fa-solid fa-bolt"></i>
                        </div>
                        <div>
                            <h2 class="text-xs font-bold text-slate-900">Monitoring Sesi Pengisian Aktif</h2>
                            <p class="text-[10.5px] text-slate-500">Kendaraan yang sedang terhubung dan mengisi daya saat ini</p>
                        </div>
                    </div>
                    <span class="font-mono-num text-[11px] font-semibold px-2 py-0.5 rounded-full bg-amber-100 text-amber-800">
                        {{ $listSesiAktif->count() }} Aktif
                    </span>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-slate-800 text-slate-200 text-[10.5px] font-semibold uppercase tracking-wider">
                                <th class="py-2 px-4">Unit Port</th>
                                <th class="py-2 px-3">Pengemudi</th>
                                <th class="py-2 px-3">Waktu Mulai</th>
                                <th class="py-2 px-3">Energi (kWh)</th>
                                <th class="py-2 px-4 text-right">Kontrol Darurat</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-xs">
                            @if($listSesiAktif->count() > 0)
                                @foreach($listSesiAktif as $sesi)
                                @php
                                    $sesiId     = $sesi->id_sesi ?? $sesi->id;
                                    $namaUser   = $sesi->user->nama_lengkap ?? $sesi->pengemudi->nama_lengkap ?? 'Pengemudi EV';
                                    $kodePort   = $sesi->charger->kode_perangkat ?? ('Port #' . ($sesi->id_charger ?? '-'));
                                    $waktuMulai = isset($sesi->waktu_mulai) ? Carbon::parse($sesi->waktu_mulai)->format('d M Y • H:i') : '-';
                                    $forceStopRoute = Route::has('operator.session.forceStop')
                                        ? route('operator.session.forceStop', $sesiId)
                                        : (Route::has('operator.sessions.forceStop')
                                            ? route('operator.sessions.forceStop', $sesiId)
                                            : url('/operator/sessions/' . $sesiId . '/force-stop'));
                                @endphp
                                <tr class="hover:bg-slate-50">
                                    <td class="py-2 px-4">
                                        <span class="font-mono-num text-[11px] font-bold text-slate-900 bg-slate-100 px-2 py-0.5 rounded border border-slate-200">
                                            {{ $kodePort }}
                                        </span>
                                    </td>
                                    <td class="py-2 px-3 text-[11.5px] font-medium text-slate-800">{{ $namaUser }}</td>
                                    <td class="py-2 px-3 font-mono-num text-[11px] text-slate-500">{{ $waktuMulai }}</td>
                                    <td class="py-2 px-3 font-mono-num text-[11.5px] font-semibold text-blue-600">
                                        {{ number_format($sesi->energi_kwh ?? $sesi->total_kwh ?? 0, 2, ',', '.') }} kWh
                                    </td>
                                    <td class="py-2 px-4 text-right">
                                        <form action="{{ $forceStopRoute }}" method="POST" class="inline"
                                              onsubmit="return confirm('Hentikan paksa sesi pengisian pada {{ $kodePort }}?')">
                                            @csrf
                                            <button type="submit"
                                                    class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-rose-600 hover:bg-rose-700 text-white text-[10.5px] font-semibold shadow-2xs transition cursor-pointer">
                                                <i class="fa-solid fa-octagon-exclamation"></i>
                                                <span>Force Stop</span>
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                                @endforeach
                            @else
                                <tr>
                                    <td colspan="5" class="py-5 px-4 text-center text-xs text-slate-400">
                                        Tidak ada sesi pengisian kendaraan yang sedang berlangsung saat ini.
                                    </td>
                                </tr>
                            @endif
                        </tbody>
                    </table>
                </div>
            </div>

        </main>
    </div>

    <script>
        const ctx = document.getElementById('weeklyUsageChart');
        if (ctx) {
            new Chart(ctx, {
                type: 'bar',
                data: {
                    labels: @json($labelsGrafik),
                    datasets: [{
                        label: 'Energi Terkirim (kWh)',
                        data: @json($dataGrafik),
                        backgroundColor: 'rgba(16, 185, 129, 0.85)',
                        borderColor: 'rgb(5, 150, 105)',
                        borderWidth: 1,
                        borderRadius: 6
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            grid: { color: '#f1f5f9' },
                            ticks: { font: { size: 10.5 } }
                        },
                        x: {
                            grid: { display: false },
                            ticks: { font: { size: 10.5 } }
                        }
                    }
                }
            });
        }

        const notifCsrfToken = @json(csrf_token());
        const notifReadTemplate = @json($urlNotifBaca);
        const notifReadAllUrl = @json($urlNotifBacaSemua);

        function toggleNotifDropdown(event) {
            if (event) event.stopPropagation();
            const menu = document.getElementById('notifDropdownMenu');
            const btn = document.getElementById('notifBellBtn');
            if (!menu || !btn) return;

            const willOpen = menu.classList.contains('hidden');
            menu.classList.toggle('hidden', !willOpen);
            btn.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
        }

        function updateUnreadBadge(newCount) {
            const safeCount = Math.max(0, Number(newCount) || 0);
            const badge = document.getElementById('notifBadgeCount');
            const headerBadge = document.getElementById('notifHeaderBadge');

            if (badge) {
                badge.textContent = safeCount > 99 ? '99+' : String(safeCount);
                badge.classList.toggle('hidden', safeCount === 0);
                badge.classList.toggle('inline-flex', safeCount > 0);
            }

            if (headerBadge) {
                headerBadge.textContent = `${safeCount} Baru`;
            }
        }

        function markItemAsReadUi(el) {
            if (!el || el.dataset.read === '1') return;
            el.dataset.read = '1';
            el.classList.remove('bg-emerald-50/40', 'hover:bg-emerald-50/70');
            el.classList.add('bg-white', 'hover:bg-slate-50');

            const dot = el.querySelector('.notif-dot');
            if (dot) dot.remove();

            const currentBadge = document.getElementById('notifBadgeCount');
            if (currentBadge && !currentBadge.classList.contains('hidden')) {
                const currentVal = parseInt(currentBadge.textContent, 10) || 0;
                if (currentVal > 0) updateUnreadBadge(currentVal - 1);
            }
        }

        async function handleNotificationClick(el) {
            const id = el.getAttribute('data-id');
            const targetUrl = el.getAttribute('data-url');
            const alreadyRead = el.dataset.read === '1';

            if (!alreadyRead && id && notifReadTemplate !== '#') {
                markItemAsReadUi(el);
                const endpoint = notifReadTemplate.replace('__ID__', encodeURIComponent(id));
                try {
                    await fetch(endpoint, {
                        method: 'PATCH',
                        headers: {
                            'X-CSRF-TOKEN': notifCsrfToken,
                            'X-Requested-With': 'XMLHttpRequest',
                            'Accept': 'application/json'
                        }
                    });
                } catch (err) {
                    console.error('Gagal menandai notifikasi dibaca:', err);
                }
            }

            if (targetUrl && targetUrl !== '#') {
                window.location.href = targetUrl;
            }
        }

        async function markAllNotificationsRead() {
            if (notifReadAllUrl === '#') return;

            document.querySelectorAll('.notif-item').forEach(el => markItemAsReadUi(el));
            updateUnreadBadge(0);

            try {
                await fetch(notifReadAllUrl, {
                    method: 'PATCH',
                    headers: {
                        'X-CSRF-TOKEN': notifCsrfToken,
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json'
                    }
                });
            } catch (err) {
                console.error('Gagal menandai semua notifikasi dibaca:', err);
            }
        }

        document.addEventListener('click', (e) => {
            const wrapper = document.getElementById('notifDropdownWrapper');
            const menu = document.getElementById('notifDropdownMenu');
            const btn = document.getElementById('notifBellBtn');
            if (wrapper && menu && !menu.classList.contains('hidden') && !wrapper.contains(e.target)) {
                menu.classList.add('hidden');
                if (btn) btn.setAttribute('aria-expanded', 'false');
            }
        });
    </script>

</body>
</html>