<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Audit Log — EVChargeHub Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=JetBrains+Mono:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, sans-serif;
            -webkit-font-smoothing: antialiased;
            background-color: #EEF2F6;
        }
        .font-mono-num {
            font-family: 'JetBrains Mono', monospace;
            font-variant-numeric: tabular-nums;
        }
    </style>
</head>
<body class="text-slate-800 h-screen overflow-hidden flex">

    @php
        use App\Models\NotificationLog;
        use Illuminate\Support\Facades\Auth;
        use Illuminate\Support\Facades\Route;
        use Illuminate\Support\Facades\Schema;
        use Carbon\Carbon;

        $urlDashboard = Route::has('admin.dashboard') ? route('admin.dashboard') : '#';
        $urlStations  = Route::has('admin.stations.index') ? route('admin.stations.index') : '#';
        $urlUsers     = Route::has('admin.users.index') ? route('admin.users.index') : '#';
        $urlFinance   = Route::has('admin.finance.index') ? route('admin.finance.index') : '#';
        $urlAudit     = Route::has('admin.audit.index') ? route('admin.audit.index') : '#';
        $urlExport    = Route::has('admin.audit.export') ? route('admin.audit.export') : '#';

        $rawLogs = $logs ?? $auditLogs ?? $aktivitas ?? [];

        $logsList = collect($rawLogs)->map(function ($item, $idx) {
            $l = is_object($item) && method_exists($item, 'toArray') ? $item->toArray() : (array) $item;
            $idLog = $l['id_log'] ?? $l['id'] ?? ($idx + 1);
            $rawTime = $l['created_at'] ?? $l['waktu'] ?? now();
            $dt = Carbon::parse($rawTime);

            $kategori = $l['kategori'] ?? 'Sistem';
            $tingkat  = $l['tingkat'] ?? match ($kategori) {
                'Keamanan'  => 'Kritis',
                'Tarif'     => 'Peringatan',
                'Pengguna'  => 'Peringatan',
                default     => 'Info',
            };

            return array_merge($l, [
                'id_log'      => $idLog,
                'kode_log'    => $l['kode_log'] ?? ('AUD-' . str_pad((string) $idLog, 5, '0', STR_PAD_LEFT)),
                'waktu_fmt'   => $l['waktu'] ?? $dt->format('d M Y, H:i:s'),
                'tanggal_iso' => $dt->format('Y-m-d'),
                'aktor_nama'  => $l['aktor_nama'] ?? $l['nama_aktor'] ?? $l['pengguna'] ?? 'Sistem Otomatis',
                'aktor_email' => $l['aktor_email'] ?? $l['email'] ?? 'system@evchargehub.id',
                'aktor_peran' => $l['aktor_peran'] ?? $l['peran'] ?? 'Sistem',
                'kategori'    => $kategori,
                'tingkat'     => $tingkat,
                'aksi'        => $l['aksi'] ?? $l['aktivitas'] ?? 'Aktivitas Tercatat',
                'target'      => $l['target'] ?? $l['objek'] ?? '-',
                'deskripsi'   => $l['deskripsi'] ?? $l['detail'] ?? $l['keterangan'] ?? 'Peristiwa tercatat pada log audit sistem.',
                'ip_address'  => $l['ip_address'] ?? $l['ip'] ?? '127.0.0.1',
                'user_agent'  => $l['user_agent'] ?? 'Web Console / Laravel App',
                'perubahan'   => $l['perubahan'] ?? $l['metadata'] ?? null,
            ]);
        });

        $totalLogs     = $logsList->count();
        $todayIso      = Carbon::now()->format('Y-m-d');
        $countToday    = $logsList->where('tanggal_iso', $todayIso)->count();
        $countSecurity = $logsList->whereIn('kategori', ['Keamanan', 'Pengguna'])->count();
        $countTarif    = $logsList->where('kategori', 'Tarif')->count();
        $countKritikal = $logsList->where('tingkat', 'Kritis')->count();
        $uniqueActors  = $logsList->pluck('aktor_email')->unique()->count();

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
                   class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-slate-400 hover:text-white hover:bg-white/[0.06] text-[13px] font-medium transition">
                    <i class="fa-solid fa-charging-station w-4 text-center text-xs text-slate-400"></i>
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
                   class="relative flex items-center gap-3 px-3.5 py-2.5 rounded-xl bg-gradient-to-r from-indigo-600/90 to-blue-600/90 text-white text-[13px] font-semibold shadow-md shadow-indigo-950/80 border border-indigo-400/20">
                    <span class="absolute left-0 top-2 bottom-2 w-1 rounded-r-full bg-cyan-300"></span>
                    <i class="fa-solid fa-clipboard-check w-4 text-center text-xs text-cyan-200"></i>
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
    <div class="flex-1 h-full overflow-y-scroll flex flex-col min-w-0">

        <!-- TOP FORENSIC HEADER -->
        <header class="sticky top-0 z-20 bg-white/95 backdrop-blur-md border-b border-slate-200/90 px-6 lg:px-8 h-16 flex items-center justify-between shrink-0">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-xl bg-slate-900 text-cyan-400 flex items-center justify-center text-sm shadow-xs">
                    <i class="fa-solid fa-fingerprint"></i>
                </div>
                <div>
                    <div class="flex items-center gap-2">
                        <h1 class="text-base font-extrabold text-slate-900 tracking-tight">Audit Log & Jejak Aktivitas Sistem</h1>
                        <span class="hidden sm:inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-slate-100 border border-slate-200 text-[10px] font-mono-num font-bold text-slate-600">
                            READ-ONLY
                        </span>
                    </div>
                    <p class="text-[11px] text-slate-500 hidden sm:block">Catatan kronologis perubahan tarif, manajemen stasiun, otoritas akun, dan autentikasi</p>
                </div>
            </div>

            <div class="flex items-center gap-2.5">
                <button type="button" onclick="resetAuditFilters()"
                        class="hidden sm:inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-slate-100 hover:bg-slate-200/80 text-slate-700 text-xs font-semibold transition cursor-pointer">
                    <i class="fa-solid fa-rotate-left text-[11px] text-slate-500"></i>
                    <span>Reset Filter</span>
                </button>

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

                @if($urlExport !== '#')
                    <a href="{{ $urlExport }}"
                       class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-slate-900 hover:bg-indigo-600 text-white text-xs font-bold shadow-sm transition">
                        <i class="fa-solid fa-file-csv text-cyan-300 text-xs"></i>
                        <span>Export CSV</span>
                    </a>
                @else
                    <button type="button" onclick="exportTableCsv()"
                            class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-slate-900 hover:bg-indigo-600 text-white text-xs font-bold shadow-sm transition cursor-pointer">
                        <i class="fa-solid fa-file-csv text-cyan-300 text-xs"></i>
                        <span>Export CSV</span>
                    </button>
                @endif
            </div>
        </header>

        <!-- MAIN WORKSPACE -->
        <main class="flex-1 p-6 lg:p-8 max-w-[1440px] w-full mx-auto space-y-6">

            <!-- BARIS 1: 4 KARTU RINGKASAN AUDIT TELEMETRI -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="bg-white rounded-2xl border border-slate-200/90 p-5 shadow-2xs">
                    <div class="flex items-center justify-between">
                        <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Total Jejak Log</span>
                        <div class="w-8 h-8 rounded-lg bg-indigo-50 text-indigo-600 flex items-center justify-center text-xs">
                            <i class="fa-solid fa-list-check"></i>
                        </div>
                    </div>
                    <p class="font-mono-num text-2xl font-extrabold text-slate-900 mt-2">{{ number_format($totalLogs, 0, ',', '.') }}</p>
                    <p class="text-[11px] text-slate-500 mt-1">Dari <strong class="text-slate-700">{{ $uniqueActors }}</strong> aktor sistem tercatat</p>
                </div>

                <div class="bg-white rounded-2xl border border-slate-200/90 p-5 shadow-2xs">
                    <div class="flex items-center justify-between">
                        <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Aktivitas Hari Ini</span>
                        <div class="w-8 h-8 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center text-xs">
                            <i class="fa-solid fa-calendar-day"></i>
                        </div>
                    </div>
                    <p class="font-mono-num text-2xl font-extrabold text-slate-900 mt-2">{{ number_format($countToday, 0, ',', '.') }}</p>
                    <p class="text-[11px] text-emerald-700 font-medium mt-1">Tanggal {{ Carbon::now()->translatedFormat('d M Y') }}</p>
                </div>

                <div class="bg-white rounded-2xl border border-slate-200/90 p-5 shadow-2xs">
                    <div class="flex items-center justify-between">
                        <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Akses & Keamanan</span>
                        <div class="w-8 h-8 rounded-lg bg-amber-50 text-amber-600 flex items-center justify-center text-xs">
                            <i class="fa-solid fa-shield-halved"></i>
                        </div>
                    </div>
                    <p class="font-mono-num text-2xl font-extrabold text-slate-900 mt-2">{{ number_format($countSecurity, 0, ',', '.') }}</p>
                    <p class="text-[11px] text-slate-500 mt-1">Login, blokir akun & perubahan peran</p>
                </div>

                <div class="bg-white rounded-2xl border border-slate-200/90 p-5 shadow-2xs">
                    <div class="flex items-center justify-between">
                        <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Perubahan Tarif</span>
                        <div class="w-8 h-8 rounded-lg bg-purple-50 text-purple-600 flex items-center justify-center text-xs">
                            <i class="fa-solid fa-tags"></i>
                        </div>
                    </div>
                    <p class="font-mono-num text-2xl font-extrabold text-slate-900 mt-2">{{ number_format($countTarif, 0, ',', '.') }}</p>
                    <p class="text-[11px] text-slate-500 mt-1">Penyesuaian skema & biaya layanan</p>
                </div>
            </div>

            <!-- BARIS 2: SPLIT FORENSIC WORKSPACE (STREAM LOG KIRI + DETAIL INSPECTOR KANAN) -->
            <div class="grid grid-cols-1 xl:grid-cols-12 gap-6 items-start">

                <!-- KOLOM KIRI (8 KOLOM): FILTER & STREAM TABEL AUDIT -->
                <div class="xl:col-span-8 bg-white rounded-2xl border border-slate-200/90 shadow-2xs overflow-hidden">

                    <!-- Filter Toolbar -->
                    <div class="p-4 bg-slate-50/90 border-b border-slate-200/80 space-y-3">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            <div class="relative flex-1">
                                <i class="fa-solid fa-magnifying-glass text-slate-400 text-xs absolute left-3.5 top-1/2 -translate-y-1/2"></i>
                                <input type="text" id="auditSearch" onkeyup="filterAuditLogs()"
                                       placeholder="Cari aktor, aksi, target objek, IP address, atau deskripsi..."
                                       class="w-full pl-9 pr-3.5 py-2 bg-white border border-slate-200 rounded-xl text-xs text-slate-800 focus:outline-none focus:ring-2 focus:ring-indigo-500/30">
                            </div>

                            <div class="flex items-center gap-2">
                                <select id="categoryFilter" onchange="filterAuditLogs()"
                                        class="px-3 py-2 bg-white border border-slate-200 rounded-xl text-xs font-semibold text-slate-700 focus:outline-none focus:ring-2 focus:ring-indigo-500/30 cursor-pointer">
                                    <option value="">Semua Kategori</option>
                                    <option value="Stasiun">Stasiun SPKLU</option>
                                    <option value="Pengguna">Pengguna</option>
                                    <option value="Tarif">Tarif & Keuangan</option>
                                    <option value="Keamanan">Keamanan & Auth</option>
                                    <option value="Sistem">Sistem</option>
                                </select>

                                <input type="date" id="dateFilter" onchange="filterAuditLogs()"
                                       class="px-3 py-2 font-mono-num bg-white border border-slate-200 rounded-xl text-xs text-slate-700 focus:outline-none focus:ring-2 focus:ring-indigo-500/30">
                            </div>
                        </div>
                    </div>

                    <!-- Tabel Jejak Audit -->
                    <div class="overflow-x-auto">
                        <table id="auditTable" class="w-full text-left border-collapse">
                            <thead>
                                <tr class="bg-slate-900 text-slate-300 text-[10px] font-bold uppercase tracking-wider">
                                    <th class="py-3 px-5">Waktu & Kode</th>
                                    <th class="py-3 px-4">Aktor</th>
                                    <th class="py-3 px-4">Kategori & Aksi</th>
                                    <th class="py-3 px-5">Target</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 text-xs">
                                @forelse($logsList as $index => $log)
                                    @php
                                        $catBadge = match($log['kategori']) {
                                            'Keamanan' => 'bg-rose-50 text-rose-700 border-rose-200',
                                            'Pengguna' => 'bg-amber-50 text-amber-700 border-amber-200',
                                            'Tarif'    => 'bg-purple-50 text-purple-700 border-purple-200',
                                            'Stasiun'  => 'bg-sky-50 text-sky-700 border-sky-200',
                                            default    => 'bg-slate-100 text-slate-700 border-slate-200',
                                        };
                                    @endphp
                                    <tr onclick="selectAuditRow(this)"
                                        data-log="{{ e(json_encode($log)) }}"
                                        data-search="{{ strtolower($log['kode_log'] . ' ' . $log['aktor_nama'] . ' ' . $log['aktor_email'] . ' ' . $log['aksi'] . ' ' . $log['target'] . ' ' . $log['deskripsi'] . ' ' . $log['ip_address']) }}"
                                        data-category="{{ $log['kategori'] }}"
                                        data-date="{{ $log['tanggal_iso'] }}"
                                        class="audit-row cursor-pointer transition border-l-4 {{ $index === 0 ? 'border-l-indigo-600 bg-indigo-50/60' : 'border-l-transparent hover:bg-slate-50' }}">

                                        <!-- Kolom 1: Waktu & Kode -->
                                        <td class="py-3.5 px-5 whitespace-nowrap">
                                            <p class="font-mono-num font-bold text-slate-900 text-[11px]">{{ $log['kode_log'] }}</p>
                                            <p class="font-mono-num text-[10px] text-slate-400 mt-0.5">{{ $log['waktu_fmt'] }}</p>
                                        </td>

                                        <!-- Kolom 2: Aktor -->
                                        <td class="py-3.5 px-4">
                                            <p class="font-bold text-slate-800">{{ $log['aktor_nama'] }}</p>
                                            <p class="text-[10px] text-slate-500">{{ $log['aktor_peran'] }} • <span class="font-mono-num">{{ $log['ip_address'] }}</span></p>
                                        </td>

                                        <!-- Kolom 3: Kategori & Aksi -->
                                        <td class="py-3.5 px-4">
                                            <span class="inline-block px-2 py-0.5 rounded text-[10px] font-bold border {{ $catBadge }}">
                                                {{ $log['kategori'] }}
                                            </span>
                                            <p class="font-semibold text-slate-900 mt-1">{{ $log['aksi'] }}</p>
                                        </td>

                                        <!-- Kolom 4: Target -->
                                        <td class="py-3.5 px-5">
                                            <span class="font-mono-num text-[11px] font-semibold text-slate-700 bg-slate-100 px-2.5 py-1 rounded-lg border border-slate-200/80 inline-block max-w-[190px] truncate">
                                                {{ $log['target'] }}
                                            </span>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="py-12 px-5 text-center text-slate-400">
                                            <i class="fa-solid fa-clipboard-list text-2xl mb-2 block text-slate-300"></i>
                                            <p class="font-semibold text-slate-600">Belum ada jejak audit tercatat</p>
                                            <p class="text-[11px] mt-0.5">Setiap aksi administratif dan perubahan sistem akan terekam di sini.</p>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <!-- Footer Tabel -->
                    <div class="px-5 py-3 bg-slate-50/80 border-t border-slate-200/80 flex items-center justify-between text-[11px] text-slate-500">
                        <span>Menampilkan <strong id="visibleAuditCount" class="text-slate-900">{{ $totalLogs }}</strong> dari {{ $totalLogs }} entri log</span>
                        <span>Klik baris untuk inspeksi payload & metadata</span>
                    </div>
                </div>

                <!-- KOLOM KANAN (4 KOLOM): FORENSIC PAYLOAD INSPECTOR (STICKY) -->
                <div class="xl:col-span-4 xl:sticky xl:top-22 bg-white rounded-2xl border border-slate-200/90 shadow-sm overflow-hidden">
                    <div class="px-5 py-3.5 bg-slate-900 text-white flex items-center justify-between">
                        <span class="text-[11px] font-bold uppercase tracking-wider text-slate-300">
                            <i class="fa-solid fa-code text-cyan-400 mr-1.5"></i> Detail Forensik Log
                        </span>
                        <span id="forensicCode" class="font-mono-num text-[11px] font-bold text-cyan-300 bg-white/10 px-2 py-0.5 rounded">AUD-00001</span>
                    </div>

                    <div class="p-5 space-y-4 text-xs">
                        <div>
                            <span id="forensicCategory" class="inline-block px-2 py-0.5 rounded text-[10px] font-bold bg-indigo-50 text-indigo-700 border border-indigo-200">Sistem</span>
                            <h3 id="forensicAction" class="text-sm font-extrabold text-slate-900 mt-1.5">Aktivitas Tercatat</h3>
                            <p id="forensicTime" class="font-mono-num text-[11px] text-slate-400 mt-0.5">-</p>
                        </div>

                        <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200/80 space-y-2.5">
                            <div>
                                <p class="text-[10px] font-bold uppercase text-slate-400">Deskripsi Peristiwa</p>
                                <p id="forensicDesc" class="text-slate-700 leading-relaxed mt-0.5">-</p>
                            </div>
                            <div class="border-t border-slate-200/70 pt-2 flex justify-between gap-2">
                                <span class="text-slate-400">Objek Target</span>
                                <span id="forensicTarget" class="font-mono-num font-bold text-slate-800 text-right truncate">-</span>
                            </div>
                        </div>

                        <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200/80 space-y-2">
                            <p class="text-[10px] font-bold uppercase text-slate-400">Identitas Aktor & Koneksi</p>
                            <div class="flex justify-between gap-2">
                                <span class="text-slate-400">Nama</span>
                                <span id="forensicActor" class="font-bold text-slate-800">-</span>
                            </div>
                            <div class="flex justify-between gap-2">
                                <span class="text-slate-400">Email</span>
                                <span id="forensicEmail" class="text-slate-600 truncate">-</span>
                            </div>
                            <div class="flex justify-between gap-2">
                                <span class="text-slate-400">IP Address</span>
                                <span id="forensicIp" class="font-mono-num font-semibold text-slate-800">-</span>
                            </div>
                            <div class="pt-1">
                                <span class="text-slate-400 block text-[10px]">User Agent</span>
                                <p id="forensicUa" class="font-mono-num text-[10px] text-slate-500 break-all mt-0.5">-</p>
                            </div>
                        </div>

                        <div>
                            <p class="text-[10px] font-bold uppercase text-slate-400 mb-1.5">Snapshot Metadata / Perubahan</p>
                            <pre id="forensicMeta" class="p-3 rounded-xl bg-slate-950 text-emerald-300 font-mono-num text-[10px] overflow-x-auto max-h-40 leading-relaxed">{}</pre>
                        </div>
                    </div>
                </div>

            </div>
        </main>
    </div>

    <script>
        function selectAuditRow(row) {
            document.querySelectorAll('.audit-row').forEach(el => {
                el.classList.remove('border-l-indigo-600', 'bg-indigo-50/60');
                el.classList.add('border-l-transparent');
            });
            row.classList.remove('border-l-transparent');
            row.classList.add('border-l-indigo-600', 'bg-indigo-50/60');

            const log = JSON.parse(row.getAttribute('data-log'));
            document.getElementById('forensicCode').textContent = log.kode_log;
            document.getElementById('forensicCategory').textContent = log.kategori;
            document.getElementById('forensicAction').textContent = log.aksi;
            document.getElementById('forensicTime').textContent = log.waktu_fmt;
            document.getElementById('forensicDesc').textContent = log.deskripsi;
            document.getElementById('forensicTarget').textContent = log.target;
            document.getElementById('forensicActor').textContent = log.aktor_nama + ' (' + log.aktor_peran + ')';
            document.getElementById('forensicEmail').textContent = log.aktor_email;
            document.getElementById('forensicIp').textContent = log.ip_address;
            document.getElementById('forensicUa').textContent = log.user_agent;

            const metaContent = log.perubahan
                ? (typeof log.perubahan === 'string' ? log.perubahan : JSON.stringify(log.perubahan, null, 2))
                : JSON.stringify({
                    kode_log: log.kode_log,
                    kategori: log.kategori,
                    target: log.target,
                    ip: log.ip_address
                }, null, 2);
            document.getElementById('forensicMeta').textContent = metaContent;
        }

        function filterAuditLogs() {
            const q        = document.getElementById('auditSearch').value.toLowerCase();
            const category = document.getElementById('categoryFilter').value;
            const date     = document.getElementById('dateFilter').value;
            let count      = 0;

            document.querySelectorAll('.audit-row').forEach(row => {
                const show = row.dataset.search.includes(q)
                          && (!category || row.dataset.category === category)
                          && (!date || row.dataset.date === date);
                row.style.display = show ? '' : 'none';
                if (show) count++;
            });
            document.getElementById('visibleAuditCount').textContent = count;
        }

        function resetAuditFilters() {
            document.getElementById('auditSearch').value = '';
            document.getElementById('categoryFilter').value = '';
            document.getElementById('dateFilter').value = '';
            filterAuditLogs();
        }

        function exportTableCsv() {
            const rows = document.querySelectorAll('#auditTable tr');
            const csv = [];
            rows.forEach(tr => {
                if (tr.style.display === 'none') return;
                const cols = Array.from(tr.querySelectorAll('th, td')).map(td => {
                    const txt = td.innerText.replace(/\s+/g, ' ').trim().replace(/"/g, '""');
                    return `"${txt}"`;
                });
                csv.push(cols.join(','));
            });
            const blob = new Blob([csv.join('\n')], { type: 'text/csv;charset=utf-8;' });
            const url = URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = 'audit-log-evchargehub.csv';
            a.click();
            URL.revokeObjectURL(url);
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

        document.addEventListener('DOMContentLoaded', () => {
            const firstRow = document.querySelector('.audit-row');
            if (firstRow) selectAuditRow(firstRow);
        });
    </script>
</body>
</html>