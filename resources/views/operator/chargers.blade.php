<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen Unit Charger — EVChargeHub</title>
    <script src="https://cdn.tailwindcss.com"></script>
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
                   class="flex items-center gap-2.5 px-3 py-2 rounded-lg text-slate-400 hover:text-white hover:bg-slate-800/70 text-xs font-medium transition">
                    <i class="fa-solid fa-chart-pie w-4 text-center text-slate-400 text-[11px]"></i>
                    <span>Dashboard</span>
                </a>

                <a href="{{ route('operator.chargers.index') }}"
                   class="flex items-center gap-2.5 px-3 py-2 rounded-lg bg-gradient-to-r from-emerald-600 to-teal-600 text-white text-xs font-semibold shadow-sm shadow-emerald-950/50">
                    <i class="fa-solid fa-charging-station w-4 text-center text-emerald-100 text-[11px]"></i>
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

        <!-- TOP BAR -->
        <header class="h-12 bg-white border-b border-slate-200 px-4 lg:px-6 flex items-center justify-between sticky top-0 z-30 shrink-0 shadow-[0_1px_2px_rgba(15,23,42,0.03)]">
            <div class="flex items-center gap-2 min-w-0">
                <span class="text-[11px] font-medium text-slate-400">Operator</span>
                <span class="text-slate-300 text-xs">/</span>
                <span class="text-xs font-semibold text-slate-900">Manajemen Unit Charger</span>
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

                <div class="hidden sm:flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-emerald-50 border border-emerald-200/80 text-[11px] text-emerald-800">
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                    <span class="font-semibold truncate max-w-[220px]">{{ $stasiun->nama_stasiun ?? 'SPKLU' }}</span>
                </div>
            </div>
        </header>

        <!-- MAIN WORKSPACE -->
        <main class="flex-1 p-4 lg:p-5 max-w-7xl w-full mx-auto space-y-4">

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

            @if($errors->any())
            <div class="px-3.5 py-2 bg-rose-50 border border-rose-200 text-rose-800 rounded-xl text-xs space-y-1 shadow-xs">
                <p class="font-semibold flex items-center gap-1.5">
                    <i class="fa-solid fa-triangle-exclamation text-rose-600"></i>
                    <span>Terjadi kesalahan input data:</span>
                </p>
                <ul class="list-disc list-inside text-[11px] pl-4">
                    @foreach($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
            @endif

            <!-- PAGE HEADER & FILTER TOOLBAR -->
            <div class="bg-white rounded-xl border border-slate-200/90 shadow-xs p-4">
                <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3 pb-3 border-b border-slate-100">
                    <div>
                        <h1 class="text-base font-bold text-slate-900 tracking-tight">Inventaris & Spesifikasi Unit Charger</h1>
                        <p class="text-[11px] text-slate-500 mt-0.5">
                            Kelola konfigurasi teknis port, tarif per kWh, status kesehatan mesin, serta mode perawatan perangkat.
                        </p>
                    </div>

                    <button type="button" onclick="openAddModal()"
                            class="inline-flex items-center justify-center gap-1.5 px-3.5 py-2 rounded-lg bg-slate-900 hover:bg-emerald-600 text-white font-semibold text-xs shadow-xs transition cursor-pointer shrink-0">
                        <i class="fa-solid fa-plus text-emerald-400 text-[11px]"></i>
                        <span>Tambah Unit Charger</span>
                    </button>
                </div>

                <!-- Bar Pencarian & Filter -->
                <form method="GET" action="{{ route('operator.chargers.index') }}" class="pt-3 flex flex-wrap items-center justify-between gap-2.5">
                    <div class="flex flex-wrap items-center gap-2 flex-1">
                        <div class="relative w-full sm:w-56">
                            <i class="fa-solid fa-magnifying-glass text-slate-400 text-[11px] absolute left-2.5 top-1/2 -translate-y-1/2"></i>
                            <input type="text" name="search" value="{{ request('search') }}"
                                   placeholder="Cari kode perangkat / konektor..."
                                   class="w-full pl-7 pr-2.5 py-1.5 bg-slate-50 border border-slate-200 rounded-lg text-xs text-slate-800 focus:bg-white focus:outline-none focus:ring-2 focus:ring-emerald-500/30 focus:border-emerald-500">
                        </div>

                        <select name="konektor" onchange="this.form.submit()"
                                class="px-2.5 py-1.5 bg-slate-50 border border-slate-200 rounded-lg text-xs text-slate-700 focus:bg-white focus:outline-none focus:ring-2 focus:ring-emerald-500/30 focus:border-emerald-500 cursor-pointer">
                            <option value="">Semua Tipe Konektor</option>
                            @foreach($connectorTypes as $type)
                                <option value="{{ $type }}" {{ request('konektor') == $type ? 'selected' : '' }}>{{ $type }}</option>
                            @endforeach
                        </select>

                        <select name="status" onchange="this.form.submit()"
                                class="px-2.5 py-1.5 bg-slate-50 border border-slate-200 rounded-lg text-xs text-slate-700 focus:bg-white focus:outline-none focus:ring-2 focus:ring-emerald-500/30 focus:border-emerald-500 cursor-pointer">
                            <option value="">Semua Status</option>
                            <option value="Tersedia" {{ request('status') == 'Tersedia' ? 'selected' : '' }}>Tersedia</option>
                            <option value="Terpakai" {{ request('status') == 'Terpakai' ? 'selected' : '' }}>Terpakai</option>
                            <option value="Dalam Perbaikan" {{ request('status') == 'Dalam Perbaikan' ? 'selected' : '' }}>Dalam Perbaikan</option>
                        </select>

                        @if(request()->hasAny(['search', 'konektor', 'status']) && (request('search') || request('konektor') || request('status')))
                            <a href="{{ route('operator.chargers.index') }}"
                               class="px-2.5 py-1.5 rounded-lg bg-slate-200/80 hover:bg-slate-300/80 text-slate-700 text-xs font-medium transition">
                                Reset Filter
                            </a>
                        @endif
                    </div>

                    <span class="text-[11px] text-slate-500 font-medium">
                        Menampilkan <strong class="text-slate-800 tabular-nums">{{ $chargers->count() }}</strong> unit perangkat
                    </span>
                </form>
            </div>

            <!-- GRID KARTU HARDWARE UNIT CHARGER (2 KOLOM) -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-3.5">
                @if($chargers->count() > 0)
                    @foreach($chargers as $charger)
                    @php
                        $kondisi  = $charger->kondisi ?? ($charger->status === 'Dalam Perbaikan' ? 'Gangguan' : 'Sehat');
                        $tarif    = $charger->tarif_per_kwh ?? null;
                        $catatan  = $charger->catatan_teknis ?? null;
                        $isLocked = in_array($charger->status, ['Terpakai', 'Digunakan']);

                        $topBorderColor = match($charger->status) {
                            'Tersedia'             => 'border-t-emerald-500',
                            'Terpakai', 'Digunakan'=> 'border-t-amber-500',
                            default                => 'border-t-rose-500',
                        };
                    @endphp

                    <div class="bg-white rounded-xl border border-slate-200/90 border-t-4 {{ $topBorderColor }} shadow-xs flex flex-col justify-between overflow-hidden">
                        <div class="p-3.5 space-y-2.5">
                            <div class="flex items-start justify-between gap-2.5">
                                <div class="flex items-center gap-2.5">
                                    <div class="w-9 h-9 rounded-lg bg-slate-900 text-emerald-400 flex items-center justify-center text-sm shrink-0 shadow-xs">
                                        <i class="fa-solid fa-charging-station"></i>
                                    </div>
                                    <div>
                                        <div class="flex items-center gap-1.5">
                                            <h2 class="font-mono-num text-xs font-bold text-slate-900 tracking-tight">
                                                {{ $charger->kode_perangkat }}
                                            </h2>
                                            <span class="text-[10px] font-medium px-1.5 py-0.5 rounded bg-slate-100 text-slate-600 border border-slate-200/70">
                                                Port #{{ $charger->id_charger }}
                                            </span>
                                        </div>
                                        <p class="text-[11px] font-medium text-slate-600 mt-0.5">{{ $charger->tipe_konektor }}</p>
                                    </div>
                                </div>

                                <div class="shrink-0">
                                    @if($charger->status === 'Tersedia')
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span> Tersedia
                                        </span>
                                    @elseif(in_array($charger->status, ['Terpakai', 'Digunakan']))
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-semibold bg-amber-50 text-amber-700 border border-amber-200">
                                            <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span> Terpakai
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-semibold bg-rose-50 text-rose-700 border border-rose-200">
                                            <span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span> Maintenance
                                        </span>
                                    @endif
                                </div>
                            </div>

                            <div class="grid grid-cols-3 gap-2 bg-slate-50 p-2.5 rounded-lg border border-slate-200/70 text-xs">
                                <div>
                                    <span class="text-[9.5px] font-semibold uppercase tracking-wider text-slate-400 block">Daya Output</span>
                                    <span class="font-mono-num font-bold text-blue-600 text-xs mt-0.5 block">{{ $charger->daya_kw }} kW</span>
                                </div>

                                <div class="border-x border-slate-200/80 px-2">
                                    <span class="text-[9.5px] font-semibold uppercase tracking-wider text-slate-400 block">Tarif Energi</span>
                                    @if($tarif)
                                        <span class="font-mono-num font-bold text-slate-800 text-[11px] mt-0.5 block">Rp {{ number_format($tarif, 0, ',', '.') }}<span class="text-[9.5px] font-normal text-slate-500">/kWh</span></span>
                                    @else
                                        <span class="font-semibold text-slate-700 text-[11px] mt-0.5 block">Tarif Stasiun</span>
                                    @endif
                                </div>

                                <div class="pl-1">
                                    <span class="text-[9.5px] font-semibold uppercase tracking-wider text-slate-400 block">Kesehatan Unit</span>
                                    @if($kondisi === 'Sehat')
                                        <span class="inline-flex items-center gap-1 text-emerald-700 font-semibold text-[11px] mt-0.5">
                                            <i class="fa-solid fa-circle-check text-[10px]"></i> Sehat
                                        </span>
                                    @elseif($kondisi === 'Perlu Pengecekan')
                                        <span class="inline-flex items-center gap-1 text-amber-700 font-semibold text-[11px] mt-0.5">
                                            <i class="fa-solid fa-stethoscope text-[10px]"></i> Cek Rutin
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1 text-rose-700 font-semibold text-[11px] mt-0.5">
                                            <i class="fa-solid fa-triangle-exclamation text-[10px]"></i> Gangguan
                                        </span>
                                    @endif
                                </div>
                            </div>

                            <div class="px-2.5 py-1.5 rounded-lg {{ $catatan ? 'bg-amber-50/70 border border-amber-200/70 text-amber-900' : 'bg-slate-50/60 border border-slate-200/60 text-slate-500' }} text-[11px] flex items-start gap-1.5">
                                <i class="fa-solid fa-clipboard-check mt-0.5 text-[10px] {{ $catatan ? 'text-amber-600' : 'text-slate-400' }}"></i>
                                <span>
                                    {{ $catatan ?: 'Parameter kelistrikan & modul konektor dalam kondisi normal.' }}
                                </span>
                            </div>
                        </div>

                        <div class="px-3.5 py-2 bg-slate-50/90 border-t border-slate-200/80 flex items-center justify-between gap-2">
                            @if($isLocked)
                                <span class="inline-flex items-center gap-1 text-[10.5px] font-medium text-amber-700">
                                    <i class="fa-solid fa-lock text-[9.5px]"></i>
                                    <span>Pengaturan terkunci selama sesi pengisian aktif</span>
                                </span>
                                <span class="text-[10.5px] font-mono-num text-slate-400">In-Use</span>
                            @else
                                <div>
                                    @if($charger->status === 'Tersedia')
                                        <button type="button"
                                                onclick="openMaintenanceModal('{{ $charger->id_charger }}', '{{ $charger->kode_perangkat }}')"
                                                class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-200 text-[11px] font-semibold transition cursor-pointer">
                                            <i class="fa-solid fa-wrench text-[9.5px]"></i>
                                            <span>Set Maintenance</span>
                                        </button>
                                    @else
                                        <form action="{{ route('operator.chargers.updateStatus', $charger->id_charger) }}" method="POST" class="inline">
                                            @csrf
                                            <input type="hidden" name="status" value="Tersedia">
                                            <button type="submit"
                                                    class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-[11px] font-semibold shadow-2xs transition cursor-pointer">
                                                <i class="fa-solid fa-rotate-left text-[9.5px]"></i>
                                                <span>Aktifkan Kembali</span>
                                            </button>
                                        </form>
                                    @endif
                                </div>

                                <div class="flex items-center gap-1.5">
                                    <button type="button"
                                            onclick="openEditModal(this)"
                                            data-id="{{ $charger->id_charger }}"
                                            data-kode="{{ $charger->kode_perangkat }}"
                                            data-konektor="{{ $charger->tipe_konektor }}"
                                            data-daya="{{ $charger->daya_kw }}"
                                            data-tarif="{{ $tarif ?? '' }}"
                                            data-kondisi="{{ $kondisi }}"
                                            data-catatan="{{ $catatan ?? '' }}"
                                            class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-white hover:bg-blue-50 text-slate-700 hover:text-blue-700 border border-slate-200 hover:border-blue-200 text-[11px] font-medium transition cursor-pointer">
                                        <i class="fa-solid fa-sliders text-[9.5px]"></i>
                                        <span>Edit Spesifikasi</span>
                                    </button>

                                    <form action="{{ route('operator.chargers.destroy', $charger->id_charger) }}" method="POST" class="inline"
                                          onsubmit="return confirm('Hapus unit charger {{ $charger->kode_perangkat }} secara permanen?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit"
                                                class="px-2 py-1 rounded-lg bg-white hover:bg-rose-50 text-slate-500 hover:text-rose-600 border border-slate-200 hover:border-rose-200 transition cursor-pointer"
                                                title="Hapus Unit">
                                            <i class="fa-solid fa-trash-can text-[11px]"></i>
                                        </button>
                                    </form>
                                </div>
                            @endif
                        </div>
                    </div>
                    @endforeach
                @else
                    <div class="lg:col-span-2 bg-white rounded-xl border border-slate-200/90 p-7 text-center">
                        <div class="w-9 h-9 rounded-full bg-slate-100 text-slate-400 flex items-center justify-center mx-auto mb-2 text-xs">
                            <i class="fa-solid fa-charging-station"></i>
                        </div>
                        <p class="text-xs font-semibold text-slate-700">Unit charger tidak ditemukan</p>
                        <p class="text-[11px] text-slate-400 mt-0.5">Tambahkan unit baru atau ubah filter pencarian Anda.</p>
                    </div>
                @endif
            </div>

            <!-- LOG GANGGUAN & RIWAYAT PEMELIHARAAN UNIT -->
            <div class="bg-white rounded-xl border border-slate-200/90 shadow-xs overflow-hidden">
                <div class="px-4 py-3 bg-slate-50/80 border-b border-slate-200/80 flex items-center justify-between">
                    <div class="flex items-center gap-2.5">
                        <div class="w-7 h-7 rounded-lg bg-slate-900 text-amber-400 flex items-center justify-center text-xs shrink-0">
                            <i class="fa-solid fa-screwdriver-wrench"></i>
                        </div>
                        <div>
                            <h2 class="text-xs font-bold text-slate-900">Log Gangguan & Pemeliharaan Perangkat</h2>
                            <p class="text-[11px] text-slate-500">Catatan historis perbaikan teknis unit charger di stasiun ini</p>
                        </div>
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-slate-800 text-slate-200 text-[10.5px] font-semibold uppercase tracking-wider">
                                <th class="py-2.5 px-4">Waktu Laporan</th>
                                <th class="py-2.5 px-3">Unit Perangkat</th>
                                <th class="py-2.5 px-3">Keterangan Gangguan / Tindakan</th>
                                <th class="py-2.5 px-4 text-right">Status Penanganan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-xs">
                            @if($repairLogs->count() > 0)
                                @foreach($repairLogs as $log)
                                @php
                                    $deskripsi = $log->deskripsi_gangguan ?? $log->keterangan ?? 'Pemeliharaan & pengecekan unit';
                                    $statusLog = $log->status_perbaikan ?? $log->status ?? 'Dilaporkan';
                                @endphp
                                <tr class="hover:bg-slate-50">
                                    <td class="py-2.5 px-4 font-mono-num text-[11px] text-slate-500">
                                        {{ isset($log->created_at) ? \Carbon\Carbon::parse($log->created_at)->format('d M Y • H:i') : '-' }}
                                    </td>
                                    <td class="py-2.5 px-3">
                                        <span class="font-mono-num text-[11px] font-bold text-slate-900 bg-slate-100 px-2 py-0.5 rounded border border-slate-200/70">
                                            {{ $log->kode_perangkat }}
                                        </span>
                                    </td>
                                    <td class="py-2.5 px-3 text-[11.5px] text-slate-700">{{ $deskripsi }}</td>
                                    <td class="py-2.5 px-4 text-right">
                                        @if($statusLog === 'Selesai')
                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10.5px] font-semibold bg-emerald-100 text-emerald-800">
                                                <i class="fa-solid fa-check text-[9px]"></i> Selesai
                                            </span>
                                        @else
                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10.5px] font-semibold bg-amber-100 text-amber-800">
                                                <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span> {{ $statusLog }}
                                            </span>
                                        @endif
                                    </td>
                                </tr>
                                @endforeach
                            @else
                                <tr>
                                    <td colspan="4" class="py-6 px-4 text-center text-xs text-slate-400">
                                        Belum ada riwayat gangguan teknis yang tercatat pada perangkat stasiun ini.
                                    </td>
                                </tr>
                            @endif
                        </tbody>
                    </table>
                </div>
            </div>

        </main>
    </div>

    <!-- MODAL 1: TAMBAH UNIT CHARGER -->
    <div id="addChargerModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-950/60 backdrop-blur-xs p-4">
        <div class="bg-white rounded-xl border border-slate-200 shadow-xl w-full max-w-lg overflow-hidden">
            <div class="px-5 py-3 bg-slate-900 text-white flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <div class="w-6 h-6 rounded-md bg-emerald-500/20 text-emerald-400 flex items-center justify-center text-xs">
                        <i class="fa-solid fa-plus"></i>
                    </div>
                    <h3 class="text-xs font-semibold">Tambah Unit Charger Baru</h3>
                </div>
                <button type="button" onclick="closeModal('addChargerModal')" class="text-slate-400 hover:text-white text-xs cursor-pointer">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <form action="{{ route('operator.chargers.store') }}" method="POST" class="p-4 space-y-3 text-xs">
                @csrf

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Kode Perangkat <span class="text-rose-500">*</span></label>
                        <input type="text" name="kode_perangkat" required placeholder="Contoh: CHG-TUGU-03"
                               class="w-full px-3 py-1.5 border border-slate-300 rounded-lg font-mono-num uppercase focus:outline-none focus:ring-2 focus:ring-emerald-500/30 focus:border-emerald-500">
                    </div>

                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Daya Output (kW) <span class="text-rose-500">*</span></label>
                        <input type="number" name="daya_kw" required min="1" max="1000" placeholder="Contoh: 150"
                               class="w-full px-3 py-1.5 border border-slate-300 rounded-lg font-mono-num focus:outline-none focus:ring-2 focus:ring-emerald-500/30 focus:border-emerald-500">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Tipe Konektor <span class="text-rose-500">*</span></label>
                        <input type="text" name="tipe_konektor" required placeholder="Contoh: CCS2 Ultra Fast"
                               class="w-full px-3 py-1.5 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-emerald-500/30 focus:border-emerald-500">
                    </div>

                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Tarif Pengisian (Rp / kWh)</label>
                        <input type="number" name="tarif_per_kwh" min="0" placeholder="Contoh: 2800"
                               class="w-full px-3 py-1.5 border border-slate-300 rounded-lg font-mono-num focus:outline-none focus:ring-2 focus:ring-emerald-500/30 focus:border-emerald-500">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Status Awal <span class="text-rose-500">*</span></label>
                        <select name="status" class="w-full px-3 py-1.5 border border-slate-300 rounded-lg bg-white focus:outline-none focus:ring-2 focus:ring-emerald-500/30 focus:border-emerald-500">
                            <option value="Tersedia">Tersedia (Siap Pakai)</option>
                            <option value="Dalam Perbaikan">Dalam Perbaikan (Maintenance)</option>
                        </select>
                    </div>

                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Kondisi Fisik Mesin</label>
                        <select name="kondisi" class="w-full px-3 py-1.5 border border-slate-300 rounded-lg bg-white focus:outline-none focus:ring-2 focus:ring-emerald-500/30 focus:border-emerald-500">
                            <option value="Sehat">Sehat / Normal</option>
                            <option value="Perlu Pengecekan">Perlu Pengecekan</option>
                            <option value="Gangguan">Gangguan Teknis</option>
                        </select>
                    </div>
                </div>

                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Catatan Teknis (Opsional)</label>
                    <input type="text" name="catatan_teknis" placeholder="Keterangan tambahan kondisi kabel / konektor"
                           class="w-full px-3 py-1.5 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-emerald-500/30 focus:border-emerald-500">
                </div>

                <div class="pt-2.5 border-t border-slate-100 flex items-center justify-end gap-2">
                    <button type="button" onclick="closeModal('addChargerModal')"
                            class="px-3.5 py-1.5 rounded-lg border border-slate-200 text-slate-600 hover:bg-slate-50 font-medium cursor-pointer">
                        Batal
                    </button>
                    <button type="submit"
                            class="px-3.5 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-semibold shadow-2xs cursor-pointer">
                        Simpan Unit Charger
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL 2: EDIT SPESIFIKASI & KONDISI UNIT -->
    <div id="editChargerModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-950/60 backdrop-blur-xs p-4">
        <div class="bg-white rounded-xl border border-slate-200 shadow-xl w-full max-w-lg overflow-hidden">
            <div class="px-5 py-3 bg-slate-900 text-white flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <div class="w-6 h-6 rounded-md bg-blue-500/20 text-blue-400 flex items-center justify-center text-xs">
                        <i class="fa-solid fa-sliders"></i>
                    </div>
                    <h3 class="text-xs font-semibold">Edit Spesifikasi & Tarif Unit</h3>
                </div>
                <button type="button" onclick="closeModal('editChargerModal')" class="text-slate-400 hover:text-white text-xs cursor-pointer">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <form id="editChargerForm" method="POST" class="p-4 space-y-3 text-xs">
                @csrf
                @method('PUT')

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Kode Perangkat <span class="text-rose-500">*</span></label>
                        <input type="text" id="edit_kode" name="kode_perangkat" required
                               class="w-full px-3 py-1.5 border border-slate-300 rounded-lg font-mono-num uppercase focus:outline-none focus:ring-2 focus:ring-blue-500/30 focus:border-blue-500">
                    </div>

                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Daya Output (kW) <span class="text-rose-500">*</span></label>
                        <input type="number" id="edit_daya" name="daya_kw" required min="1" max="1000"
                               class="w-full px-3 py-1.5 border border-slate-300 rounded-lg font-mono-num focus:outline-none focus:ring-2 focus:ring-blue-500/30 focus:border-blue-500">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Tipe Konektor <span class="text-rose-500">*</span></label>
                        <input type="text" id="edit_konektor" name="tipe_konektor" required
                               class="w-full px-3 py-1.5 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/30 focus:border-blue-500">
                    </div>

                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Tarif Pengisian (Rp / kWh)</label>
                        <input type="number" id="edit_tarif" name="tarif_per_kwh" min="0"
                               class="w-full px-3 py-1.5 border border-slate-300 rounded-lg font-mono-num focus:outline-none focus:ring-2 focus:ring-blue-500/30 focus:border-blue-500">
                    </div>
                </div>

                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Kondisi Kesehatan Mesin</label>
                    <select id="edit_kondisi" name="kondisi" class="w-full px-3 py-1.5 border border-slate-300 rounded-lg bg-white focus:outline-none focus:ring-2 focus:ring-blue-500/30 focus:border-blue-500">
                        <option value="Sehat">Sehat / Normal</option>
                        <option value="Perlu Pengecekan">Perlu Pengecekan</option>
                        <option value="Gangguan">Gangguan Teknis</option>
                    </select>
                </div>

                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Catatan Teknis</label>
                    <input type="text" id="edit_catatan" name="catatan_teknis" placeholder="Catatan kondisi perangkat"
                           class="w-full px-3 py-1.5 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/30 focus:border-blue-500">
                </div>

                <div class="pt-2.5 border-t border-slate-100 flex items-center justify-end gap-2">
                    <button type="button" onclick="closeModal('editChargerModal')"
                            class="px-3.5 py-1.5 rounded-lg border border-slate-200 text-slate-600 hover:bg-slate-50 font-medium cursor-pointer">
                        Batal
                    </button>
                    <button type="submit"
                            class="px-3.5 py-1.5 rounded-lg bg-blue-600 hover:bg-blue-700 text-white font-semibold shadow-2xs cursor-pointer">
                        Simpan Perubahan
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL 3: KONFIRMASI SET MAINTENANCE & CATAT LOG GANGGUAN -->
    <div id="maintenanceModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-950/60 backdrop-blur-xs p-4">
        <div class="bg-white rounded-xl border border-slate-200 shadow-xl w-full max-w-md overflow-hidden">
            <div class="px-5 py-3 bg-amber-600 text-white flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <i class="fa-solid fa-wrench text-xs"></i>
                    <h3 class="text-xs font-semibold">Aktifkan Mode Maintenance</h3>
                </div>
                <button type="button" onclick="closeModal('maintenanceModal')" class="text-amber-100 hover:text-white text-xs cursor-pointer">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <form id="maintenanceForm" method="POST" class="p-4 space-y-3 text-xs">
                @csrf
                <input type="hidden" name="status" value="Dalam Perbaikan">

                <p class="text-slate-600 leading-relaxed">
                    Unit <span id="maint_kode_label" class="font-mono-num font-bold text-slate-900"></span> akan dinonaktifkan sementara dan dicatat ke log pemeliharaan stasiun.
                </p>

                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Kategori Kondisi Mesin</label>
                    <select name="kondisi" class="w-full px-3 py-1.5 border border-slate-300 rounded-lg bg-white focus:outline-none focus:ring-2 focus:ring-amber-500/30 focus:border-amber-500">
                        <option value="Perlu Pengecekan">Perlu Pengecekan / Kalibrasi</option>
                        <option value="Gangguan">Gangguan Teknis / Rusak</option>
                    </select>
                </div>

                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Deskripsi Gangguan / Alasan Perawatan</label>
                    <input type="text" name="catatan_teknis" required placeholder="Contoh: Pengecekan modul daya & kabel konektor"
                           class="w-full px-3 py-1.5 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-amber-500/30 focus:border-amber-500">
                </div>

                <div class="pt-2.5 border-t border-slate-100 flex items-center justify-end gap-2">
                    <button type="button" onclick="closeModal('maintenanceModal')"
                            class="px-3.5 py-1.5 rounded-lg border border-slate-200 text-slate-600 hover:bg-slate-50 font-medium cursor-pointer">
                        Batal
                    </button>
                    <button type="submit"
                            class="px-3.5 py-1.5 rounded-lg bg-amber-600 hover:bg-amber-700 text-white font-semibold shadow-2xs cursor-pointer">
                        Konfirmasi Maintenance
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function openAddModal() {
            const modal = document.getElementById('addChargerModal');
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }

        function openEditModal(button) {
            const id       = button.getAttribute('data-id');
            const kode     = button.getAttribute('data-kode');
            const konektor = button.getAttribute('data-konektor');
            const daya     = button.getAttribute('data-daya');
            const tarif    = button.getAttribute('data-tarif');
            const kondisi  = button.getAttribute('data-kondisi');
            const catatan  = button.getAttribute('data-catatan');

            const form = document.getElementById('editChargerForm');
            form.action = '/operator/chargers/' + id;

            document.getElementById('edit_kode').value     = kode;
            document.getElementById('edit_konektor').value = konektor;
            document.getElementById('edit_daya').value     = daya;
            document.getElementById('edit_tarif').value    = tarif;
            document.getElementById('edit_kondisi').value  = kondisi || 'Sehat';
            document.getElementById('edit_catatan').value  = catatan;

            const modal = document.getElementById('editChargerModal');
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }

        function openMaintenanceModal(id, kode) {
            const form = document.getElementById('maintenanceForm');
            form.action = '/operator/chargers/' + id + '/status';
            document.getElementById('maint_kode_label').textContent = kode;

            const modal = document.getElementById('maintenanceModal');
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }

        function closeModal(modalId) {
            const modal = document.getElementById(modalId);
            modal.classList.add('hidden');
            modal.classList.remove('flex');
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