<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen Pengguna — EVChargeHub Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=JetBrains+Mono:wght@500;600;700&display=swap" rel="stylesheet">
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
        $urlStore     = Route::has('admin.users.store') ? route('admin.users.store') : '#';
        $updateTemplate = Route::has('admin.users.update')
            ? route('admin.users.update', ['id' => '__ID__'])
            : url('/admin/users/__ID__');
        $toggleTemplate = Route::has('admin.users.toggle-status')
            ? route('admin.users.toggle-status', ['id' => '__ID__'])
            : url('/admin/users/__ID__/toggle-status');
        $destroyTemplate = Route::has('admin.users.destroy')
            ? route('admin.users.destroy', ['id' => '__ID__'])
            : url('/admin/users/__ID__');

        $usersList = collect($users ?? [])->map(function ($item) {
            $u = is_object($item) && method_exists($item, 'toArray') ? $item->toArray() : (array) $item;
            $idUser = $u['id_user'] ?? $u['id'] ?? 0;
            $terdaftar = $u['terdaftar'] ?? (!empty($u['created_at']) ? Carbon::parse($u['created_at'])->format('d M Y') : '-');
            $rawTelp = $u['nomor_telp'] ?? null;
            $nomorTelp = ($rawTelp && $rawTelp !== '-') ? $rawTelp : null;

            return array_merge($u, [
                'id_user'      => $idUser,
                'nama_lengkap' => $u['nama_lengkap'] ?? 'Pengguna',
                'email'        => $u['email'] ?? '-',
                'nomor_telp'   => $nomorTelp,
                'peran'        => $u['peran'] ?? 'Pengemudi',
                'status_akun'  => $u['status_akun'] ?? 'Aktif',
                'stasiun_id'   => $u['stasiun_id'] ?? null,
                'nama_stasiun' => $u['nama_stasiun'] ?? null,
                'jumlah_ev'    => (int) ($u['jumlah_ev'] ?? 0),
                'terdaftar'    => $terdaftar,
            ]);
        });

        $stationsList = collect($stations ?? [])->map(function ($item) {
            $st = is_object($item) && method_exists($item, 'toArray') ? $item->toArray() : (array) $item;
            return [
                'id'   => $st['id'] ?? $st['id_stasiun'] ?? 0,
                'nama' => $st['nama'] ?? $st['nama_stasiun'] ?? '-',
            ];
        });

        $totalUsers      = $usersList->count();
        $countPengemudi  = $usersList->where('peran', 'Pengemudi')->count();
        $countOperator   = $usersList->where('peran', 'Operator')->count();
        $countAdmin      = $usersList->where('peran', 'Admin')->count();
        $countAktif      = $usersList->where('status_akun', 'Aktif')->count();
        $countDiblokir   = $usersList->where('status_akun', 'Diblokir')->count();
        $countPending    = $usersList->where('status_akun', 'Belum Verifikasi')->count();
        $opBertugas      = $usersList->where('peran', 'Operator')->filter(fn ($u) => !empty($u['stasiun_id']))->count();

        $pctDriver   = $totalUsers > 0 ? round(($countPengemudi / $totalUsers) * 100) : 0;
        $pctOperator = $totalUsers > 0 ? round(($countOperator / $totalUsers) * 100) : 0;
        $pctAdmin    = $totalUsers > 0 ? max(0, 100 - $pctDriver - $pctOperator) : 0;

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
                   class="relative flex items-center gap-3 px-3.5 py-2.5 rounded-xl bg-gradient-to-r from-indigo-600/90 to-blue-600/90 text-white text-[13px] font-semibold shadow-md shadow-indigo-950/80 border border-indigo-400/20">
                    <span class="absolute left-0 top-2 bottom-2 w-1 rounded-r-full bg-cyan-300"></span>
                    <i class="fa-solid fa-users-gear w-4 text-center text-xs text-cyan-200"></i>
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
    <div class="flex-1 h-full overflow-y-scroll flex flex-col min-w-0">

        <!-- TOP STUDIO HEADER BAR (BERSIH & MODERN) -->
        <header class="sticky top-0 z-20 bg-white/95 backdrop-blur-md border-b border-slate-200/90 px-6 lg:px-8 h-16 flex items-center justify-between shrink-0">
            <div class="flex items-center gap-3.5">
                <div class="w-9 h-9 rounded-xl bg-slate-900 text-indigo-400 flex items-center justify-center text-sm shadow-xs">
                    <i class="fa-solid fa-id-card-clip"></i>
                </div>
                <div>
                    <div class="flex items-center gap-2">
                        <h1 class="text-base font-extrabold text-slate-900 tracking-tight">Direktori Pengguna & Otoritas Akses</h1>
                        <span class="hidden sm:inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-slate-100 border border-slate-200 text-[10px] font-bold uppercase tracking-wider text-slate-600">
                            IAM Control
                        </span>
                    </div>
                    <p class="text-[11px] text-slate-500 hidden sm:block">Kelola hak akses peran, penugasan operator SPKLU, dan pembatasan akun</p>
                </div>
            </div>

            <div class="flex items-center gap-2.5">
                <button type="button" onclick="resetAllFilters()"
                        class="hidden md:inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-slate-100 hover:bg-slate-200/80 text-slate-700 text-xs font-semibold transition cursor-pointer">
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

                <button type="button" onclick="openAddModal()"
                        class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-slate-900 hover:bg-indigo-600 text-white text-xs font-bold shadow-sm transition cursor-pointer">
                    <i class="fa-solid fa-user-plus text-[11px] text-cyan-300"></i>
                    <span>Tambah Staf / Operator</span>
                </button>
            </div>
        </header>

        <!-- MAIN WORKSPACE CONTENT -->
        <main class="flex-1 p-6 lg:p-8 max-w-[1440px] w-full mx-auto space-y-6">

            <!-- NOTIFIKASI SUKSES / ERROR -->
            @if(session('success'))
                <div class="px-4 py-3 bg-emerald-950 text-emerald-100 border border-emerald-700/70 rounded-xl flex items-center justify-between text-xs font-medium shadow-md">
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
                <div class="px-4 py-3 bg-rose-50 text-rose-800 border border-rose-200 rounded-xl flex items-center justify-between text-xs font-medium">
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
                <div class="px-4 py-3 bg-rose-50 text-rose-800 border border-rose-200 rounded-xl flex items-center justify-between text-xs font-medium">
                    <div class="flex items-center gap-2.5">
                        <i class="fa-solid fa-circle-exclamation text-rose-600"></i>
                        <span>{{ $errors->first() }}</span>
                    </div>
                    <button onclick="this.parentElement.remove()" class="text-rose-500 hover:text-rose-800 cursor-pointer">
                        <i class="fa-solid fa-xmark"></i>
                    </button>
                </div>
            @endif

            <!-- BARIS 1: ASYMMETRIC BENTO OVERVIEW (KOMPOSISI PERAN + SECURITY WIDGET) -->
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">

                <!-- Kiri (7 Kolom): Komposisi Peran & Quick Role Filter Tiles -->
                <div class="lg:col-span-7 bg-white rounded-2xl border border-slate-200/90 p-5 shadow-2xs flex flex-col justify-between">
                    <div class="flex items-center justify-between gap-4">
                        <div>
                            <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Distribusi Akun Terdaftar</p>
                            <div class="flex items-baseline gap-2.5 mt-1">
                                <span class="font-mono-num text-2xl font-extrabold text-slate-900">{{ $totalUsers }}</span>
                                <span class="text-xs font-medium text-slate-500">Total identitas aktif dalam sistem</span>
                            </div>
                        </div>
                        <button type="button" onclick="setRoleFilter('', null)"
                                class="text-[11px] font-bold text-indigo-600 hover:text-indigo-800 bg-indigo-50 hover:bg-indigo-100 px-3 py-1.5 rounded-lg transition cursor-pointer">
                            Tampilkan Semua ({{ $totalUsers }})
                        </button>
                    </div>

                    <!-- Segmented Proportion Bar -->
                    <div class="my-4">
                        <div class="w-full h-2.5 bg-slate-100 rounded-full overflow-hidden flex gap-0.5">
                            <div class="bg-sky-500 h-full transition-all" style="width: {{ $pctDriver }}%" title="Pengemudi: {{ $pctDriver }}%"></div>
                            <div class="bg-emerald-500 h-full transition-all" style="width: {{ $pctOperator }}%" title="Operator: {{ $pctOperator }}%"></div>
                            <div class="bg-indigo-600 h-full transition-all" style="width: {{ $pctAdmin }}%" title="Admin: {{ $pctAdmin }}%"></div>
                        </div>
                    </div>

                    <!-- 3 Interactive Role Filter Tiles -->
                    <div class="grid grid-cols-3 gap-3">
                        <button type="button" onclick="setRoleFilter('Pengemudi', this)"
                                class="role-tile text-left p-3 rounded-xl border border-slate-200/90 bg-slate-50/70 hover:border-sky-400 hover:bg-sky-50/50 transition cursor-pointer">
                            <div class="flex items-center justify-between">
                                <span class="w-2 h-2 rounded-full bg-sky-500"></span>
                                <span class="font-mono-num text-[10px] font-bold text-slate-400">{{ $pctDriver }}%</span>
                            </div>
                            <p class="font-mono-num text-lg font-extrabold text-slate-900 mt-1">{{ $countPengemudi }}</p>
                            <p class="text-[11px] font-semibold text-slate-600">Pengemudi EV</p>
                        </button>

                        <button type="button" onclick="setRoleFilter('Operator', this)"
                                class="role-tile text-left p-3 rounded-xl border border-slate-200/90 bg-slate-50/70 hover:border-emerald-400 hover:bg-emerald-50/50 transition cursor-pointer">
                            <div class="flex items-center justify-between">
                                <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                                <span class="font-mono-num text-[10px] font-bold text-slate-400">{{ $pctOperator }}%</span>
                            </div>
                            <p class="font-mono-num text-lg font-extrabold text-slate-900 mt-1">{{ $countOperator }}</p>
                            <p class="text-[11px] font-semibold text-slate-600">Operator Cabang</p>
                        </button>

                        <button type="button" onclick="setRoleFilter('Admin', this)"
                                class="role-tile text-left p-3 rounded-xl border border-slate-200/90 bg-slate-50/70 hover:border-indigo-400 hover:bg-indigo-50/50 transition cursor-pointer">
                            <div class="flex items-center justify-between">
                                <span class="w-2 h-2 rounded-full bg-indigo-600"></span>
                                <span class="font-mono-num text-[10px] font-bold text-slate-400">{{ $pctAdmin }}%</span>
                            </div>
                            <p class="font-mono-num text-lg font-extrabold text-slate-900 mt-1">{{ $countAdmin }}</p>
                            <p class="text-[11px] font-semibold text-slate-600">Admin Pusat</p>
                        </button>
                    </div>
                </div>

                <!-- Kanan (5 Kolom): Dark Security & Assignment Card -->
                <div class="lg:col-span-5 bg-gradient-to-br from-[#0F172A] via-[#131E38] to-[#1E1B4B] text-white rounded-2xl border border-slate-800 p-5 shadow-md flex flex-col justify-between relative overflow-hidden">
                    <div class="absolute -right-10 -bottom-10 w-40 h-40 rounded-full bg-indigo-500/15 blur-2xl pointer-events-none"></div>

                    <div class="flex items-center justify-between relative z-10">
                        <span class="inline-flex items-center gap-1.5 text-[11px] font-bold uppercase tracking-wider text-indigo-300">
                            <i class="fa-solid fa-shield-halved text-cyan-400"></i> Pengawasan Akses
                        </span>
                        <span class="text-[11px] font-semibold text-emerald-400 bg-emerald-500/15 border border-emerald-400/25 px-2.5 py-0.5 rounded-full">
                            {{ $countAktif }} Aktif
                        </span>
                    </div>

                    <div class="grid grid-cols-2 gap-3 my-4 relative z-10">
                        <div class="p-3 rounded-xl bg-white/[0.06] border border-white/10">
                            <p class="text-[10px] uppercase tracking-wider text-slate-400 font-semibold">Operator Bertugas</p>
                            <p class="font-mono-num text-xl font-extrabold text-white mt-1">{{ $opBertugas }}<span class="text-xs font-normal text-slate-400">/{{ $countOperator }} Cabang</span></p>
                        </div>
                        <div class="p-3 rounded-xl bg-white/[0.06] border border-white/10">
                            <p class="text-[10px] uppercase tracking-wider text-slate-400 font-semibold">Diblokir / Pending</p>
                            <p class="font-mono-num text-xl font-extrabold text-rose-400 mt-1">{{ $countDiblokir }} <span class="text-xs font-semibold text-amber-300">+ {{ $countPending }} OTP</span></p>
                        </div>
                    </div>

                    <div class="flex items-center justify-between gap-2 relative z-10">
                        <span class="text-[11px] text-slate-400">Filter cepat akun perlu tinjauan:</span>
                        <button type="button" onclick="filterRestricted()"
                                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-rose-500/20 hover:bg-rose-500/30 border border-rose-400/30 text-rose-200 text-[11px] font-bold transition cursor-pointer">
                            <i class="fa-solid fa-user-lock text-[10px]"></i>
                            <span>Tinjau Diblokir ({{ $countDiblokir }})</span>
                        </button>
                    </div>
                </div>
            </div>

            <!-- BARIS 2: SPLIT-VIEW WORKSPACE (DIRECTORY LIST KIRI + LIVE INSPECTOR KANAN) -->
            <div class="grid grid-cols-1 xl:grid-cols-12 gap-6 items-start">

                <!-- KOLOM KIRI (8 KOLOM): DIREKTORI PENGGUNA -->
                <div class="xl:col-span-8 bg-white rounded-2xl border border-slate-200/90 shadow-2xs overflow-hidden">

                    <!-- Filter & Search Bar -->
                    <div class="p-4 bg-slate-50/90 border-b border-slate-200/80 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div class="relative flex-1">
                            <i class="fa-solid fa-magnifying-glass text-slate-400 text-xs absolute left-3.5 top-1/2 -translate-y-1/2"></i>
                            <input type="text" id="searchInput" onkeyup="filterUsers()"
                                   placeholder="Cari nama, email, nomor telepon, atau cabang SPKLU..."
                                   class="w-full pl-9 pr-3.5 py-2 bg-white border border-slate-200 rounded-xl text-xs text-slate-800 focus:outline-none focus:ring-2 focus:ring-indigo-500/30 focus:border-indigo-500">
                        </div>

                        <div class="flex items-center gap-2">
                            <select id="roleSelect" onchange="filterUsers()"
                                    class="px-3 py-2 bg-white border border-slate-200 rounded-xl text-xs font-semibold text-slate-700 focus:outline-none focus:ring-2 focus:ring-indigo-500/30 cursor-pointer">
                                <option value="">Semua Peran</option>
                                <option value="Pengemudi">Pengemudi</option>
                                <option value="Operator">Operator</option>
                                <option value="Admin">Admin</option>
                            </select>

                            <select id="statusFilter" onchange="filterUsers()"
                                    class="px-3 py-2 bg-white border border-slate-200 rounded-xl text-xs font-semibold text-slate-700 focus:outline-none focus:ring-2 focus:ring-indigo-500/30 cursor-pointer">
                                <option value="">Semua Status</option>
                                <option value="Aktif">Aktif</option>
                                <option value="Diblokir">Diblokir</option>
                                <option value="Belum Verifikasi">Belum Verifikasi</option>
                            </select>
                        </div>
                    </div>

                    <!-- Tabel Direktori Ringkas -->
                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse">
                            <thead>
                                <tr class="border-b border-slate-200/80 bg-slate-50/40 text-[10px] font-bold uppercase tracking-wider text-slate-400">
                                    <th class="py-3 px-5">Akun Pengguna</th>
                                    <th class="py-3 px-4">Peran & Penempatan</th>
                                    <th class="py-3 px-4">Status</th>
                                    <th class="py-3 px-5 text-right">Aksi Cepat</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 text-xs">
                                @forelse($usersList as $index => $u)
                                    @php
                                        $avatarGrad = match($u['peran']) {
                                            'Admin'    => 'from-indigo-600 to-violet-600',
                                            'Operator' => 'from-emerald-600 to-teal-600',
                                            default    => 'from-sky-500 to-blue-600',
                                        };
                                        $isSelf = (Auth::user()->email ?? 'admin@evchargehub.id') === $u['email'];
                                        $toggleUrl = str_replace('__ID__', (string) $u['id_user'], $toggleTemplate);
                                    @endphp
                                    <tr onclick="selectUser(this)"
                                        data-user="{{ e(json_encode($u)) }}"
                                        data-self="{{ $isSelf ? '1' : '0' }}"
                                        data-search="{{ strtolower($u['nama_lengkap'] . ' ' . $u['email'] . ' ' . ($u['nomor_telp'] ?? '') . ' ' . ($u['nama_stasiun'] ?? '')) }}"
                                        data-role="{{ $u['peran'] }}"
                                        data-status="{{ $u['status_akun'] }}"
                                        class="user-row cursor-pointer transition border-l-4 {{ $index === 0 ? 'border-l-indigo-600 bg-indigo-50/60' : 'border-l-transparent hover:bg-slate-50' }}">

                                        <!-- Kolom 1: Identitas -->
                                        <td class="py-3.5 px-5">
                                            <div class="flex items-center gap-3">
                                                <div class="w-9 h-9 rounded-full bg-gradient-to-br {{ $avatarGrad }} text-white font-bold text-xs flex items-center justify-center shrink-0 shadow-2xs">
                                                    {{ strtoupper(substr($u['nama_lengkap'], 0, 2)) }}
                                                </div>
                                                <div class="min-w-0">
                                                    <div class="flex items-center gap-1.5">
                                                        <p class="font-bold text-slate-900 truncate">{{ $u['nama_lengkap'] }}</p>
                                                        @if($isSelf)
                                                            <span class="px-1.5 py-0.2 rounded bg-indigo-100 text-indigo-700 text-[9px] font-extrabold uppercase">Anda</span>
                                                        @endif
                                                    </div>
                                                    <p class="text-[11px] text-slate-500 truncate">{{ $u['email'] }}</p>
                                                </div>
                                            </div>
                                        </td>

                                        <!-- Kolom 2: Peran & Penugasan -->
                                        <td class="py-3.5 px-4">
                                            @if($u['peran'] === 'Admin')
                                                <span class="inline-flex items-center gap-1 text-[11px] font-bold text-indigo-700">
                                                    <i class="fa-solid fa-shield-halved text-[10px]"></i> Admin Pusat
                                                </span>
                                                <p class="text-[10px] text-slate-400 mt-0.5">Otoritas Penuh</p>
                                            @elseif($u['peran'] === 'Operator')
                                                <span class="inline-flex items-center gap-1 text-[11px] font-bold text-emerald-700">
                                                    <i class="fa-solid fa-headset text-[10px]"></i> Operator SPKLU
                                                </span>
                                                <p class="text-[10px] text-slate-500 truncate max-w-[200px] mt-0.5">
                                                    {{ $u['nama_stasiun'] ?? 'Belum ditempatkan' }}
                                                </p>
                                            @else
                                                <span class="inline-flex items-center gap-1 text-[11px] font-bold text-sky-700">
                                                    <i class="fa-solid fa-car text-[10px]"></i> Pengemudi EV
                                                </span>
                                                <p class="text-[10px] text-slate-500 mt-0.5">{{ $u['jumlah_ev'] }} Kendaraan Terdaftar</p>
                                            @endif
                                        </td>

                                        <!-- Kolom 3: Status -->
                                        <td class="py-3.5 px-4 whitespace-nowrap">
                                            @if($u['status_akun'] === 'Aktif')
                                                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span> Aktif
                                                </span>
                                            @elseif($u['status_akun'] === 'Diblokir')
                                                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-rose-50 text-rose-700 border border-rose-200">
                                                    <span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span> Diblokir
                                                </span>
                                            @else
                                                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-amber-50 text-amber-700 border border-amber-200">
                                                    <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span> Pending OTP
                                                </span>
                                            @endif
                                        </td>

                                        <!-- Kolom 4: Aksi Cepat -->
                                        <td class="py-3.5 px-5 text-right whitespace-nowrap" onclick="event.stopPropagation()">
                                            <div class="inline-flex items-center gap-1">
                                                <button type="button"
                                                        data-user="{{ e(json_encode($u)) }}"
                                                        onclick="openEditModal(this)"
                                                        class="p-1.5 rounded-lg text-slate-500 hover:text-indigo-600 hover:bg-indigo-50 transition cursor-pointer"
                                                        title="Edit Pengguna">
                                                    <i class="fa-solid fa-pen-to-square"></i>
                                                </button>

                                                @if(!$isSelf)
                                                    @if($u['status_akun'] === 'Diblokir')
                                                        <form method="POST" action="{{ $toggleUrl }}">
                                                            @csrf
                                                            @method('PATCH')
                                                            <input type="hidden" name="status_baru" value="Aktif">
                                                            <button type="submit"
                                                                    class="p-1.5 rounded-lg text-emerald-600 hover:bg-emerald-50 transition cursor-pointer"
                                                                    title="Buka Blokir Akun">
                                                                <i class="fa-solid fa-unlock"></i>
                                                            </button>
                                                        </form>
                                                    @else
                                                        <form method="POST" action="{{ $toggleUrl }}"
                                                              onsubmit="return confirm('Blokir akses login untuk {{ addslashes($u['nama_lengkap']) }}?')">
                                                            @csrf
                                                            @method('PATCH')
                                                            <input type="hidden" name="status_baru" value="Diblokir">
                                                            <button type="submit"
                                                                    class="p-1.5 rounded-lg text-amber-600 hover:bg-amber-50 transition cursor-pointer"
                                                                    title="Blokir Akun">
                                                                <i class="fa-solid fa-ban"></i>
                                                            </button>
                                                        </form>
                                                    @endif
                                                @endif
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="py-10 px-5 text-center text-slate-400">
                                            Belum ada data pengguna terdaftar.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <!-- Footer Direktori -->
                    <div class="px-5 py-3 bg-slate-50/80 border-t border-slate-200/80 flex items-center justify-between text-[11px] text-slate-500">
                        <span>Menampilkan <strong id="visibleCount" class="text-slate-900">{{ $totalUsers }}</strong> dari {{ $totalUsers }} pengguna</span>
                        <span>Klik baris untuk inspeksi detail di panel kanan <i class="fa-solid fa-arrow-right ml-1 text-slate-400"></i></span>
                    </div>
                </div>

                <!-- KOLOM KANAN (4 KOLOM): LIVE USER INSPECTOR PANEL (STICKY) -->
                <div class="xl:col-span-4 xl:sticky xl:top-22 bg-white rounded-2xl border border-slate-200/90 shadow-sm overflow-hidden">
                    <div class="px-5 py-3.5 bg-slate-900 text-white flex items-center justify-between">
                        <span class="text-[11px] font-bold uppercase tracking-wider text-slate-300">
                            <i class="fa-solid fa-magnifying-glass-chart text-cyan-400 mr-1.5"></i> Inspector Detail Akun
                        </span>
                        <span id="inspId" class="font-mono-num text-[11px] font-bold text-indigo-300 bg-white/10 px-2 py-0.5 rounded">#USR-001</span>
                    </div>

                    <div class="p-5 space-y-5">
                        <!-- Header Profil Terpilih -->
                        <div class="flex items-center gap-3.5">
                            <div id="inspAvatar" class="w-12 h-12 rounded-2xl bg-gradient-to-br from-indigo-600 to-violet-600 text-white font-extrabold text-sm flex items-center justify-center shrink-0 shadow-md">
                                AP
                            </div>
                            <div class="min-w-0 flex-1">
                                <div class="flex items-center gap-2">
                                    <h3 id="inspNama" class="text-sm font-extrabold text-slate-900 truncate">Administrator Pusat</h3>
                                    <span id="inspSelfBadge" class="px-1.5 py-0.5 rounded bg-indigo-100 text-indigo-700 text-[9px] font-extrabold uppercase">Anda</span>
                                </div>
                                <div class="flex items-center gap-2 mt-1">
                                    <span id="inspRoleBadge" class="inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-bold bg-indigo-50 text-indigo-700 border border-indigo-200">Admin</span>
                                    <span id="inspStatusBadge" class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">Aktif</span>
                                </div>
                            </div>
                        </div>

                        <!-- Metadata Grid -->
                        <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200/80 space-y-3 text-xs">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-slate-400 font-medium">Email Login</span>
                                <span id="inspEmail" class="font-semibold text-slate-800 truncate">admin@evchargehub.id</span>
                            </div>
                            <div class="border-t border-slate-200/70 pt-2.5 flex items-center justify-between gap-2">
                                <span class="text-slate-400 font-medium">Nomor Telepon</span>
                                <span id="inspTelp" class="font-mono-num font-semibold text-slate-800">-</span>
                            </div>
                            <div class="border-t border-slate-200/70 pt-2.5 flex items-center justify-between gap-2">
                                <span class="text-slate-400 font-medium">Terdaftar Sejak</span>
                                <span id="inspDate" class="font-semibold text-slate-700">-</span>
                            </div>
                            <div class="border-t border-slate-200/70 pt-2.5">
                                <span class="text-slate-400 font-medium block mb-1">Penugasan / Kepemilikan EV</span>
                                <p id="inspAssignment" class="font-bold text-slate-800 bg-white px-3 py-2 rounded-lg border border-slate-200/80 text-[11px]">
                                    Akses Pusat Seluruh Cabang SPKLU
                                </p>
                            </div>
                        </div>

                        <!-- Dock Tombol Aksi Langsung -->
                        <div class="space-y-2.5 pt-1">
                            <button type="button" id="inspEditBtn" onclick="openEditFromInspector()"
                                    class="w-full py-2.5 px-4 rounded-xl bg-slate-900 hover:bg-indigo-600 text-white text-xs font-bold shadow-xs transition flex items-center justify-center gap-2 cursor-pointer">
                                <i class="fa-solid fa-pen-to-square"></i>
                                <span>Edit Profil & Penugasan</span>
                            </button>

                            <div id="inspRestrictedActions" class="hidden grid-cols-2 gap-2">
                                <form id="inspToggleForm" method="POST" action="">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="status_baru" id="inspStatusInput" value="Diblokir">
                                    <button type="submit" id="inspToggleBtn"
                                            class="w-full py-2 px-3 rounded-xl bg-amber-50 hover:bg-amber-600 text-amber-800 hover:text-white border border-amber-200 hover:border-amber-600 text-xs font-bold transition flex items-center justify-center gap-1.5 cursor-pointer">
                                        <i class="fa-solid fa-ban"></i>
                                        <span id="inspToggleLabel">Blokir Akun</span>
                                    </button>
                                </form>

                                <form id="inspDeleteForm" method="POST" action=""
                                      onsubmit="return confirm('Arsipkan akun pengguna terpilih? Riwayat transaksi lama tetap aman.')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit"
                                            class="w-full py-2 px-3 rounded-xl bg-rose-50 hover:bg-rose-600 text-rose-700 hover:text-white border border-rose-200 hover:border-rose-600 text-xs font-bold transition flex items-center justify-center gap-1.5 cursor-pointer">
                                        <i class="fa-solid fa-trash-can"></i>
                                        <span>Arsipkan</span>
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </main>
    </div>

    <!-- MODAL TAMBAH / EDIT PENGGUNA -->
    <div id="userModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-950/70 backdrop-blur-xs p-4">
        <div class="bg-white rounded-2xl border border-slate-200 shadow-2xl w-full max-w-lg overflow-hidden">
            <div class="px-6 py-4 bg-slate-900 text-white flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <div class="w-9 h-9 rounded-xl bg-indigo-500/25 border border-indigo-400/30 text-cyan-300 flex items-center justify-center text-sm">
                        <i class="fa-solid fa-user-shield"></i>
                    </div>
                    <div>
                        <h3 id="modalTitle" class="text-sm font-bold">Tambah Staf / Operator Baru</h3>
                        <p class="text-[11px] text-slate-300">Atur kredensial login dan penugasan cabang SPKLU</p>
                    </div>
                </div>
                <button type="button" onclick="closeModal()" class="text-slate-400 hover:text-white cursor-pointer">
                    <i class="fa-solid fa-xmark text-base"></i>
                </button>
            </div>

            <form id="userForm" method="POST" action="{{ $urlStore }}" class="p-6 space-y-4 text-xs">
                @csrf
                <input type="hidden" name="_method" id="formMethod" value="POST">

                <div>
                    <label class="block font-bold text-slate-700 mb-1.5">Nama Lengkap <span class="text-rose-500">*</span></label>
                    <input type="text" name="nama_lengkap" id="fieldNama" required placeholder="Contoh: Hendra Kusuma"
                           class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500/30 focus:border-indigo-500">
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block font-bold text-slate-700 mb-1.5">Alamat Email <span class="text-rose-500">*</span></label>
                        <input type="email" name="email" id="fieldEmail" required placeholder="nama@evchargehub.id"
                               class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500/30 focus:border-indigo-500">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1.5">Nomor Telepon</label>
                        <input type="text" name="nomor_telp" id="fieldTelp" placeholder="081234567890"
                               class="w-full px-3.5 py-2.5 font-mono-num bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500/30 focus:border-indigo-500">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block font-bold text-slate-700 mb-1.5">Peran Akun <span class="text-rose-500">*</span></label>
                        <select name="peran" id="fieldPeran" onchange="toggleStationField()"
                                class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500/30 cursor-pointer">
                            <option value="Operator">Operator SPKLU</option>
                            <option value="Admin">Administrator Pusat</option>
                            <option value="Pengemudi">Pengemudi EV</option>
                        </select>
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1.5">Status Akun <span class="text-rose-500">*</span></label>
                        <select name="status_akun" id="fieldStatus"
                                class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500/30 cursor-pointer">
                            <option value="Aktif">Aktif</option>
                            <option value="Diblokir">Diblokir</option>
                            <option value="Belum Verifikasi">Belum Verifikasi</option>
                        </select>
                    </div>
                </div>

                <!-- Dropdown Penempatan Stasiun -->
                <div id="stationAssignBox" class="p-3.5 rounded-xl bg-indigo-50/70 border border-indigo-200/80 space-y-1.5">
                    <label class="block font-bold text-indigo-950">
                        <i class="fa-solid fa-charging-station text-indigo-600 mr-1"></i> Penempatan Cabang SPKLU (Operator)
                    </label>
                    <select name="stasiun_id" id="fieldStasiun"
                            class="w-full px-3.5 py-2 bg-white border border-indigo-200 rounded-lg text-slate-800 focus:outline-none focus:ring-2 focus:ring-indigo-500/30 cursor-pointer">
                        <option value="">-- Belum Ditempatkan / Pilih Cabang --</option>
                        @foreach($stationsList as $st)
                            <option value="{{ $st['id'] }}">{{ $st['nama'] }}</option>
                        @endforeach
                    </select>
                    <p class="text-[10px] text-indigo-700/80">Menentukan stasiun mana yang dikelola operator saat login.</p>
                </div>

                <div>
                    <label class="block font-bold text-slate-700 mb-1.5">
                        Kata Sandi <span id="passRequiredMark" class="text-rose-500">*</span>
                    </label>
                    <input type="password" name="kata_sandi" id="fieldPassword" placeholder="Minimal 6 karakter"
                           class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500/30">
                    <p id="passHint" class="hidden text-[10px] text-slate-400 mt-1">Kosongkan jika tidak ingin mengganti kata sandi pengguna.</p>
                </div>

                <div class="pt-3 border-t border-slate-100 flex justify-end gap-2.5">
                    <button type="button" onclick="closeModal()"
                            class="px-4 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold transition cursor-pointer">
                        Batal
                    </button>
                    <button type="submit" id="modalSubmitBtn"
                            class="px-5 py-2.5 rounded-xl bg-slate-900 hover:bg-indigo-600 text-white font-bold shadow-md transition cursor-pointer">
                        Simpan Akun
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        const userStoreUrl = @json($urlStore);
        const userUpdateTemplate = @json($updateTemplate);
        const userToggleTemplate = @json($toggleTemplate);
        const userDestroyTemplate = @json($destroyTemplate);
        let selectedUser = null;

        function selectUser(row) {
            document.querySelectorAll('.user-row').forEach(el => {
                el.classList.remove('border-l-indigo-600', 'bg-indigo-50/60');
                el.classList.add('border-l-transparent');
            });
            row.classList.remove('border-l-transparent');
            row.classList.add('border-l-indigo-600', 'bg-indigo-50/60');

            const u = JSON.parse(row.getAttribute('data-user'));
            const isSelf = row.getAttribute('data-self') === '1';
            selectedUser = u;

            document.getElementById('inspId').textContent = '#USR-' + String(u.id_user).padStart(3, '0');
            document.getElementById('inspAvatar').textContent = u.nama_lengkap.substring(0, 2).toUpperCase();
            document.getElementById('inspNama').textContent = u.nama_lengkap;
            document.getElementById('inspEmail').textContent = u.email;
            document.getElementById('inspTelp').textContent = u.nomor_telp || '-';
            document.getElementById('inspDate').textContent = u.terdaftar;

            const selfBadge = document.getElementById('inspSelfBadge');
            isSelf ? selfBadge.classList.remove('hidden') : selfBadge.classList.add('hidden');

            document.getElementById('inspRoleBadge').textContent = u.peran;
            const statusBadge = document.getElementById('inspStatusBadge');
            statusBadge.textContent = u.status_akun;
            statusBadge.className = 'inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold border ' + (
                u.status_akun === 'Aktif'
                    ? 'bg-emerald-50 text-emerald-700 border-emerald-200'
                    : (u.status_akun === 'Diblokir'
                        ? 'bg-rose-50 text-rose-700 border-rose-200'
                        : 'bg-amber-50 text-amber-700 border-amber-200')
            );

            let assignText = 'Akses Pusat Seluruh Cabang SPKLU';
            if (u.peran === 'Operator') {
                assignText = u.nama_stasiun ? 'Cabang: ' + u.nama_stasiun : 'Belum ditempatkan ke stasiun SPKLU';
            } else if (u.peran === 'Pengemudi') {
                assignText = u.jumlah_ev + ' Kendaraan Listrik (EV) Terdaftar';
            }
            document.getElementById('inspAssignment').textContent = assignText;

            const restrictedBox = document.getElementById('inspRestrictedActions');
            if (isSelf) {
                restrictedBox.classList.add('hidden');
                restrictedBox.classList.remove('grid');
            } else {
                restrictedBox.classList.remove('hidden');
                restrictedBox.classList.add('grid');
                document.getElementById('inspToggleForm').action = userToggleTemplate.replace('__ID__', u.id_user);
                document.getElementById('inspDeleteForm').action = userDestroyTemplate.replace('__ID__', u.id_user);

                const isBlocked = u.status_akun === 'Diblokir';
                document.getElementById('inspStatusInput').value = isBlocked ? 'Aktif' : 'Diblokir';
                document.getElementById('inspToggleLabel').textContent = isBlocked ? 'Buka Blokir' : 'Blokir Akun';
            }
        }

        function setRoleFilter(role, tile) {
            document.getElementById('roleSelect').value = role;
            document.querySelectorAll('.role-tile').forEach(el => {
                el.classList.remove('ring-2', 'ring-indigo-500', 'bg-indigo-50/40');
            });
            if (tile) {
                tile.classList.add('ring-2', 'ring-indigo-500', 'bg-indigo-50/40');
            }
            filterUsers();
        }

        function filterRestricted() {
            document.getElementById('roleSelect').value = '';
            document.getElementById('statusFilter').value = 'Diblokir';
            filterUsers();
        }

        function resetAllFilters() {
            document.getElementById('searchInput').value = '';
            document.getElementById('roleSelect').value = '';
            document.getElementById('statusFilter').value = '';
            document.querySelectorAll('.role-tile').forEach(el => {
                el.classList.remove('ring-2', 'ring-indigo-500', 'bg-indigo-50/40');
            });
            filterUsers();
        }

        function filterUsers() {
            const keyword = document.getElementById('searchInput').value.toLowerCase();
            const role    = document.getElementById('roleSelect').value;
            const status  = document.getElementById('statusFilter').value;
            let count     = 0;

            document.querySelectorAll('.user-row').forEach(row => {
                const show = row.dataset.search.includes(keyword)
                          && (!role || row.dataset.role === role)
                          && (!status || row.dataset.status === status);
                row.style.display = show ? '' : 'none';
                if (show) count++;
            });
            document.getElementById('visibleCount').textContent = count;
        }

        function toggleStationField() {
            const peran = document.getElementById('fieldPeran').value;
            const box   = document.getElementById('stationAssignBox');
            if (peran === 'Operator') {
                box.classList.remove('hidden');
            } else {
                box.classList.add('hidden');
                document.getElementById('fieldStasiun').value = '';
            }
        }

        function openAddModal() {
            document.getElementById('modalTitle').textContent = 'Tambah Staf / Operator Baru';
            document.getElementById('modalSubmitBtn').textContent = 'Simpan Akun';
            document.getElementById('userForm').action = userStoreUrl;
            document.getElementById('formMethod').value = 'POST';

            document.getElementById('fieldNama').value = '';
            document.getElementById('fieldEmail').value = '';
            document.getElementById('fieldTelp').value = '';
            document.getElementById('fieldPeran').value = 'Operator';
            document.getElementById('fieldStatus').value = 'Aktif';
            document.getElementById('fieldStasiun').value = '';
            document.getElementById('fieldPassword').value = '';
            document.getElementById('fieldPassword').required = true;
            document.getElementById('passRequiredMark').classList.remove('hidden');
            document.getElementById('passHint').classList.add('hidden');

            toggleStationField();
            document.getElementById('userModal').classList.replace('hidden', 'flex');
        }

        function openEditModal(btn) {
            populateEditModal(JSON.parse(btn.getAttribute('data-user')));
        }

        function openEditFromInspector() {
            if (selectedUser) populateEditModal(selectedUser);
        }

        function populateEditModal(u) {
            document.getElementById('modalTitle').textContent = 'Edit Pengguna & Penugasan';
            document.getElementById('modalSubmitBtn').textContent = 'Perbarui Akun';
            document.getElementById('userForm').action = userUpdateTemplate.replace('__ID__', u.id_user);
            document.getElementById('formMethod').value = 'PUT';

            document.getElementById('fieldNama').value = u.nama_lengkap;
            document.getElementById('fieldEmail').value = u.email;
            document.getElementById('fieldTelp').value = u.nomor_telp ?? '';
            document.getElementById('fieldPeran').value = u.peran;
            document.getElementById('fieldStatus').value = u.status_akun;
            document.getElementById('fieldStasiun').value = u.stasiun_id ?? '';
            document.getElementById('fieldPassword').value = '';
            document.getElementById('fieldPassword').required = false;
            document.getElementById('passRequiredMark').classList.add('hidden');
            document.getElementById('passHint').classList.remove('hidden');

            toggleStationField();
            document.getElementById('userModal').classList.replace('hidden', 'flex');
        }

        function closeModal() {
            document.getElementById('userModal').classList.replace('flex', 'hidden');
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
            const firstRow = document.querySelector('.user-row');
            if (firstRow) selectUser(firstRow);
        });
    </script>
</body>
</html>