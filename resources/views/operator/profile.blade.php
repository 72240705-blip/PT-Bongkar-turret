<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profil & Pengaturan Akun — EVChargeHub</title>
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

        $namaOperator = $user->nama_lengkap ?? $user->name ?? 'Operator Stasiun';
        $noHpOperator = $user->no_hp ?? $user->no_telepon ?? $user->telepon ?? '';
        $inisial      = strtoupper(substr($namaOperator, 0, 2));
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
                   class="flex items-center gap-2.5 px-3 py-2 rounded-lg bg-gradient-to-r from-emerald-600 to-teal-600 text-white text-xs font-semibold shadow-sm shadow-emerald-950/50">
                    <i class="fa-solid fa-user-gear w-4 text-center text-emerald-100 text-[11px]"></i>
                    <span>Profil</span>
                </a>
            </div>
        </div>

        <div class="p-2.5 border-t border-slate-800 bg-slate-950/30 space-y-2 shrink-0">
            <div class="px-2.5 py-2 rounded-lg bg-slate-800/70 border border-slate-700/70 flex items-center gap-2">
                <div class="w-7 h-7 rounded-lg bg-gradient-to-br from-blue-500 to-indigo-600 text-white flex items-center justify-center font-semibold text-[11px] shrink-0 shadow-xs">
                    {{ $inisial }}
                </div>
                <div class="min-w-0 flex-1">
                    <p class="text-[11px] font-semibold text-white truncate">{{ $namaOperator }}</p>
                    <p class="text-[10px] text-slate-400 truncate">{{ $user->email ?? 'operator@evchargehub.id' }}</p>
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
                <span class="text-xs font-semibold text-slate-900">Profil & Pengaturan Akun</span>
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
        <main class="flex-1 p-4 lg:p-5 max-w-5xl w-full mx-auto space-y-4">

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
                    <span>Periksa kembali isian Anda:</span>
                </p>
                <ul class="list-disc list-inside text-[11px] pl-4">
                    @foreach($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
            @endif

            <!-- RINGKASAN AKUN PETUGAS -->
            <div class="bg-white rounded-xl border border-slate-200/90 shadow-2xs p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div class="flex items-center gap-3">
                    <div class="w-11 h-11 rounded-xl bg-gradient-to-br from-blue-600 to-indigo-700 text-white flex items-center justify-center text-sm font-bold shadow-2xs shrink-0">
                        {{ $inisial }}
                    </div>
                    <div>
                        <div class="flex flex-wrap items-center gap-1.5">
                            <h1 class="text-sm font-bold text-slate-900">{{ $namaOperator }}</h1>
                            <span class="px-2 py-0.5 rounded text-[10.5px] font-semibold bg-blue-50 text-blue-700 border border-blue-200/80">
                                {{ $user->role ?? 'Operator' }} Stasiun
                            </span>
                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[10.5px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200/80">
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span> {{ $user->status_akun ?? 'Aktif' }}
                            </span>
                        </div>
                        <p class="text-[11px] text-slate-500 mt-0.5">
                            {{ $user->email }} • ID Petugas <span class="font-mono-num font-semibold text-slate-700">#OP-{{ str_pad($user->getKey(), 4, '0', STR_PAD_LEFT) }}</span>
                        </p>
                    </div>
                </div>

                <div class="text-left sm:text-right border-t sm:border-t-0 pt-2 sm:pt-0 border-slate-100">
                    <span class="text-[9.5px] font-semibold uppercase tracking-wider text-slate-400 block">Terdaftar Sejak</span>
                    <span class="font-mono-num text-[11.5px] font-semibold text-slate-700">
                        {{ $user->created_at ? $user->created_at->format('d M Y') : '-' }}
                    </span>
                </div>
            </div>

            <!-- BAGIAN 1: FORM DATA DIRI PETUGAS -->
            <div class="bg-white rounded-xl border border-slate-200/90 shadow-2xs overflow-hidden">
                <div class="px-4 py-3 border-b border-slate-100 flex items-center justify-between">
                    <div>
                        <h2 class="text-xs font-bold text-slate-900">1. Informasi Pribadi Petugas</h2>
                        <p class="text-[11px] text-slate-500 mt-0.5">Perbarui nama tampilan, alamat email masuk, dan nomor telepon aktif.</p>
                    </div>
                    <i class="fa-solid fa-user-pen text-slate-400 text-xs"></i>
                </div>

                <form action="{{ route('operator.profile.update') }}" method="POST" class="p-4 space-y-3 text-xs">
                    @csrf
                    @method('PUT')

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Nama Lengkap <span class="text-rose-500">*</span></label>
                            <input type="text" name="nama_lengkap" value="{{ old('nama_lengkap', $namaOperator) }}" required
                                   class="w-full px-3 py-1.5 border border-slate-300 rounded-lg text-slate-900 focus:outline-none focus:ring-2 focus:ring-emerald-500/30 focus:border-emerald-500">
                        </div>

                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Email Login <span class="text-rose-500">*</span></label>
                            <input type="email" name="email" value="{{ old('email', $user->email) }}" required
                                   class="w-full px-3 py-1.5 border border-slate-300 rounded-lg text-slate-900 focus:outline-none focus:ring-2 focus:ring-emerald-500/30 focus:border-emerald-500">
                        </div>

                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Nomor Telepon / WA</label>
                            <input type="text" name="no_hp" value="{{ old('no_hp', $noHpOperator) }}" placeholder="0812xxxxxxxx"
                                   class="w-full px-3 py-1.5 border border-slate-300 rounded-lg font-mono-num text-slate-900 focus:outline-none focus:ring-2 focus:ring-emerald-500/30 focus:border-emerald-500">
                        </div>
                    </div>

                    <div class="pt-2.5 border-t border-slate-100 flex justify-end">
                        <button type="submit"
                                class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-slate-900 hover:bg-emerald-600 text-white font-semibold transition cursor-pointer">
                            <i class="fa-solid fa-floppy-disk text-[11px]"></i>
                            <span>Simpan Data Profil</span>
                        </button>
                    </div>
                </form>
            </div>

            <!-- BAGIAN 2: FORM UBAH KATA SANDI -->
            <div class="bg-white rounded-xl border border-slate-200/90 shadow-2xs overflow-hidden">
                <div class="px-4 py-3 border-b border-slate-100 flex items-center justify-between">
                    <div>
                        <h2 class="text-xs font-bold text-slate-900">2. Keamanan & Kata Sandi</h2>
                        <p class="text-[11px] text-slate-500 mt-0.5">Ubah kata sandi akun untuk menjaga keamanan akses konsol stasiun.</p>
                    </div>
                    <i class="fa-solid fa-lock text-slate-400 text-xs"></i>
                </div>

                <form action="{{ route('operator.profile.password') }}" method="POST" class="p-4 space-y-3 text-xs">
                    @csrf
                    @method('PUT')

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Kata Sandi Lama <span class="text-rose-500">*</span></label>
                            <input type="password" name="current_password" required placeholder="••••••••"
                                   class="w-full px-3 py-1.5 border border-slate-300 rounded-lg text-slate-900 focus:outline-none focus:ring-2 focus:ring-amber-500/30 focus:border-amber-500">
                        </div>

                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Kata Sandi Baru <span class="text-rose-500">*</span></label>
                            <input type="password" name="password" required minlength="6" placeholder="Minimal 6 karakter"
                                   class="w-full px-3 py-1.5 border border-slate-300 rounded-lg text-slate-900 focus:outline-none focus:ring-2 focus:ring-amber-500/30 focus:border-amber-500">
                        </div>

                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Ulangi Kata Sandi Baru <span class="text-rose-500">*</span></label>
                            <input type="password" name="password_confirmation" required minlength="6" placeholder="Ketik ulang sandi baru"
                                   class="w-full px-3 py-1.5 border border-slate-300 rounded-lg text-slate-900 focus:outline-none focus:ring-2 focus:ring-amber-500/30 focus:border-amber-500">
                        </div>
                    </div>

                    <div class="pt-2.5 border-t border-slate-100 flex justify-end">
                        <button type="submit"
                                class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-amber-600 hover:bg-amber-700 text-white font-semibold transition cursor-pointer">
                            <i class="fa-solid fa-key text-[11px]"></i>
                            <span>Perbarui Kata Sandi</span>
                        </button>
                    </div>
                </form>
            </div>

            <!-- BAGIAN 3: SPESIFIKASI STASIUN PENUGASAN (READ-ONLY) -->
            <div class="bg-white rounded-xl border border-slate-200/90 shadow-2xs overflow-hidden">
                <div class="px-4 py-3 border-b border-slate-100 flex items-center justify-between bg-slate-50/70">
                    <div>
                        <h2 class="text-xs font-bold text-slate-900">3. Otoritas Stasiun Penugasan (Read-Only)</h2>
                        <p class="text-[11px] text-slate-500 mt-0.5">Lokasi SPKLU yang terikat permanen dengan akun operator ini.</p>
                    </div>
                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10.5px] font-semibold bg-slate-200/80 text-slate-700">
                        <i class="fa-solid fa-shield-halved text-[9.5px]"></i> Dikelola Admin
                    </span>
                </div>

                @if($stasiun)
                <div class="p-4 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 text-xs">
                    <div class="p-3 rounded-lg bg-slate-50 border border-slate-200/70">
                        <span class="text-[9.5px] font-semibold uppercase tracking-wider text-slate-400 block">Nama Stasiun</span>
                        <span class="font-bold text-slate-900 text-[11.5px] mt-0.5 block">{{ $stasiun->nama_stasiun }}</span>
                    </div>

                    <div class="p-3 rounded-lg bg-slate-50 border border-slate-200/70">
                        <span class="text-[9.5px] font-semibold uppercase tracking-wider text-slate-400 block">Wilayah / Kota</span>
                        <span class="font-semibold text-slate-800 text-[11.5px] mt-0.5 block">{{ $stasiun->kota ?? 'Yogyakarta' }}</span>
                    </div>

                    <div class="p-3 rounded-lg bg-slate-50 border border-slate-200/70">
                        <span class="text-[9.5px] font-semibold uppercase tracking-wider text-slate-400 block">Total Port Terdaftar</span>
                        <span class="font-mono-num font-bold text-emerald-700 text-[11.5px] mt-0.5 block">{{ $totalChargers ?? 0 }} Unit Port</span>
                    </div>

                    <div class="p-3 rounded-lg bg-slate-50 border border-slate-200/70">
                        <span class="text-[9.5px] font-semibold uppercase tracking-wider text-slate-400 block">Jam Operasional</span>
                        <span class="font-mono-num font-semibold text-slate-800 text-[11.5px] mt-0.5 block">{{ $stasiun->jam_operasional ?? '24 Jam' }}</span>
                    </div>

                    <div class="sm:col-span-2 lg:col-span-4 p-3 rounded-lg bg-slate-50 border border-slate-200/70 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                        <div>
                            <span class="text-[9.5px] font-semibold uppercase tracking-wider text-slate-400 block">Alamat Lengkap Lokasi</span>
                            <span class="text-slate-800 text-[11.5px] font-medium mt-0.5 block">{{ $stasiun->alamat ?? '-' }}</span>
                        </div>
                        @if(isset($stasiun->latitude) && isset($stasiun->longitude))
                        <span class="font-mono-num text-[10.5px] text-slate-500 bg-white px-2 py-1 rounded border border-slate-200 shrink-0">
                            GPS: {{ $stasiun->latitude }}, {{ $stasiun->longitude }}
                        </span>
                        @endif
                    </div>
                </div>
                @endif
            </div>

        </main>
    </div>

    <script>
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