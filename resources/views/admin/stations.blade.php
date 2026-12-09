<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen SPKLU — EVChargeHub Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=JetBrains+Mono:wght@500;600;700&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, sans-serif;
            -webkit-font-smoothing: antialiased;
            background-color: #E8EEF5;
        }
        .font-mono-num {
            font-family: 'JetBrains Mono', monospace;
            font-variant-numeric: tabular-nums;
        }
        .bg-grid-pattern {
            background-image: radial-gradient(rgba(148, 163, 184, 0.16) 1px, transparent 1px);
            background-size: 20px 20px;
        }
    </style>
</head>
<body class="text-slate-800 h-screen overflow-hidden flex">

    @php
        use App\Models\NotificationLog;
        use Illuminate\Support\Facades\Auth;
        use Illuminate\Support\Facades\Route;
        use Illuminate\Support\Facades\Schema;

        $urlDashboard = Route::has('admin.dashboard') ? route('admin.dashboard') : '#';
        $urlStations  = Route::has('admin.stations.index') ? route('admin.stations.index') : '#';
        $urlUsers     = Route::has('admin.users.index') ? route('admin.users.index') : '#';
        $urlFinance   = Route::has('admin.finance.index') ? route('admin.finance.index') : '#';
        $urlAudit     = Route::has('admin.audit.index') ? route('admin.audit.index') : '#';
        $urlStore     = Route::has('admin.stations.store') ? route('admin.stations.store') : '#';
        $updateTemplate = Route::has('admin.stations.update')
            ? route('admin.stations.update', ['id' => '__ID__'])
            : url('/admin/stations/__ID__');
        $destroyTemplate = Route::has('admin.stations.destroy')
            ? route('admin.stations.destroy', ['id' => '__ID__'])
            : url('/admin/stations/__ID__');

        $stationsList = collect($stations ?? [])->map(function ($item) {
            $st = is_object($item) && method_exists($item, 'toArray') ? $item->toArray() : (array) $item;
            $id = $st['id'] ?? $st['id_stasiun'] ?? 0;
            $rawStatus = $st['status'] ?? $st['status_operasional'] ?? 'Aktif';
            $uiStatus = match ($rawStatus) {
                'Perbaikan', 'Maintenance Parsial', 'Maintenance' => 'Maintenance Parsial',
                'Non-Aktif', 'Nonaktif', 'Offline' => 'Nonaktif',
                default => 'Aktif',
            };

            return array_merge($st, [
                'id'            => $id,
                'id_stasiun'    => $st['id_stasiun'] ?? $id,
                'nama'          => $st['nama'] ?? $st['nama_stasiun'] ?? '-',
                'alamat'        => $st['alamat'] ?? '-',
                'kota'          => $st['kota'] ?? '-',
                'daya_max'      => $st['daya_max'] ?? $st['kapasitas_daya'] ?? '50 kW',
                'latitude'      => $st['latitude'] ?? 0,
                'longitude'     => $st['longitude'] ?? 0,
                'operator'      => $st['operator'] ?? null,
                'total_port'    => (int) ($st['total_port'] ?? $st['total_charger'] ?? 0),
                'port_tersedia' => (int) ($st['port_tersedia'] ?? $st['charger_tersedia'] ?? 0),
                'status'        => $uiStatus,
                'jam_ops'       => $st['jam_ops'] ?? $st['jam_operasional'] ?? '24 Jam',
            ]);
        });

        $totalStasiun      = $stationsList->count();
        $countAktif        = $stationsList->where('status', 'Aktif')->count();
        $countMaintenance  = $stationsList->where('status', 'Maintenance Parsial')->count();
        $countNonaktif     = $stationsList->where('status', 'Nonaktif')->count();
        $totalPort         = $stationsList->sum('total_port');
        $portTersedia      = $stationsList->sum('port_tersedia');
        $persenPort        = $totalPort > 0 ? round(($portTersedia / $totalPort) * 100) : 0;
        $operatorTerisi    = $stationsList->filter(fn ($st) => !empty($st['operator']) && $st['operator'] !== 'Belum Ditugaskan')->count();
        $availableCities   = $stationsList->pluck('kota')->filter(fn ($c) => !empty($c) && $c !== '-')->unique()->values();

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

    <!-- SIDEBAR NAVIGASI ADMIN (DEEP OBSIDIAN) -->
    <aside class="w-64 h-full bg-[#090E1A] text-slate-300 shrink-0 flex flex-col justify-between border-r border-slate-800/90 overflow-y-auto relative z-20">
        <div>
            <!-- Brand Header -->
            <div class="h-16 px-5 flex items-center gap-3 border-b border-slate-800/80 bg-gradient-to-r from-indigo-950/60 to-transparent">
                <div class="w-9 h-9 rounded-xl bg-gradient-to-br from-indigo-500 via-blue-500 to-cyan-400 text-white flex items-center justify-center text-sm font-bold shadow-lg shadow-indigo-500/30">
                    <i class="fa-solid fa-bolt"></i>
                </div>
                <div class="leading-none">
                    <span class="font-extrabold text-sm tracking-tight text-white block">EVChargeHub</span>
                    <span class="text-[10px] uppercase tracking-widest text-indigo-400 font-bold mt-1 block">Command Center</span>
                </div>
            </div>

            <!-- Menu List -->
            <div class="p-3.5 space-y-1">
                <p class="px-3 pt-2 pb-2 text-[10px] font-bold uppercase tracking-widest text-slate-500">Navigasi Utama</p>

                <a href="{{ $urlDashboard }}"
                   class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-slate-400 hover:text-white hover:bg-white/[0.06] text-[13px] font-medium transition">
                    <i class="fa-solid fa-chart-pie w-4 text-center text-xs text-slate-400"></i>
                    <span>Dashboard</span>
                </a>

                <a href="{{ $urlStations }}"
                   class="relative flex items-center gap-3 px-3.5 py-2.5 rounded-xl bg-gradient-to-r from-indigo-600/90 to-blue-600/90 text-white text-[13px] font-semibold shadow-md shadow-indigo-950/80 border border-indigo-400/20">
                    <span class="absolute left-0 top-2 bottom-2 w-1 rounded-r-full bg-cyan-300"></span>
                    <i class="fa-solid fa-charging-station w-4 text-center text-xs text-cyan-200"></i>
                    <span>Manajemen SPKLU</span>
                </a>

                <a href="{{ $urlUsers }}"
                   class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-slate-400 hover:text-white hover:bg-white/[0.06] text-[13px] font-medium transition">
                    <i class="fa-solid fa-users-gear w-4 text-center text-xs text-slate-400"></i>
                    <span>Manajemen Pengguna</span>
                </a>

                <a href="{{ $urlFinance }}"
                   class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-slate-400 hover:text-white hover:bg-white/[0.06] text-[13px] font-medium transition">
                    <i class="fa-solid fa-file-invoice-dollar w-4 text-center text-xs text-slate-400"></i>
                    <span>Tarif & Transaksi</span>
                </a>

                <a href="{{ $urlAudit }}"
                   class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-slate-400 hover:text-white hover:bg-white/[0.06] text-[13px] font-medium transition">
                    <i class="fa-solid fa-clipboard-check w-4 text-center text-xs text-slate-400"></i>
                    <span>Audit Log</span>
                </a>
            </div>
        </div>

        <!-- Profile & Logout Footer -->
        <div class="p-3.5 border-t border-slate-800/80 bg-[#060911] space-y-2.5">
            <div class="px-3 py-2.5 rounded-xl bg-slate-900/90 border border-slate-800 flex items-center gap-2.5">
                <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-indigo-500 to-violet-600 text-white flex items-center justify-center font-bold text-xs shrink-0 shadow-inner">
                    {{ strtoupper(substr(Auth::user()->nama_lengkap ?? 'AD', 0, 2)) }}
                </div>
                <div class="min-w-0 flex-1">
                    <p class="text-xs font-bold text-white truncate">{{ Auth::user()->nama_lengkap ?? 'Administrator Pusat' }}</p>
                    <div class="flex items-center gap-1.5 mt-0.5">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span>
                        <p class="text-[10px] text-slate-400 truncate">{{ Auth::user()->email ?? 'admin@evchargehub.id' }}</p>
                    </div>
                </div>
            </div>

            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit"
                        class="w-full flex items-center justify-center gap-2 px-3 py-2 rounded-xl bg-slate-900/60 border border-slate-800 text-slate-400 hover:text-rose-300 hover:bg-rose-500/15 hover:border-rose-500/30 text-xs font-semibold transition cursor-pointer">
                    <i class="fa-solid fa-arrow-right-from-bracket text-[11px]"></i>
                    <span>Keluar Sistem</span>
                </button>
            </form>
        </div>
    </aside>

    <!-- AREA WORKSPACE KANAN -->
    <div class="flex-1 h-full overflow-y-scroll flex flex-col min-w-0 bg-grid-pattern">

        <!-- EXECUTIVE DARK COMMAND BANNER -->
        <div class="bg-gradient-to-br from-[#0B1120] via-[#111C35] to-[#1E1B4B] text-white pb-14 border-b border-indigo-950/80 relative shrink-0">
            <div class="absolute -top-24 -right-24 w-80 h-80 rounded-full bg-indigo-500/15 blur-3xl pointer-events-none"></div>
            <div class="absolute bottom-0 left-1/3 w-64 h-32 rounded-full bg-cyan-500/10 blur-2xl pointer-events-none"></div>

            <!-- Top Breadcrumb Bar -->
            <header class="h-14 px-6 lg:px-8 border-b border-white/[0.08] flex items-center justify-between relative z-30">
                <div class="flex items-center gap-2 text-xs">
                    <span class="text-slate-400 font-medium">Administrator</span>
                    <i class="fa-solid fa-chevron-right text-[9px] text-slate-600"></i>
                    <span class="text-indigo-300 font-semibold">Master Infrastruktur SPKLU</span>
                </div>

                <div class="flex items-center gap-2.5">
                    <!-- LONCENG & DROPDOWN NOTIFIKASI -->
                    <div class="relative" id="notifDropdownWrapper">
                        <button type="button"
                                id="notifBellBtn"
                                onclick="toggleNotifDropdown(event)"
                                aria-expanded="false"
                                class="relative w-8 h-8 rounded-xl bg-white/[0.08] hover:bg-white/[0.15] border border-white/10 text-slate-200 flex items-center justify-center text-xs transition cursor-pointer">
                            <i class="fa-regular fa-bell"></i>
                            <span id="notifBadgeCount"
                                  class="{{ $unreadNotifCount > 0 ? 'inline-flex' : 'hidden' }} -top-1 -right-1 absolute min-w-[17px] h-[17px] px-1 rounded-full bg-rose-600 text-white font-mono-num text-[10px] font-bold items-center justify-center ring-2 ring-[#111C35]">
                                {{ $unreadNotifCount > 99 ? '99+' : $unreadNotifCount }}
                            </span>
                        </button>

                        <div id="notifDropdownMenu"
                             class="hidden absolute right-0 mt-2 w-80 sm:w-96 bg-white text-slate-800 rounded-2xl border border-slate-200 shadow-xl z-50 overflow-hidden text-xs">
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

                    <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-white/[0.07] border border-white/10 text-[11px] text-slate-200 font-medium">
                        <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
                        <span>Jaringan Wilayah DIY & Jateng</span>
                    </span>
                </div>
            </header>

            <!-- Hero Title & Primary CTA -->
            <div class="px-6 lg:px-8 pt-6 max-w-7xl mx-auto flex flex-col md:flex-row md:items-center justify-between gap-4 relative z-10">
                <div>
                    <div class="inline-flex items-center gap-2 px-2.5 py-1 rounded-md bg-indigo-500/20 border border-indigo-400/25 text-indigo-200 text-[11px] font-semibold mb-2">
                        <i class="fa-solid fa-satellite-dish text-[10px] text-cyan-300"></i>
                        <span>Sinkronisasi Titik GPS & Kapasitas Cabang</span>
                    </div>
                    <h1 class="text-2xl font-extrabold tracking-tight text-white">Manajemen Master Stasiun SPKLU</h1>
                    <p class="text-xs text-slate-300/90 mt-1 max-w-2xl">
                        Atur lokasi cabang pengisian daya, koordinat peta aplikasi pengemudi, jam operasional, serta alokasi operator lapangan.
                    </p>
                </div>

                <button type="button" onclick="openAddModal()"
                        class="inline-flex items-center justify-center gap-2.5 px-5 py-3 rounded-xl bg-gradient-to-r from-indigo-500 to-blue-500 hover:from-indigo-400 hover:to-blue-400 text-white text-xs font-bold shadow-lg shadow-indigo-950/60 border border-white/15 transition cursor-pointer shrink-0">
                    <i class="fa-solid fa-plus text-xs"></i>
                    <span>Tambah SPKLU Baru</span>
                </button>
            </div>
        </div>

        <!-- MAIN CONTENT -->
        <main class="flex-1 px-6 lg:px-8 pb-10 max-w-7xl w-full mx-auto space-y-6">

            <!-- 4 KARTU KPI BERTINGKAT (OVERLAPPING HEADER) -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 -mt-8 relative z-20">
                <!-- Card 1: Total Cabang -->
                <div class="bg-white rounded-2xl border border-slate-200/80 border-t-4 border-t-indigo-600 p-5 shadow-[0_8px_24px_-6px_rgba(15,23,42,0.08)]">
                    <div class="flex items-start justify-between">
                        <div>
                            <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Total Cabang</p>
                            <p class="font-mono-num text-2xl font-extrabold text-slate-900 mt-1.5">{{ $totalStasiun }} <span class="text-xs font-semibold text-slate-500">Lokasi</span></p>
                        </div>
                        <div class="w-10 h-10 rounded-xl bg-indigo-50 border border-indigo-100 text-indigo-600 flex items-center justify-center text-sm">
                            <i class="fa-solid fa-building-bolt"></i>
                        </div>
                    </div>
                    <div class="mt-3 pt-2.5 border-t border-slate-100 flex items-center justify-between text-[11px]">
                        <span class="text-slate-500">Cakupan Wilayah</span>
                        <span class="font-bold text-indigo-700 bg-indigo-50 px-2 py-0.5 rounded">{{ $availableCities->count() }} Kab / Kota</span>
                    </div>
                </div>

                <!-- Card 2: Stasiun Aktif -->
                <div class="bg-white rounded-2xl border border-slate-200/80 border-t-4 border-t-emerald-500 p-5 shadow-[0_8px_24px_-6px_rgba(15,23,42,0.08)]">
                    <div class="flex items-start justify-between">
                        <div>
                            <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Operasional Penuh</p>
                            <p class="font-mono-num text-2xl font-extrabold text-slate-900 mt-1.5">{{ $countAktif }} <span class="text-xs font-semibold text-slate-500">Stasiun</span></p>
                        </div>
                        <div class="w-10 h-10 rounded-xl bg-emerald-50 border border-emerald-100 text-emerald-600 flex items-center justify-center text-sm">
                            <i class="fa-solid fa-circle-check"></i>
                        </div>
                    </div>
                    <div class="mt-3 pt-2.5 border-t border-slate-100 flex items-center justify-between text-[11px]">
                        <span class="text-slate-500">Maintenance / Nonaktif</span>
                        <span class="font-bold text-amber-700 bg-amber-50 px-2 py-0.5 rounded">{{ $countMaintenance + $countNonaktif }} Cabang</span>
                    </div>
                </div>

                <!-- Card 3: Kapasitas Port -->
                <div class="bg-white rounded-2xl border border-slate-200/80 border-t-4 border-t-sky-500 p-5 shadow-[0_8px_24px_-6px_rgba(15,23,42,0.08)]">
                    <div class="flex items-start justify-between">
                        <div>
                            <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Kesiapan Port</p>
                            <p class="font-mono-num text-2xl font-extrabold text-slate-900 mt-1.5">{{ $portTersedia }}<span class="text-sm font-semibold text-slate-400">/{{ $totalPort }}</span></p>
                        </div>
                        <div class="w-10 h-10 rounded-xl bg-sky-50 border border-sky-100 text-sky-600 flex items-center justify-center text-sm">
                            <i class="fa-solid fa-plug-circle-bolt"></i>
                        </div>
                    </div>
                    <div class="mt-3 pt-2.5 border-t border-slate-100">
                        <div class="flex items-center justify-between text-[11px] mb-1">
                            <span class="text-slate-500">Port Siap Pakai</span>
                            <span class="font-mono-num font-bold text-sky-700">{{ $persenPort }}%</span>
                        </div>
                        <div class="w-full h-1.5 bg-slate-100 rounded-full overflow-hidden">
                            <div class="h-full bg-gradient-to-r from-sky-500 to-indigo-500 rounded-full" style="width: {{ $persenPort }}%"></div>
                        </div>
                    </div>
                </div>

                <!-- Card 4: Penugasan Operator -->
                <div class="bg-white rounded-2xl border border-slate-200/80 border-t-4 border-t-amber-500 p-5 shadow-[0_8px_24px_-6px_rgba(15,23,42,0.08)]">
                    <div class="flex items-start justify-between">
                        <div>
                            <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Operator Cabang</p>
                            <p class="font-mono-num text-2xl font-extrabold text-slate-900 mt-1.5">{{ $operatorTerisi }}<span class="text-sm font-semibold text-slate-400">/{{ $totalStasiun }}</span></p>
                        </div>
                        <div class="w-10 h-10 rounded-xl bg-amber-50 border border-amber-100 text-amber-600 flex items-center justify-center text-sm">
                            <i class="fa-solid fa-user-shield"></i>
                        </div>
                    </div>
                    <div class="mt-3 pt-2.5 border-t border-slate-100 flex items-center justify-between text-[11px]">
                        <span class="text-slate-500">Status PIC Lapangan</span>
                        @if($totalStasiun - $operatorTerisi > 0)
                            <span class="font-bold text-rose-700 bg-rose-50 px-2 py-0.5 rounded">{{ $totalStasiun - $operatorTerisi }} Belum Terisi</span>
                        @else
                            <span class="font-bold text-emerald-700 bg-emerald-50 px-2 py-0.5 rounded">Lengkap</span>
                        @endif
                    </div>
                </div>
            </div>

            <!-- NOTIFIKASI SUKSES / ERROR VALIDASI -->
            @if(session('success'))
                <div class="px-4 py-3.5 bg-emerald-950 text-emerald-100 border border-emerald-700/70 rounded-xl flex items-center justify-between text-xs font-medium shadow-md">
                    <div class="flex items-center gap-2.5">
                        <span class="w-6 h-6 rounded-lg bg-emerald-500/20 text-emerald-400 flex items-center justify-center">
                            <i class="fa-solid fa-check"></i>
                        </span>
                        <span>{{ session('success') }}</span>
                    </div>
                    <button onclick="this.parentElement.remove()" class="text-emerald-400 hover:text-white cursor-pointer">
                        <i class="fa-solid fa-xmark"></i>
                    </button>
                </div>
            @endif

            @if(session('error'))
                <div class="px-4 py-3.5 bg-rose-50 text-rose-800 border border-rose-200 rounded-xl flex items-center justify-between text-xs font-medium">
                    <div class="flex items-center gap-2.5">
                        <i class="fa-solid fa-circle-exclamation text-rose-600"></i>
                        <span>{{ session('error') }}</span>
                    </div>
                    <button onclick="this.parentElement.remove()" class="text-rose-500 hover:text-rose-800 cursor-pointer">
                        <i class="fa-solid fa-xmark"></i>
                    </button>
                </div>
            @endif

            @if($errors->any())
                <div class="px-4 py-3.5 bg-rose-50 text-rose-800 border border-rose-200 rounded-xl flex items-center justify-between text-xs font-medium">
                    <div class="flex items-center gap-2.5">
                        <i class="fa-solid fa-circle-exclamation text-rose-600"></i>
                        <span>{{ $errors->first() }}</span>
                    </div>
                    <button onclick="this.parentElement.remove()" class="text-rose-500 hover:text-rose-800 cursor-pointer">
                        <i class="fa-solid fa-xmark"></i>
                    </button>
                </div>
            @endif

            <!-- PANEL TABEL UTAMA DENGAN INTEGRATED TOOLBAR -->
            <div class="bg-white rounded-2xl border border-slate-200/90 shadow-[0_6px_24px_-6px_rgba(15,23,42,0.07)] overflow-hidden">

                <!-- Toolbar Atas: Tab Status & Pencarian -->
                <div class="p-4 lg:p-5 bg-slate-50/80 border-b border-slate-200/80 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                    <!-- Tab Pills Status -->
                    <div class="flex flex-wrap items-center gap-1.5 bg-slate-200/70 p-1 rounded-xl w-fit">
                        <button type="button" onclick="setStatusTab('', this)"
                                class="status-tab active-tab px-3 py-1.5 rounded-lg text-xs font-bold bg-slate-900 text-white shadow-xs transition cursor-pointer">
                            Semua <span class="ml-1 px-1.5 py-0.2 rounded bg-white/15 text-[10px]">{{ $totalStasiun }}</span>
                        </button>
                        <button type="button" onclick="setStatusTab('Aktif', this)"
                                class="status-tab px-3 py-1.5 rounded-lg text-xs font-semibold text-slate-600 hover:text-slate-900 transition cursor-pointer">
                            Aktif <span class="ml-1 px-1.5 py-0.2 rounded bg-emerald-100 text-emerald-800 text-[10px]">{{ $countAktif }}</span>
                        </button>
                        <button type="button" onclick="setStatusTab('Maintenance Parsial', this)"
                                class="status-tab px-3 py-1.5 rounded-lg text-xs font-semibold text-slate-600 hover:text-slate-900 transition cursor-pointer">
                            Maintenance <span class="ml-1 px-1.5 py-0.2 rounded bg-amber-100 text-amber-800 text-[10px]">{{ $countMaintenance }}</span>
                        </button>
                        <button type="button" onclick="setStatusTab('Nonaktif', this)"
                                class="status-tab px-3 py-1.5 rounded-lg text-xs font-semibold text-slate-600 hover:text-slate-900 transition cursor-pointer">
                            Nonaktif <span class="ml-1 px-1.5 py-0.2 rounded bg-rose-100 text-rose-800 text-[10px]">{{ $countNonaktif }}</span>
                        </button>
                    </div>

                    <!-- Search & Filter Kota -->
                    <div class="flex flex-wrap items-center gap-2.5">
                        <div class="relative w-full sm:w-64">
                            <i class="fa-solid fa-magnifying-glass text-slate-400 text-xs absolute left-3.5 top-1/2 -translate-y-1/2"></i>
                            <input type="text" id="searchInput" onkeyup="filterStations()"
                                   placeholder="Cari stasiun, alamat, operator..."
                                   class="w-full pl-9 pr-3.5 py-2 bg-white border border-slate-200 rounded-xl text-xs text-slate-800 shadow-2xs focus:outline-none focus:ring-2 focus:ring-indigo-500/30 focus:border-indigo-50">
                        </div>

                        <select id="cityFilter" onchange="filterStations()"
                                class="px-3.5 py-2 bg-white border border-slate-200 rounded-xl text-xs font-medium text-slate-700 shadow-2xs focus:outline-none focus:ring-2 focus:ring-indigo-500/30 focus:border-indigo-500 cursor-pointer">
                            <option value="">Semua Wilayah</option>
                            @foreach($availableCities as $city)
                                <option value="{{ $city }}">{{ $city }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <!-- Tabel Data -->
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-slate-900 text-slate-300 text-[11px] font-bold uppercase tracking-wider">
                                <th class="py-3.5 px-6">Cabang Stasiun SPKLU</th>
                                <th class="py-3.5 px-4">Wilayah & Koordinat GPS</th>
                                <th class="py-3.5 px-4">Operator PIC</th>
                                <th class="py-3.5 px-4">Kapasitas Port</th>
                                <th class="py-3.5 px-4">Status & Jam</th>
                                <th class="py-3.5 px-6 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-xs">
                            @forelse($stationsList as $st)
                                @php
                                    $pct = $st['total_port'] > 0 ? round(($st['port_tersedia'] / $st['total_port']) * 100) : 0;
                                    $barColor = $pct === 100 ? 'bg-emerald-500' : ($pct > 0 ? 'bg-amber-500' : 'bg-rose-500');
                                    $destroyUrl = str_replace('__ID__', (string) $st['id'], $destroyTemplate);
                                @endphp
                                <tr class="station-row hover:bg-indigo-50/40 transition group"
                                    data-search="{{ strtolower($st['nama'] . ' ' . $st['alamat'] . ' ' . ($st['operator'] ?? '')) }}"
                                    data-city="{{ $st['kota'] }}"
                                    data-status="{{ $st['status'] }}">

                                    <!-- Kolom 1: Identitas Stasiun -->
                                    <td class="py-4 px-6 max-w-sm">
                                        <div class="flex items-start gap-3">
                                            <div class="w-9 h-9 rounded-xl bg-gradient-to-br from-slate-800 to-indigo-900 text-cyan-300 flex items-center justify-center text-xs font-bold shrink-0 mt-0.5 shadow-xs">
                                                <i class="fa-solid fa-charging-station"></i>
                                            </div>
                                            <div>
                                                <p class="font-bold text-slate-900 text-[13px] group-hover:text-indigo-700 transition">{{ $st['nama'] }}</p>
                                                <p class="text-[11px] text-slate-500 mt-0.5 leading-relaxed">{{ $st['alamat'] }}</p>
                                                <span class="inline-flex items-center gap-1 mt-1.5 text-[10px] font-bold px-2 py-0.5 rounded-md bg-indigo-50 text-indigo-700 border border-indigo-100">
                                                    <i class="fa-solid fa-bolt text-[9px] text-amber-500"></i>
                                                    {{ $st['daya_max'] }}
                                                </span>
                                            </div>
                                        </div>
                                    </td>

                                    <!-- Kolom 2: Wilayah & GPS -->
                                    <td class="py-4 px-4 whitespace-nowrap">
                                        <span class="inline-flex items-center gap-1.5 font-bold text-slate-800">
                                            <i class="fa-solid fa-location-dot text-rose-500 text-[11px]"></i>
                                            {{ $st['kota'] }}
                                        </span>
                                        <button type="button"
                                                onclick="copyCoords('{{ $st['latitude'] }}, {{ $st['longitude'] }}', this)"
                                                title="Klik untuk menyalin koordinat GPS"
                                                class="mt-1.5 flex items-center gap-1.5 font-mono-num text-[11px] text-slate-600 hover:text-indigo-700 bg-slate-100 hover:bg-indigo-50 px-2.5 py-1 rounded-lg border border-slate-200/90 hover:border-indigo-200 transition cursor-pointer">
                                            <span>{{ $st['latitude'] }}, {{ $st['longitude'] }}</span>
                                            <i class="fa-regular fa-copy text-[10px] text-slate-400"></i>
                                        </button>
                                    </td>

                                    <!-- Kolom 3: Operator -->
                                    <td class="py-4 px-4 whitespace-nowrap">
                                        @if(!empty($st['operator']) && $st['operator'] !== 'Belum Ditugaskan')
                                            <div class="flex items-center gap-2.5">
                                                <div class="w-7 h-7 rounded-lg bg-gradient-to-br from-indigo-500 to-blue-600 text-white font-bold text-[10px] flex items-center justify-center shrink-0 shadow-2xs">
                                                    {{ strtoupper(substr($st['operator'], 0, 2)) }}
                                                </div>
                                                <div>
                                                    <p class="font-bold text-slate-800">{{ $st['operator'] }}</p>
                                                    <p class="text-[10px] text-slate-400">Operator Aktif</p>
                                                </div>
                                            </div>
                                        @else
                                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-amber-50 border border-amber-200/90 text-amber-800 text-[11px] font-semibold">
                                                <i class="fa-solid fa-user-clock text-[10px]"></i>
                                                Belum Ditugaskan
                                            </span>
                                        @endif
                                    </td>

                                    <!-- Kolom 4: Kapasitas Port + Progress Bar -->
                                    <td class="py-4 px-4 whitespace-nowrap">
                                        <div class="w-28">
                                            <div class="flex items-baseline justify-between mb-1">
                                                <span class="font-mono-num font-extrabold text-slate-900">{{ $st['port_tersedia'] }}/{{ $st['total_port'] }}</span>
                                                <span class="text-[10px] font-semibold text-slate-400">Unit</span>
                                            </div>
                                            <div class="w-full h-1.5 bg-slate-100 rounded-full overflow-hidden">
                                                <div class="h-full {{ $barColor }} rounded-full" style="width: {{ $pct }}%"></div>
                                            </div>
                                        </div>
                                    </td>

                                    <!-- Kolom 5: Status & Jam Operasional -->
                                    <td class="py-4 px-4 whitespace-nowrap">
                                        @if($st['status'] === 'Aktif')
                                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span> Aktif
                                            </span>
                                        @elseif($st['status'] === 'Maintenance Parsial')
                                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-bold bg-amber-50 text-amber-700 border border-amber-200">
                                                <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span> Maintenance
                                            </span>
                                        @else
                                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-bold bg-rose-50 text-rose-700 border border-rose-200">
                                                <span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span> Nonaktif
                                            </span>
                                        @endif
                                        <p class="font-mono-num text-[11px] text-slate-500 mt-1.5">
                                            <i class="fa-regular fa-clock text-slate-400 mr-1"></i>{{ $st['jam_ops'] }}
                                        </p>
                                    </td>

                                    <!-- Kolom 6: Aksi -->
                                    <td class="py-4 px-6 text-right whitespace-nowrap">
                                        <div class="inline-flex items-center gap-1.5">
                                            <button type="button"
                                                    data-station="{{ e(json_encode($st)) }}"
                                                    onclick="openEditModal(this)"
                                                    class="px-3 py-1.5 rounded-lg bg-slate-900 hover:bg-indigo-600 text-white text-[11px] font-semibold shadow-2xs transition cursor-pointer">
                                                <i class="fa-solid fa-pen-to-square mr-1"></i> Edit
                                            </button>

                                            <form method="POST" action="{{ $destroyUrl }}"
                                                  onsubmit="return confirm('Arsipkan cabang {{ addslashes($st['nama']) }}?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit"
                                                        title="Arsipkan Stasiun"
                                                        class="p-1.5 rounded-lg bg-slate-100 hover:bg-rose-600 text-slate-500 hover:text-white border border-slate-200 hover:border-rose-600 text-[11px] transition cursor-pointer">
                                                    <i class="fa-solid fa-trash-can"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="py-12 px-6 text-center text-slate-400">
                                        <i class="fa-solid fa-charging-station text-2xl mb-2 block text-slate-300"></i>
                                        <p class="font-semibold text-slate-600">Belum ada data stasiun SPKLU</p>
                                        <p class="text-[11px] mt-0.5">Klik tombol "Tambah SPKLU Baru" untuk menambahkan cabang pertama.</p>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <!-- Footer Tabel -->
                <div class="px-6 py-3.5 bg-slate-50 border-t border-slate-200/80 flex items-center justify-between text-xs text-slate-500">
                    <span>Menampilkan <strong id="visibleCount" class="text-slate-900 font-bold">{{ $totalStasiun }}</strong> dari {{ $totalStasiun }} stasiun SPKLU</span>
                    <span class="text-[11px] text-slate-400">Klik koordinat GPS untuk menyalin lokasi</span>
                </div>
            </div>
        </main>
    </div>

    <!-- MODAL TAMBAH / EDIT SPKLU -->
    <div id="stationModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-950/70 backdrop-blur-xs p-4">
        <div class="bg-white rounded-2xl border border-slate-200 shadow-2xl w-full max-w-xl overflow-hidden">
            <div class="px-6 py-4 bg-gradient-to-r from-slate-900 via-slate-800 to-indigo-950 text-white flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <div class="w-9 h-9 rounded-xl bg-indigo-500/25 border border-indigo-400/30 text-cyan-300 flex items-center justify-center text-sm">
                        <i class="fa-solid fa-charging-station"></i>
                    </div>
                    <div>
                        <h3 id="modalTitle" class="text-sm font-bold">Tambah Cabang SPKLU Baru</h3>
                        <p class="text-[11px] text-slate-300">Data lokasi dan koordinat GPS akan tampil di peta pengemudi</p>
                    </div>
                </div>
                <button type="button" onclick="closeModal()" class="text-slate-400 hover:text-white cursor-pointer">
                    <i class="fa-solid fa-xmark text-base"></i>
                </button>
            </div>

            <form id="stationForm" method="POST" action="{{ $urlStore }}" class="p-6 space-y-4 text-xs">
                @csrf
                <input type="hidden" name="_method" id="formMethod" value="POST">

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div class="sm:col-span-2">
                        <label class="block font-bold text-slate-700 mb-1.5">Nama Stasiun SPKLU <span class="text-rose-500">*</span></label>
                        <input type="text" name="nama" id="fieldNama" required placeholder="Contoh: SPKLU PLN ULP Bantul"
                               class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500/30 focus:border-indigo-500">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1.5">Kota / Kabupaten <span class="text-rose-500">*</span></label>
                        <input type="text" name="kota" id="fieldKota" required placeholder="Contoh: Bantul"
                               class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500/30 focus:border-indigo-500">
                    </div>
                </div>

                <div>
                    <label class="block font-bold text-slate-700 mb-1.5">Alamat Lengkap <span class="text-rose-500">*</span></label>
                    <textarea name="alamat" id="fieldAlamat" rows="2" required placeholder="Masukkan nama jalan, kecamatan, dan kota..."
                              class="w-full px-3.5 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500/30 focus:border-indigo-500"></textarea>
                </div>

                <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200/80 space-y-3">
                    <div class="flex items-center justify-between">
                        <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500">
                            <i class="fa-solid fa-map-pin text-rose-500 mr-1"></i> Koordinat Peta (Leaflet GPS)
                        </span>
                        <span class="text-[10px] text-slate-400">Format Desimal</span>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block font-semibold text-slate-600 mb-1">Latitude *</label>
                            <input type="text" name="latitude" id="fieldLat" required placeholder="-7.782921"
                                   class="w-full px-3 py-2 font-mono-num bg-white border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500/30">
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-600 mb-1">Longitude *</label>
                            <input type="text" name="longitude" id="fieldLng" required placeholder="110.367085"
                                   class="w-full px-3 py-2 font-mono-num bg-white border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500/30">
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block font-bold text-slate-700 mb-1.5">Jam Operasional *</label>
                        <input type="text" name="jam_ops" id="fieldJam" value="24 Jam" required
                               class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500/30">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1.5">Status Operasional *</label>
                        <select name="status" id="fieldStatus"
                                class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500/30 cursor-pointer">
                            <option value="Aktif">Aktif</option>
                            <option value="Maintenance Parsial">Maintenance Parsial</option>
                            <option value="Nonaktif">Nonaktif</option>
                        </select>
                    </div>
                </div>

                <div class="pt-3 border-t border-slate-100 flex justify-end gap-2.5">
                    <button type="button" onclick="closeModal()"
                            class="px-4 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold transition cursor-pointer">
                        Batal
                    </button>
                    <button type="submit" id="modalSubmitBtn"
                            class="px-5 py-2.5 rounded-xl bg-gradient-to-r from-indigo-600 to-blue-600 hover:from-indigo-500 hover:to-blue-500 text-white font-bold shadow-md transition cursor-pointer">
                        Simpan SPKLU
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        const stationStoreUrl = @json($urlStore);
        const stationUpdateTemplate = @json($updateTemplate);
        let currentStatusTab = '';

        function setStatusTab(status, btn) {
            currentStatusTab = status;
            document.querySelectorAll('.status-tab').forEach(el => {
                el.classList.remove('bg-slate-900', 'text-white', 'font-bold', 'shadow-xs');
                el.classList.add('text-slate-600', 'font-semibold');
            });
            btn.classList.remove('text-slate-600', 'font-semibold');
            btn.classList.add('bg-slate-900', 'text-white', 'font-bold', 'shadow-xs');
            filterStations();
        }

        function filterStations() {
            const keyword = document.getElementById('searchInput').value.toLowerCase();
            const city    = document.getElementById('cityFilter').value;
            let count     = 0;

            document.querySelectorAll('.station-row').forEach(row => {
                const show = row.dataset.search.includes(keyword)
                          && (!city || row.dataset.city === city)
                          && (!currentStatusTab || row.dataset.status === currentStatusTab);
                row.style.display = show ? '' : 'none';
                if (show) count++;
            });
            document.getElementById('visibleCount').textContent = count;
        }

        function copyCoords(text, btn) {
            navigator.clipboard.writeText(text);
            const originalHTML = btn.innerHTML;
            btn.innerHTML = '<span class="text-emerald-600 font-bold">Tersalin!</span> <i class="fa-solid fa-check text-emerald-600 text-[10px]"></i>';
            setTimeout(() => { btn.innerHTML = originalHTML; }, 1400);
        }

        function openAddModal() {
            document.getElementById('modalTitle').textContent = 'Tambah Cabang SPKLU Baru';
            document.getElementById('modalSubmitBtn').textContent = 'Simpan SPKLU';
            document.getElementById('stationForm').action = stationStoreUrl;
            document.getElementById('formMethod').value = 'POST';
            ['fieldNama', 'fieldKota', 'fieldAlamat', 'fieldLat', 'fieldLng'].forEach(id => document.getElementById(id).value = '');
            document.getElementById('fieldJam').value = '24 Jam';
            document.getElementById('fieldStatus').value = 'Aktif';
            document.getElementById('stationModal').classList.replace('hidden', 'flex');
        }

        function openEditModal(btn) {
            const st = JSON.parse(btn.getAttribute('data-station'));
            document.getElementById('modalTitle').textContent = 'Edit Data SPKLU';
            document.getElementById('modalSubmitBtn').textContent = 'Perbarui SPKLU';
            document.getElementById('stationForm').action = stationUpdateTemplate.replace('__ID__', st.id);
            document.getElementById('formMethod').value = 'PUT';
            document.getElementById('fieldNama').value = st.nama;
            document.getElementById('fieldKota').value = st.kota;
            document.getElementById('fieldAlamat').value = st.alamat;
            document.getElementById('fieldLat').value = st.latitude;
            document.getElementById('fieldLng').value = st.longitude;
            document.getElementById('fieldJam').value = st.jam_ops;
            document.getElementById('fieldStatus').value = st.status;
            document.getElementById('stationModal').classList.replace('hidden', 'flex');
        }

        function closeModal() {
            document.getElementById('stationModal').classList.replace('flex', 'hidden');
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