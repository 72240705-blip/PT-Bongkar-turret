<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Command Center — EVChargeHub</title>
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
        use Illuminate\Support\Facades\Route;
        use Illuminate\Support\Facades\Schema;

        $kpi = array_merge([
            'pendapatan'     => 0,
            'energi_kwh'     => 0,
            'total_stasiun'  => 0,
            'total_port'     => 0,
            'port_aktif'     => 0,
            'port_tersedia'  => 0,
            'port_digunakan' => 0,
            'port_perbaikan' => 0,
            'port_offline'   => 0,
            'total_user'     => 0,
            'total_operator' => 0,
            'tarif_standar'  => 2467,
        ], $kpi ?? []);

        $cabangSpklu     = $cabangSpklu ?? [];
        $laporanGangguan = $laporanGangguan ?? [];
        $chartLabels     = $chartLabels ?? [];
        $chartEnergi     = $chartEnergi ?? [];

        $totalPortGlobal = (int) $kpi['total_port'];
        $portTersedia    = (int) ($kpi['port_tersedia'] ?? $kpi['port_aktif']);
        $portDigunakan   = (int) $kpi['port_digunakan'];
        $portPerbaikan   = (int) $kpi['port_perbaikan'];
        $portOffline     = (int) $kpi['port_offline'];

        $pctTersedia  = $totalPortGlobal > 0 ? round(($portTersedia / $totalPortGlobal) * 100, 1) : 0;
        $pctDigunakan = $totalPortGlobal > 0 ? round(($portDigunakan / $totalPortGlobal) * 100, 1) : 0;
        $pctPerbaikan = $totalPortGlobal > 0 ? round(($portPerbaikan / $totalPortGlobal) * 100, 1) : 0;
        $pctOffline   = $totalPortGlobal > 0 ? round(($portOffline / $totalPortGlobal) * 100, 1) : 0;

        $gangguanAktifCount = collect($laporanGangguan)->where('status', '!=', 'Selesai')->count();

        $urlDashboard = Route::has('admin.dashboard') ? route('admin.dashboard') : '#';
        $urlStations  = Route::has('admin.stations.index') ? route('admin.stations.index') : '#';
        $urlUsers     = Route::has('admin.users.index') ? route('admin.users.index') : '#';
        $urlFinance   = Route::has('admin.finance.index') ? route('admin.finance.index') : '#';
        $urlAudit     = Route::has('admin.audit.index') ? route('admin.audit.index') : '#';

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
    @endphp

    <!-- SIDEBAR NAVIGASI ADMIN (TERKUNCI DI KIRI) -->
    <aside class="w-64 h-full bg-slate-900 text-slate-300 shrink-0 flex flex-col justify-between border-r border-slate-800 overflow-y-auto">
        <div>
            <!-- Brand Header -->
            <div class="h-16 px-5 flex items-center gap-3 border-b border-slate-800/90 bg-slate-950/40 shrink-0">
                <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-indigo-500 to-blue-600 text-white flex items-center justify-center text-sm font-bold shadow-md shadow-indigo-500/25">
                    <i class="fa-solid fa-shield-halved"></i>
                </div>
                <div class="leading-none">
                    <span class="font-bold text-sm tracking-tight text-white block">EVChargeHub</span>
                    <span class="text-[11px] text-indigo-400 font-medium mt-1 block">Admin Pusat</span>
                </div>
            </div>

            <!-- Menu Utama Admin -->
            <div class="p-3.5 space-y-1.5">
                <p class="px-3 pt-1 pb-1.5 text-[10px] font-semibold uppercase tracking-wider text-slate-500">Menu Administrator</p>

                <a href="{{ $urlDashboard }}"
                   class="flex items-center gap-3 px-3.5 py-2.5 rounded-lg bg-gradient-to-r from-indigo-600 to-blue-600 text-white text-[13px] font-semibold shadow-sm shadow-indigo-950/50">
                    <i class="fa-solid fa-gauge-high w-4 text-center text-indigo-100 text-xs"></i>
                    <span>Dashboard</span>
                </a>

                <a href="{{ $urlStations }}"
                   class="flex items-center gap-3 px-3.5 py-2.5 rounded-lg text-slate-400 hover:text-white hover:bg-slate-800/70 text-[13px] font-medium transition">
                    <i class="fa-solid fa-charging-station w-4 text-center text-slate-400 text-xs"></i>
                    <span>Manajemen SPKLU</span>
                </a>

                <a href="{{ $urlUsers }}"
                   class="flex items-center gap-3 px-3.5 py-2.5 rounded-lg text-slate-400 hover:text-white hover:bg-slate-800/70 text-[13px] font-medium transition">
                    <i class="fa-solid fa-users-gear w-4 text-center text-slate-400 text-xs"></i>
                    <span>Manajemen Pengguna</span>
                </a>

                <a href="{{ $urlFinance }}"
                   class="flex items-center gap-3 px-3.5 py-2.5 rounded-lg text-slate-400 hover:text-white hover:bg-slate-800/70 text-[13px] font-medium transition">
                    <i class="fa-solid fa-file-invoice-dollar w-4 text-center text-slate-400 text-xs"></i>
                    <span>Tarif & Transaksi</span>
                </a>

                <a href="{{ $urlAudit }}"
                   class="flex items-center gap-3 px-3.5 py-2.5 rounded-lg text-slate-400 hover:text-white hover:bg-slate-800/70 text-[13px] font-medium transition">
                    <i class="fa-solid fa-clipboard-list w-4 text-center text-slate-400 text-xs"></i>
                    <span>Audit Log</span>
                </a>
            </div>
        </div>

        <!-- Footer Profil Admin -->
        <div class="p-3.5 border-t border-slate-800 bg-slate-950/30 space-y-2.5 shrink-0">
            <div class="px-3 py-2.5 rounded-lg bg-slate-800/70 border border-slate-700/70 flex items-center gap-2.5">
                <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-indigo-500 to-purple-600 text-white flex items-center justify-center font-semibold text-xs shrink-0 shadow-sm">
                    {{ strtoupper(substr(Auth::user()->nama_lengkap ?? 'AD', 0, 2)) }}
                </div>
                <div class="min-w-0 flex-1">
                    <p class="text-xs font-semibold text-white truncate">{{ Auth::user()->nama_lengkap ?? 'Administrator Pusat' }}</p>
                    <p class="text-[11px] text-slate-400 truncate">{{ Auth::user()->email ?? 'admin@evchargehub.id' }}</p>
                </div>
            </div>

            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit"
                        class="w-full flex items-center justify-center gap-2 px-3 py-2 rounded-lg border border-slate-800 text-slate-400 hover:text-rose-300 hover:bg-rose-500/15 hover:border-rose-500/30 text-xs font-medium transition cursor-pointer">
                    <i class="fa-solid fa-arrow-right-from-bracket text-[11px]"></i>
                    <span>Keluar Sistem</span>
                </button>
            </form>
        </div>
    </aside>

    <!-- AREA KONTEN UTAMA -->
    <div class="flex-1 h-full overflow-y-scroll flex flex-col min-w-0">

        <!-- TOP BAR -->
        <header class="h-16 bg-white border-b border-slate-200 px-6 lg:px-8 flex items-center justify-between sticky top-0 z-30 shrink-0 shadow-[0_1px_2px_rgba(15,23,42,0.03)]">
            <div class="flex items-center gap-2.5 min-w-0">
                <span class="text-xs font-medium text-slate-400">Dashboard</span>
                <span class="text-slate-300">/</span>
                <span class="text-xs font-semibold text-slate-900">Monitoring Stasiun Charging Pusat</span>
            </div>

            <div class="flex items-center gap-3">
                <span class="hidden md:inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-slate-100 text-slate-600 text-xs font-medium">
                    <i class="fa-regular fa-calendar text-slate-400"></i>
                    <span>{{ \Carbon\Carbon::now()->translatedFormat('d M Y') }}</span>
                </span>

                <!-- LONCENG & DROPDOWN NOTIFIKASI -->
                <div class="relative" id="notifDropdownWrapper">
                    <button type="button"
                            id="notifBellBtn"
                            onclick="toggleNotifDropdown(event)"
                            aria-expanded="false"
                            class="relative w-9 h-9 rounded-xl bg-slate-100 hover:bg-slate-200/80 text-slate-700 flex items-center justify-center text-sm transition cursor-pointer">
                        <i class="fa-regular fa-bell"></i>
                        <span id="notifBadgeCount"
                              class="{{ $unreadNotifCount > 0 ? 'inline-flex' : 'hidden' }} -top-1 -right-1 absolute min-w-[18px] h-[18px] px-1 rounded-full bg-rose-600 text-white font-mono-num text-[10px] font-bold items-center justify-center ring-2 ring-white">
                            {{ $unreadNotifCount > 99 ? '99+' : $unreadNotifCount }}
                        </span>
                    </button>

                    <div id="notifDropdownMenu"
                         class="hidden absolute right-0 mt-2 w-80 sm:w-96 bg-white rounded-2xl border border-slate-200 shadow-xl z-50 overflow-hidden text-xs">
                        <div class="px-4 py-3 bg-slate-900 text-white flex items-center justify-between">
                            <div class="flex items-center gap-2">
                                <span class="font-bold text-xs">Notifikasi Sistem</span>
                                <span id="notifHeaderBadge"
                                      class="px-2 py-0.5 rounded-full bg-indigo-500/25 text-indigo-200 font-mono-num text-[10px] font-bold">
                                    {{ $unreadNotifCount }} Baru
                                </span>
                            </div>
                            <button type="button"
                                    onclick="markAllNotificationsRead()"
                                    class="text-[11px] font-semibold text-cyan-300 hover:text-white transition cursor-pointer">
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
                                        default   => 'bg-indigo-50 text-indigo-600 border-indigo-200',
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
                                        class="notif-item w-full text-left px-4 py-3 flex items-start gap-3 transition cursor-pointer {{ $notif->is_read ? 'bg-white hover:bg-slate-50' : 'bg-indigo-50/40 hover:bg-indigo-50/70' }}">
                                    <div class="w-8 h-8 rounded-xl border {{ $iconStyle }} flex items-center justify-center shrink-0 mt-0.5">
                                        <i class="fa-solid {{ $iconClass }} text-xs"></i>
                                    </div>
                                    <div class="min-w-0 flex-1">
                                        <div class="flex items-start justify-between gap-2">
                                            <p class="font-bold text-slate-900 truncate {{ $notif->is_read ? 'font-semibold text-slate-700' : '' }}">
                                                {{ $notif->judul }}
                                            </p>
                                            @unless($notif->is_read)
                                                <span class="notif-dot w-2 h-2 rounded-full bg-indigo-600 shrink-0 mt-1.5"></span>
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

                <span class="inline-flex items-center gap-2 px-3 py-1.5 rounded-full bg-indigo-50 border border-indigo-200/80 text-xs text-indigo-800 font-semibold">
                    <span class="w-2 h-2 rounded-full bg-indigo-500 animate-pulse"></span>
                    <span>Active</span>
                </span>
            </div>
        </header>

        <!-- MAIN WORKSPACE -->
        <main class="flex-1 p-6 lg:p-8 max-w-7xl w-full mx-auto space-y-6">

            <!-- EXECUTIVE HERO BANNER -->
            <div class="bg-gradient-to-r from-slate-900 via-indigo-950 to-slate-900 rounded-2xl p-6 lg:p-7 text-white shadow-md border border-slate-800">
                <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-5">
                    <div class="space-y-2">
                        <div class="inline-flex items-center gap-2 px-2.5 py-1 rounded-md bg-indigo-500/20 border border-indigo-400/30 text-indigo-300 text-[11px] font-semibold">
                            <i class="fa-solid fa-network-wired"></i>
                            <span>Super Admin • Kontrol Lintas Wilayah</span>
                        </div>
                        <h1 class="text-xl lg:text-2xl font-bold tracking-tight">
                            Pusat Kendali Jaringan SPKLU EVChargeHub
                        </h1>
                        <p class="text-xs text-slate-300 max-w-2xl leading-relaxed">
                            Pantau performa pendapatan seluruh cabang stasiun, distribusi daya pengisian, kesiapan operator lapangan, serta regulasi tarif layanan dalam satu dasbor terpusat.
                        </p>
                    </div>

                    <div class="flex flex-wrap items-center gap-3 shrink-0">
                        <a href="{{ $urlStations }}"
                           class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-white/10 hover:bg-white/15 border border-white/15 text-white font-semibold text-xs transition">
                            <i class="fa-solid fa-plus text-indigo-300"></i>
                            <span>Tambah SPKLU</span>
                        </a>
                        <a href="{{ $urlFinance }}"
                           class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-indigo-500 hover:bg-indigo-400 text-white font-semibold text-xs shadow-sm transition">
                            <i class="fa-solid fa-tags"></i>
                            <span>Atur Tarif Dasar</span>
                        </a>
                    </div>
                </div>
            </div>

            <!-- 4 KARTU KPI JARINGAN -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="bg-white rounded-xl border border-slate-200/90 p-5 shadow-sm">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-medium text-slate-500">Total Pendapatan Jaringan</span>
                        <div class="w-8 h-8 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center text-xs">
                            <i class="fa-solid fa-sack-dollar"></i>
                        </div>
                    </div>
                    <p class="font-mono-num text-xl font-bold text-slate-900 mt-3">
                        Rp {{ number_format((float) $kpi['pendapatan'], 0, ',', '.') }}
                    </p>
                    <p class="text-[11px] text-emerald-600 font-medium mt-1">
                        <i class="fa-solid fa-circle-check mr-0.5"></i> Transaksi terverifikasi
                    </p>
                </div>

                <div class="bg-white rounded-xl border border-slate-200/90 p-5 shadow-sm">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-medium text-slate-500">Total Energi Tersalurkan</span>
                        <div class="w-8 h-8 rounded-lg bg-blue-50 text-blue-600 flex items-center justify-center text-xs">
                            <i class="fa-solid fa-bolt"></i>
                        </div>
                    </div>
                    <p class="font-mono-num text-xl font-bold text-slate-900 mt-3">
                        {{ number_format((float) $kpi['energi_kwh'], 1, ',', '.') }} <span class="text-xs font-semibold text-slate-500">kWh</span>
                    </p>
                    <p class="text-[11px] text-slate-500 mt-1">Akumulasi seluruh cabang aktif</p>
                </div>

                <div class="bg-white rounded-xl border border-slate-200/90 p-5 shadow-sm">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-medium text-slate-500">Infrastruktur SPKLU</span>
                        <div class="w-8 h-8 rounded-lg bg-indigo-50 text-indigo-600 flex items-center justify-center text-xs">
                            <i class="fa-solid fa-charging-station"></i>
                        </div>
                    </div>
                    <p class="font-mono-num text-xl font-bold text-slate-900 mt-3">
                        {{ (int) $kpi['total_stasiun'] }} <span class="text-xs font-semibold text-slate-500">Stasiun</span>
                    </p>
                    <p class="text-[11px] text-indigo-600 font-medium mt-1">
                        {{ $portTersedia }} dari {{ $totalPortGlobal }} port siap beroperasi
                    </p>
                </div>

                <div class="bg-white rounded-xl border border-slate-200/90 p-5 shadow-sm">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-medium text-slate-500">Total Akun Terdaftar</span>
                        <div class="w-8 h-8 rounded-lg bg-purple-50 text-purple-600 flex items-center justify-center text-xs">
                            <i class="fa-solid fa-users"></i>
                        </div>
                    </div>
                    <p class="font-mono-num text-xl font-bold text-slate-900 mt-3">
                        {{ number_format((int) $kpi['total_user'], 0, ',', '.') }} <span class="text-xs font-semibold text-slate-500">Akun</span>
                    </p>
                    <p class="text-[11px] text-slate-500 mt-1">
                        Termasuk {{ (int) $kpi['total_operator'] }} Operator stasiun aktif
                    </p>
                </div>
            </div>

            <!-- BARIS ANALITIK: GRAFIK ANTAR-CABANG & STATUS INFRASTRUKTUR -->
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
                <div class="lg:col-span-2 bg-white rounded-xl border border-slate-200/90 p-6 shadow-sm">
                    <div class="flex items-center justify-between mb-4">
                        <div>
                            <h2 class="text-sm font-bold text-slate-900">Distribusi Konsumsi Energi Antar-Cabang SPKLU</h2>
                            <p class="text-xs text-slate-500">Perbandingan volume penyaluran daya (kWh) per lokasi stasiun</p>
                        </div>
                        <span class="px-2.5 py-1 rounded-md bg-indigo-50 text-indigo-700 text-[11px] font-semibold">Total kWh</span>
                    </div>
                    <div class="h-64">
                        <canvas id="branchComparisonChart"></canvas>
                    </div>
                </div>

                <div class="bg-white rounded-xl border border-slate-200/90 p-5 shadow-sm flex flex-col justify-between">
                    <div>
                        <div class="pb-3 border-b border-slate-100">
                            <h2 class="text-sm font-bold text-slate-900">Status Port Stasiun</h2>
                            <p class="text-xs text-slate-500">Agregasi status {{ $totalPortGlobal }} port di seluruh jaringan</p>
                        </div>

                        <div class="space-y-4 mt-4 text-xs">
                            <div>
                                <div class="flex justify-between font-medium mb-1">
                                    <span class="text-slate-700 flex items-center gap-1.5">
                                        <span class="w-2 h-2 rounded-full bg-emerald-500"></span> Tersedia (Siap Pakai)
                                    </span>
                                    <span class="font-mono-num font-bold text-slate-900">{{ $portTersedia }} Port ({{ number_format($pctTersedia, 1, ',', '.') }}%)</span>
                                </div>
                                <div class="w-full bg-slate-100 rounded-full h-2">
                                    <div class="bg-emerald-500 h-2 rounded-full" style="width: {{ $pctTersedia }}%"></div>
                                </div>
                            </div>

                            <div>
                                <div class="flex justify-between font-medium mb-1">
                                    <span class="text-slate-700 flex items-center gap-1.5">
                                        <span class="w-2 h-2 rounded-full bg-blue-500"></span> Digunakan (Charging)
                                    </span>
                                    <span class="font-mono-num font-bold text-slate-900">{{ $portDigunakan }} Port ({{ number_format($pctDigunakan, 1, ',', '.') }}%)</span>
                                </div>
                                <div class="w-full bg-slate-100 rounded-full h-2">
                                    <div class="bg-blue-500 h-2 rounded-full" style="width: {{ $pctDigunakan }}%"></div>
                                </div>
                            </div>

                            <div>
                                <div class="flex justify-between font-medium mb-1">
                                    <span class="text-slate-700 flex items-center gap-1.5">
                                        <span class="w-2 h-2 rounded-full bg-amber-500"></span> Dalam Perbaikan
                                    </span>
                                    <span class="font-mono-num font-bold text-slate-900">{{ $portPerbaikan }} Port ({{ number_format($pctPerbaikan, 1, ',', '.') }}%)</span>
                                </div>
                                <div class="w-full bg-slate-100 rounded-full h-2">
                                    <div class="bg-amber-500 h-2 rounded-full" style="width: {{ $pctPerbaikan }}%"></div>
                                </div>
                            </div>

                            <div>
                                <div class="flex justify-between font-medium mb-1">
                                    <span class="text-slate-700 flex items-center gap-1.5">
                                        <span class="w-2 h-2 rounded-full bg-rose-500"></span> Offline
                                    </span>
                                    <span class="font-mono-num font-bold text-slate-900">{{ $portOffline }} Port ({{ number_format($pctOffline, 1, ',', '.') }}%)</span>
                                </div>
                                <div class="w-full bg-slate-100 rounded-full h-2">
                                    <div class="bg-rose-500 h-2 rounded-full" style="width: {{ $pctOffline }}%"></div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="mt-5 pt-3 border-t border-slate-100 flex items-center justify-between text-xs">
                        <span class="text-slate-500">Tarif Standar Berlaku</span>
                        <span class="font-mono-num font-bold text-indigo-700 bg-indigo-50 px-2.5 py-1 rounded">Rp {{ number_format((float) $kpi['tarif_standar'], 0, ',', '.') }} / kWh</span>
                    </div>
                </div>
            </div>

            <!-- BARIS TABEL: PERFORMA CABANG SPKLU & TIKET GANGGUAN TERBARU -->
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
                <!-- Tabel Performa Cabang SPKLU (2 Kolom) -->
                <div class="lg:col-span-2 bg-white rounded-xl border border-slate-200/90 shadow-sm overflow-hidden">
                    <div class="px-6 py-4 bg-slate-50/80 border-b border-slate-200/80 flex items-center justify-between">
                        <div>
                            <h2 class="text-sm font-bold text-slate-900">Ringkasan Performa Cabang SPKLU</h2>
                            <p class="text-xs text-slate-500">Kontribusi energi, pendapatan, dan operator penanggung jawab</p>
                        </div>
                        <a href="{{ $urlStations }}"
                           class="text-xs font-semibold text-indigo-600 hover:text-indigo-700">
                            Semua Cabang &rarr;
                        </a>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse">
                            <thead>
                                <tr class="bg-slate-800 text-slate-200 text-[11px] font-semibold uppercase tracking-wider">
                                    <th class="py-3 px-5">Nama Stasiun & Wilayah</th>
                                    <th class="py-3 px-4">Operator</th>
                                    <th class="py-3 px-4">Port</th>
                                    <th class="py-3 px-4">Pendapatan</th>
                                    <th class="py-3 px-5 text-right">Status</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 text-xs">
                                @forelse($cabangSpklu as $cabang)
                                    <tr class="hover:bg-slate-50">
                                        <td class="py-3.5 px-5">
                                            <p class="font-semibold text-slate-900">{{ $cabang['nama'] }}</p>
                                            <p class="text-[11px] text-slate-500">{{ $cabang['kota'] }} • {{ number_format((float) $cabang['energi'], 1, ',', '.') }} kWh</p>
                                        </td>
                                        <td class="py-3.5 px-4 text-slate-700 font-medium">{{ $cabang['operator'] }}</td>
                                        <td class="py-3.5 px-4 font-mono-num font-semibold text-slate-800">{{ $cabang['port_aktif'] }}</td>
                                        <td class="py-3.5 px-4 font-mono-num font-semibold text-emerald-700">
                                            Rp {{ number_format((float) $cabang['pendapatan'], 0, ',', '.') }}
                                        </td>
                                        <td class="py-3.5 px-5 text-right">
                                            @if($cabang['status'] === 'Aktif')
                                                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span> Aktif
                                                </span>
                                            @else
                                                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-amber-50 text-amber-700 border border-amber-200">
                                                    <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span> {{ $cabang['status'] }}
                                                </span>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="py-6 px-5 text-center text-slate-400">Belum ada data cabang SPKLU tercatat.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Tiket Log Gangguan Lintas Stasiun (1 Kolom) -->
                <div class="bg-white rounded-xl border border-slate-200/90 shadow-sm overflow-hidden flex flex-col justify-between">
                    <div>
                        <div class="px-5 py-4 bg-slate-50/80 border-b border-slate-200/80 flex items-center justify-between">
                            <div>
                                <h2 class="text-sm font-bold text-slate-900">Log Gangguan Perangkat</h2>
                                <p class="text-xs text-slate-500">Laporan teknis terbaru dari lapangan</p>
                            </div>
                            <span class="px-2 py-0.5 rounded-full bg-amber-100 text-amber-800 font-mono-num text-[11px] font-bold">{{ $gangguanAktifCount }} Aktif</span>
                        </div>

                        <div class="divide-y divide-slate-100">
                            @forelse($laporanGangguan as $tiket)
                                <div class="p-4 space-y-1.5 hover:bg-slate-50/70">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="font-mono-num text-[11px] font-bold text-slate-900 bg-slate-100 px-2 py-0.5 rounded border border-slate-200">
                                            {{ $tiket['kode'] }}
                                        </span>
                                        @if($tiket['status'] === 'Selesai')
                                            <span class="text-[11px] font-semibold text-emerald-700 bg-emerald-50 px-2 py-0.5 rounded-full">Selesai</span>
                                        @else
                                            <span class="text-[11px] font-semibold text-amber-700 bg-amber-50 px-2 py-0.5 rounded-full">{{ $tiket['status'] }}</span>
                                        @endif
                                    </div>
                                    <p class="text-xs font-medium text-slate-800">{{ $tiket['masalah'] }}</p>
                                    <p class="text-[11px] text-slate-400">{{ $tiket['stasiun'] }} • {{ $tiket['waktu'] }}</p>
                                </div>
                            @empty
                                <div class="p-6 text-center text-xs text-slate-400">
                                    Tidak ada laporan gangguan perangkat saat ini.
                                </div>
                            @endforelse
                        </div>
                    </div>

                    <div class="p-3.5 bg-slate-50 border-t border-slate-100 text-center">
                        <a href="{{ $urlAudit }}"
                           class="text-xs font-semibold text-slate-600 hover:text-indigo-600 transition">
                            Lihat Aktivitas di Audit Log &rarr;
                        </a>
                    </div>
                </div>
            </div>

        </main>
    </div>

    <script>
        const ctx = document.getElementById('branchComparisonChart');
        if (ctx) {
            new Chart(ctx, {
                type: 'bar',
                data: {
                    labels: @json($chartLabels),
                    datasets: [{
                        label: 'Energi Tersalurkan (kWh)',
                        data: @json($chartEnergi),
                        backgroundColor: 'rgba(79, 70, 229, 0.85)',
                        borderColor: 'rgb(67, 56, 202)',
                        borderWidth: 1,
                        borderRadius: 6,
                        maxBarThickness: 46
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
                            ticks: { font: { size: 11 } }
                        },
                        x: {
                            grid: { display: false },
                            ticks: { font: { size: 11 } }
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
            el.classList.remove('bg-indigo-50/40', 'hover:bg-indigo-50/70');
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