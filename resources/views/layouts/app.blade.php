<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'EVChargeHub') - Driver App</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

    <style>
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background-color: #050811;
            font-size: 12px;
        }
        .bg-base-dark {
            background: linear-gradient(135deg, #050811 0%, #09101d 52%, #061416 100%);
        }
        .ev-glass-panel {
            background: rgba(13, 20, 36, 0.9);
            backdrop-filter: blur(14px);
        }

        #map,
        .leaflet-container,
        .ev-map-frame,
        .ev-map-frame #map,
        .ev-map-frame .leaflet-container {
            width: 100% !important;
            max-width: 100% !important;
            border-radius: 12px !important;
            overflow: hidden !important;
            box-sizing: border-box !important;
        }
        .leaflet-pane,
        .leaflet-tile-pane,
        .leaflet-map-pane {
            border-radius: 12px !important;
        }

        @keyframes scanLine {
            0%, 100% { top: 12%; }
            50% { top: 84%; }
        }
        .animate-scan-line {
            animation: scanLine 2.4s ease-in-out infinite;
        }
        ::-webkit-scrollbar {
            width: 5px;
            height: 5px;
        }
        ::-webkit-scrollbar-track {
            background: rgba(15, 23, 42, 0.45);
        }
        ::-webkit-scrollbar-thumb {
            background: rgba(148, 163, 184, 0.25);
            border-radius: 9999px;
        }
    </style>
    @stack('styles')
</head>

@php
    $defaultFitPage = request()->routeIs('dashboard') || request()->routeIs('charging.summary');
    $requestedMode  = trim((string) $__env->yieldContent('layout_mode'));
    $isFitDesktop   = $requestedMode === 'fit' || ($requestedMode === '' && $defaultFitPage);

    $findRouteUrl = function (array $candidates, array $uriKeywords, string $fallback = '#') {
        foreach ($candidates as $name) {
            if (\Illuminate\Support\Facades\Route::has($name)) {
                return route($name);
            }
        }
        $matched = collect(\Illuminate\Support\Facades\Route::getRoutes()->get('GET') ?? [])
            ->first(function ($r) use ($uriKeywords) {
                if (str_contains($r->uri(), '{')) return false;
                foreach ($uriKeywords as $kw) {
                    if (str_contains(strtolower($r->uri()), $kw)) return true;
                }
                return false;
            });
        return $matched ? url($matched->uri()) : $fallback;
    };

    $vehUrl  = $findRouteUrl(['pengemudi.vehicles', 'vehicles.index', 'kendaraan.index', 'pengemudi.kendaraan', 'driver.vehicles', 'driver.kendaraan'], ['kendaraan', 'vehicle']);
    $histUrl = $findRouteUrl(['pengemudi.history', 'driver.history', 'pengemudi.riwayat', 'riwayat.index', 'history.index'], ['riwayat', 'history']);
    $walUrl  = $findRouteUrl(['dompet.index', 'pengemudi.wallet', 'driver.wallet', 'wallet.index', 'dompet'], ['dompet', 'wallet']);
    $profUrl = $findRouteUrl(['pengemudi.profil', 'driver.profile', 'profil.index', 'profile.index', 'profile.edit', 'profil'], ['profil', 'profile']);

    $scanActionUrl = \Illuminate\Support\Facades\Route::has('charging.scan')
        ? route('charging.scan')
        : (\Illuminate\Support\Facades\Route::has('scan.qr')
            ? route('scan.qr')
            : url('/charging/scan-qr'));

    $currentUser = auth()->user();
    $driverName  = $currentUser->nama_lengkap ?? $currentUser->nama ?? $currentUser->name ?? 'Pengemudi';

    $driverUserIds = array_values(array_unique(array_filter([
        auth()->id(),
        $currentUser->id_user ?? null,
        $currentUser->id ?? null,
    ])));

    $driverNotifications = collect();
    $unreadNotifCount = 0;

    if (!empty($driverUserIds) && \Illuminate\Support\Facades\Schema::hasTable('notification_log')) {
        $driverNotifications = \App\Models\NotificationLog::whereIn('user_id', $driverUserIds)
            ->latest()
            ->limit(10)
            ->get();

        $unreadNotifCount = \App\Models\NotificationLog::whereIn('user_id', $driverUserIds)
            ->where('is_read', false)
            ->count();
    }
@endphp

<body class="min-h-screen lg:h-screen overflow-y-auto lg:overflow-hidden bg-base-dark text-white antialiased relative flex flex-col">

    <!-- Top Navbar Ultra-Mini -->
    <header class="shrink-0 z-40 w-full bg-[#070d19]/95 backdrop-blur-xl border-b border-white/10 text-white">
        <div class="w-full px-3 lg:px-4 h-11 flex items-center justify-between gap-2">
            <a href="{{ route('dashboard') }}" class="flex items-center gap-2 min-w-0">
                <div class="w-6 h-6 rounded-lg bg-gradient-to-br from-emerald-400 to-teal-500 text-slate-950 flex items-center justify-center shrink-0">
                    <i class="fa-solid fa-bolt text-[11px]"></i>
                </div>
                <span class="text-xs font-extrabold tracking-tight text-white truncate">EVChargeHub</span>
                <span class="px-1.5 py-0.5 text-[9px] font-bold rounded bg-emerald-500/15 text-emerald-300 border border-emerald-400/30 shrink-0">
                    Driver App
                </span>
                <span class="text-[10px] text-slate-400 hidden md:inline truncate">Jaringan Pengisian Kendaraan Listrik</span>
            </a>

            <div class="flex items-center gap-1.5 shrink-0">
                <button type="button" onclick="openQrModal()" class="lg:hidden px-2 py-1 rounded-lg bg-emerald-500 text-slate-950 text-[10px] font-extrabold transition flex items-center gap-1 cursor-pointer">
                    <i class="fa-solid fa-qrcode"></i>
                    <span>Scan QR</span>
                </button>

                <!-- Lonceng Notifikasi -->
                <div class="relative" id="driverNotifWrapper">
                    <button type="button" id="driverNotifBtn" onclick="toggleDriverNotifDropdown(event)"
                            aria-label="Notifikasi"
                            class="relative w-7 h-7 rounded-lg bg-white/[0.04] hover:bg-white/[0.08] border border-white/10 text-slate-200 hover:text-white flex items-center justify-center transition cursor-pointer">
                        <i class="fa-regular fa-bell text-[11px]"></i>
                        @if($unreadNotifCount > 0)
                            <span id="driverNotifBadge"
                                  class="absolute -top-1 -right-1 min-w-[15px] h-[15px] px-1 rounded-full bg-emerald-400 text-slate-950 text-[8.5px] font-extrabold flex items-center justify-center leading-none">
                                {{ $unreadNotifCount > 99 ? '99+' : $unreadNotifCount }}
                            </span>
                        @endif
                    </button>

                    <div id="driverNotifDropdown"
                         class="hidden absolute right-0 mt-1.5 w-72 sm:w-80 rounded-xl bg-[#0d1424] border border-white/15 shadow-2xl overflow-hidden z-50 text-left">
                        <div class="px-3 py-2 bg-[#09101d] border-b border-white/10 flex items-center justify-between gap-2">
                            <div class="flex items-center gap-1.5">
                                <span class="text-[11px] font-extrabold text-white">Notifikasi</span>
                                @if($unreadNotifCount > 0)
                                    <span class="px-1.5 py-0.5 rounded-full bg-emerald-500/15 text-emerald-300 text-[9px] font-bold">
                                        {{ $unreadNotifCount }} baru
                                    </span>
                                @endif
                            </div>

                            @if($unreadNotifCount > 0 && \Illuminate\Support\Facades\Route::has('notifikasi.bacaSemua'))
                                <form action="{{ route('notifikasi.bacaSemua') }}" method="POST">
                                    @csrf
                                    <button type="submit" class="text-[9.5px] font-bold text-emerald-400 hover:text-emerald-300 cursor-pointer">
                                        Tandai semua dibaca
                                    </button>
                                </form>
                            @endif
                        </div>

                        <div class="max-h-72 overflow-y-auto divide-y divide-white/10">
                            @forelse($driverNotifications as $notif)
                                @php
                                    $kat = $notif->kategori ?? 'info';
                                    $iconClass = match($kat) {
                                        'success' => 'fa-circle-check text-emerald-400 bg-emerald-500/15',
                                        'warning' => 'fa-triangle-exclamation text-amber-400 bg-amber-500/15',
                                        'danger'  => 'fa-circle-xmark text-rose-400 bg-rose-500/15',
                                        default   => 'fa-circle-info text-sky-400 bg-sky-500/15',
                                    };
                                @endphp
                                <div class="px-3 py-2 flex items-start gap-2.5 transition {{ !$notif->is_read ? 'bg-emerald-500/[0.06]' : 'hover:bg-white/[0.03]' }}">
                                    <div class="w-6 h-6 rounded-lg {{ $iconClass }} flex items-center justify-center shrink-0 mt-0.5">
                                        <i class="fa-solid {{ explode(' ', $iconClass)[0] }} text-[10px]"></i>
                                    </div>
                                    <div class="min-w-0 flex-1">
                                        <div class="flex items-start justify-between gap-1.5">
                                            <p class="text-[10.5px] font-extrabold text-white leading-snug {{ $notif->is_read ? 'opacity-80' : '' }}">
                                                {{ $notif->judul }}
                                            </p>
                                            @if(!$notif->is_read)
                                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 shrink-0 mt-1"></span>
                                            @endif
                                        </div>
                                        <p class="text-[9.5px] text-slate-300 leading-snug mt-0.5">
                                            {{ $notif->pesan }}
                                        </p>
                                        <div class="mt-1 flex items-center justify-between gap-2">
                                            <span class="text-[8.5px] text-slate-400">
                                                {{ $notif->created_at ? $notif->created_at->diffForHumans() : '' }}
                                            </span>
                                            @if(!$notif->is_read && \Illuminate\Support\Facades\Route::has('notifikasi.baca'))
                                                <form action="{{ route('notifikasi.baca', ['id' => $notif->id]) }}" method="POST">
                                                    @csrf
                                                    <button type="submit" class="text-[9px] font-bold text-emerald-400 hover:text-emerald-300 cursor-pointer">
                                                        Tandai dibaca
                                                    </button>
                                                </form>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            @empty
                                <div class="px-4 py-6 text-center">
                                    <i class="fa-regular fa-bell-slash text-base text-slate-500 mb-1"></i>
                                    <p class="text-[10.5px] font-semibold text-slate-400">Belum ada notifikasi masuk</p>
                                </div>
                            @endforelse
                        </div>
                    </div>
                </div>

                <a href="{{ $profUrl }}" class="flex items-center gap-1.5 px-2 py-1 rounded-lg bg-white/[0.04] hover:bg-white/[0.08] border border-white/10 transition">
                    <div class="w-5 h-5 rounded bg-emerald-500/20 text-emerald-300 flex items-center justify-center text-[10px] font-extrabold shrink-0">
                        {{ strtoupper(substr($driverName, 0, 1)) }}
                    </div>
                    <div class="hidden sm:block text-left leading-none">
                        <span class="text-[8px] font-bold uppercase tracking-wider text-emerald-400 block">Pengemudi</span>
                        <span class="text-[10.5px] font-bold text-white block mt-0.5">{{ $driverName }}</span>
                    </div>
                </a>

                @if(\Illuminate\Support\Facades\Route::has('logout'))
                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <button type="submit" class="px-2.5 py-1 rounded-lg bg-rose-500/15 hover:bg-rose-500/25 border border-rose-400/30 text-rose-200 text-[10.5px] font-bold transition flex items-center gap-1 cursor-pointer">
                        <i class="fa-solid fa-right-from-bracket text-[10px]"></i>
                        <span class="hidden sm:inline">Keluar</span>
                    </button>
                </form>
                @endif
            </div>
        </div>
    </header>

    <!-- Main Container Ultra-Mini -->
    <div class="relative z-10 w-full flex-1 min-h-0 px-3 lg:px-4 py-2 lg:overflow-hidden">
        <div class="flex flex-col lg:flex-row gap-2.5 items-stretch lg:h-full min-h-0">

            <!-- Sidebar Navigasi Ultra-Mini -->
            <aside class="w-full lg:w-48 xl:w-52 shrink-0 flex flex-col gap-2 lg:h-full lg:overflow-y-auto min-h-0">

                <button type="button" onclick="openQrModal()"
                    class="w-full shrink-0 group relative overflow-hidden rounded-xl bg-gradient-to-r from-emerald-500 to-teal-500 hover:from-emerald-400 hover:to-teal-400 px-2.5 py-2 text-left text-slate-950 shadow-sm transition cursor-pointer">
                    <div class="relative flex items-center justify-between gap-2">
                        <div class="flex items-center gap-2 min-w-0">
                            <div class="w-6 h-6 rounded-lg bg-slate-950/15 flex items-center justify-center text-xs shrink-0">
                                <i class="fa-solid fa-qrcode"></i>
                            </div>
                            <div class="min-w-0 leading-tight">
                                <p class="text-[11px] font-extrabold truncate">Scan QR Charger</p>
                                <p class="text-[9.5px] text-slate-900/85 font-semibold truncate">Mulai sesi charging instan</p>
                            </div>
                        </div>
                        <i class="fa-solid fa-chevron-right text-[10px] shrink-0"></i>
                    </div>
                </button>

                <nav class="ev-glass-panel shrink-0 rounded-xl border border-white/10 p-1.5 space-y-1.5">
                    <div class="space-y-0.5">
                        <p class="px-2 pt-0.5 pb-0.5 text-[9px] font-extrabold uppercase tracking-wider text-slate-400">Menu Utama</p>

                        @php $isDash = request()->routeIs('dashboard'); @endphp
                        <a href="{{ route('dashboard') }}"
                           class="flex items-center justify-between px-2 py-1 rounded-lg text-[11px] font-bold transition {{ $isDash ? 'bg-emerald-500/15 text-emerald-300 border border-emerald-400/30' : 'text-slate-300 hover:bg-white/[0.05] hover:text-white border border-transparent' }}">
                            <div class="flex items-center gap-2 min-w-0">
                                <i class="fa-solid fa-compass text-[10px] w-3.5 text-center {{ $isDash ? 'text-emerald-300' : 'text-slate-400' }}"></i>
                                <span class="truncate">Beranda</span>
                            </div>
                            <span class="text-[8.5px] font-semibold px-1 py-0.2 rounded {{ $isDash ? 'bg-emerald-400/15 text-emerald-300' : 'text-slate-500' }}">Peta</span>
                        </a>

                        @if($vehUrl !== '#')
                            @php $isVeh = request()->routeIs('*vehicle*', '*kendaraan*'); @endphp
                            <a href="{{ $vehUrl }}"
                               class="flex items-center gap-2 px-2 py-1 rounded-lg text-[11px] font-bold transition {{ $isVeh ? 'bg-emerald-500/15 text-emerald-300 border border-emerald-400/30' : 'text-slate-300 hover:bg-white/[0.05] hover:text-white border border-transparent' }}">
                                <i class="fa-solid fa-car-side text-[10px] w-3.5 text-center {{ $isVeh ? 'text-emerald-300' : 'text-slate-400' }}"></i>
                                <span class="truncate">Kendaraan Saya</span>
                            </a>
                        @endif

                        @if($histUrl !== '#')
                            @php $isHist = request()->routeIs('*history*', '*riwayat*'); @endphp
                            <a href="{{ $histUrl }}"
                               class="flex items-center gap-2 px-2 py-1 rounded-lg text-[11px] font-bold transition {{ $isHist ? 'bg-emerald-500/15 text-emerald-300 border border-emerald-400/30' : 'text-slate-300 hover:bg-white/[0.05] hover:text-white border border-transparent' }}">
                                <i class="fa-solid fa-clock-rotate-left text-[10px] w-3.5 text-center {{ $isHist ? 'text-emerald-300' : 'text-slate-400' }}"></i>
                                <span class="truncate">Riwayat</span>
                            </a>
                        @endif
                    </div>

                    <div class="border-t border-white/10"></div>

                    <div class="space-y-0.5">
                        <p class="px-2 pt-0.5 pb-0.5 text-[9px] font-extrabold uppercase tracking-wider text-slate-400">Keuangan &amp; Akun</p>

                        @if($walUrl !== '#')
                            @php $isWal = request()->routeIs('*wallet*', '*dompet*'); @endphp
                            <a href="{{ $walUrl }}"
                               class="flex items-center gap-2 px-2 py-1 rounded-lg text-[11px] font-bold transition {{ $isWal ? 'bg-emerald-500/15 text-emerald-300 border border-emerald-400/30' : 'text-slate-300 hover:bg-white/[0.05] hover:text-white border border-transparent' }}">
                                <i class="fa-solid fa-wallet text-[10px] w-3.5 text-center {{ $isWal ? 'text-emerald-300' : 'text-slate-400' }}"></i>
                                <span class="truncate">Dompet Saya</span>
                            </a>
                        @endif

                        @if($profUrl !== '#')
                            @php $isProf = request()->routeIs('*profil*', '*profile*'); @endphp
                            <a href="{{ $profUrl }}"
                               class="flex items-center gap-2 px-2 py-1 rounded-lg text-[11px] font-bold transition {{ $isProf ? 'bg-emerald-500/15 text-emerald-300 border border-emerald-400/30' : 'text-slate-300 hover:bg-white/[0.05] hover:text-white border border-transparent' }}">
                                <i class="fa-regular fa-user text-[10px] w-3.5 text-center {{ $isProf ? 'text-emerald-300' : 'text-slate-400' }}"></i>
                                <span class="truncate">Profil</span>
                            </a>
                        @endif
                    </div>
                </nav>

                <div class="hidden lg:block shrink-0 ev-glass-panel rounded-xl border border-white/10 p-2 space-y-0.5">
                    <div class="flex items-center justify-between gap-1">
                        <p class="text-[10.5px] font-extrabold text-white flex items-center gap-1 truncate">
                            <i class="fa-solid fa-headset text-emerald-400 text-[9.5px]"></i> Layanan SPKLU
                        </p>
                        <span class="px-1.5 py-0.2 rounded-full bg-emerald-500/15 text-emerald-300 text-[8.5px] font-bold shrink-0">24 Jam</span>
                    </div>
                    <p class="text-[9.5px] text-slate-400 leading-tight">
                        Pindai QR unit charger atau pilih stasiun di peta.
                    </p>
                </div>
            </aside>

            <!-- Area Konten Utama -->
            <main class="w-full flex-1 min-w-0 min-h-0 lg:h-full flex flex-col {{ $isFitDesktop ? 'lg:overflow-hidden' : 'lg:overflow-y-auto' }}">
                <div class="ev-glass-panel rounded-2xl border border-white/10 p-2.5 flex-1 flex flex-col {{ $isFitDesktop ? 'min-h-0 lg:overflow-hidden' : '' }}">
                    @yield('content')
                </div>
            </main>

        </div>
    </div>

    <!-- Toast Notifikasi Instan -->
    @if(session('success') || session('error'))
        @php
            $isSuccess = (bool) session('success');
            $toastMsg  = session('success') ?? session('error');
        @endphp
        <div id="driverToastAlert"
             class="fixed bottom-4 right-4 z-50 max-w-xs rounded-xl px-3.5 py-2.5 shadow-2xl border backdrop-blur-md flex items-start gap-2.5 transition-opacity duration-300 {{ $isSuccess ? 'bg-[#091c18]/95 border-emerald-400/40 text-emerald-100' : 'bg-[#220b12]/95 border-rose-400/40 text-rose-100' }}">
            <i class="fa-solid {{ $isSuccess ? 'fa-circle-check text-emerald-400' : 'fa-circle-exclamation text-rose-400' }} text-xs mt-0.5 shrink-0"></i>
            <p class="text-[10.5px] font-semibold leading-snug flex-1">{{ $toastMsg }}</p>
            <button type="button" onclick="dismissDriverToast()" class="text-white/60 hover:text-white cursor-pointer">
                <i class="fa-solid fa-xmark text-[10px]"></i>
            </button>
        </div>
    @endif

    <!-- Modal Scan QR Charger -->
    <div id="qrScannerModal" class="hidden fixed inset-0 z-50 bg-black/80 backdrop-blur-sm flex items-center justify-center p-3">
        <div class="bg-[#0d1424] rounded-2xl max-w-sm w-full overflow-hidden shadow-2xl border border-white/15 text-white">
            <div class="px-4 py-2.5 bg-[#09101d] border-b border-white/10 flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <i class="fa-solid fa-qrcode text-emerald-400 text-xs"></i>
                    <h3 class="text-xs font-extrabold text-white">Scan QR Unit Charger</h3>
                </div>
                <button type="button" onclick="closeQrModal()" class="w-6 h-6 rounded bg-white/[0.06] text-slate-300 hover:text-white flex items-center justify-center cursor-pointer">
                    <i class="fa-solid fa-xmark text-xs"></i>
                </button>
            </div>

            <div class="p-3.5 space-y-3">
                <div class="relative w-full h-36 rounded-xl bg-[#050811] overflow-hidden border border-white/10 flex items-center justify-center">
                    <video id="qrVideoPreview" class="hidden w-full h-full object-cover" autoplay playsinline muted></video>
                    <div id="qrPlaceholderBg" class="flex flex-col items-center justify-center text-center p-2">
                        <i class="fa-solid fa-qrcode text-2xl text-emerald-400/50 mb-1"></i>
                        <p id="cameraStatusText" class="text-[10px] text-slate-300">Mengaktifkan kamera scanner...</p>
                    </div>
                    <div class="relative z-10 w-24 h-24 pointer-events-none">
                        <span class="absolute top-0 left-0 w-4 h-4 border-t-2 border-l-2 border-emerald-400 rounded-tl-lg"></span>
                        <span class="absolute top-0 right-0 w-4 h-4 border-t-2 border-r-2 border-emerald-400 rounded-tr-lg"></span>
                        <span class="absolute bottom-0 left-0 w-4 h-4 border-b-2 border-l-2 border-emerald-400 rounded-bl-lg"></span>
                        <span class="absolute bottom-0 right-0 w-4 h-4 border-b-2 border-r-2 border-emerald-400 rounded-br-lg"></span>
                        <div class="absolute left-1.5 right-1.5 h-0.5 bg-emerald-400 animate-scan-line"></div>
                    </div>
                </div>

                <form action="{{ $scanActionUrl }}" method="GET" class="space-y-2">
                    <div>
                        <label for="kode_unit_qr" class="block text-[10.5px] font-bold text-slate-200 mb-1">Kode Unit Charger</label>
                        <input type="text" id="kode_unit_qr" name="kode_unit_qr" required
                               placeholder="Contoh: QR-CHG-001"
                               class="w-full px-3 py-1.5 text-xs font-mono font-bold uppercase bg-white/[0.05] border border-white/15 rounded-lg text-white placeholder-slate-500 focus:outline-none focus:border-emerald-400">
                    </div>
                    <button type="submit" class="w-full py-2 px-3 bg-emerald-500 hover:bg-emerald-400 text-slate-950 text-[11px] font-extrabold rounded-lg transition cursor-pointer">
                        Lanjutkan ke Konfirmasi Charging
                    </button>
                </form>
            </div>
        </div>
    </div>

    <script>
        let qrMediaStream = null;

        function toggleDriverNotifDropdown(event) {
            event.stopPropagation();
            const dropdown = document.getElementById('driverNotifDropdown');
            if (dropdown) {
                dropdown.classList.toggle('hidden');
            }
        }

        function dismissDriverToast() {
            const toast = document.getElementById('driverToastAlert');
            if (toast) {
                toast.classList.add('opacity-0');
                setTimeout(() => toast.remove(), 300);
            }
        }

        document.addEventListener('click', function (event) {
            const wrapper = document.getElementById('driverNotifWrapper');
            const dropdown = document.getElementById('driverNotifDropdown');
            if (wrapper && dropdown && !wrapper.contains(event.target)) {
                dropdown.classList.add('hidden');
            }
        });

        document.addEventListener('DOMContentLoaded', function () {
            if (document.getElementById('driverToastAlert')) {
                setTimeout(dismissDriverToast, 4000);
            }
        });

        function openQrModal() {
            const modal = document.getElementById('qrScannerModal');
            const video = document.getElementById('qrVideoPreview');
            const statusText = document.getElementById('cameraStatusText');
            modal.classList.remove('hidden');

            if (navigator.mediaDevices && navigator.mediaDevices.getUserMedia) {
                navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' } })
                    .then(function (stream) {
                        qrMediaStream = stream;
                        video.srcObject = stream;
                        video.classList.remove('hidden');
                    })
                    .catch(function () {
                        video.classList.add('hidden');
                        statusText.textContent = 'Kamera tidak tersedia / tidak diizinkan. Ketik Kode Unit QR di bawah.';
                    });
            } else {
                statusText.textContent = 'Browser tidak mendukung kamera. Ketik Kode Unit QR di bawah.';
            }
        }

        function closeQrModal() {
            const modal = document.getElementById('qrScannerModal');
            const video = document.getElementById('qrVideoPreview');
            modal.classList.add('hidden');

            if (qrMediaStream) {
                qrMediaStream.getTracks().forEach(track => track.stop());
                qrMediaStream = null;
            }
            video.srcObject = null;
            video.classList.add('hidden');
        }

        (function () {
            const syncMapBounds = function () {
                if (typeof window.map !== 'undefined' && window.map && typeof window.map.invalidateSize === 'function') {
                    window.map.invalidateSize();
                }
            };
            window.addEventListener('resize', syncMapBounds);
            document.addEventListener('DOMContentLoaded', function () {
                setTimeout(syncMapBounds, 120);
                const mainEl = document.querySelector('main');
                if (mainEl && typeof ResizeObserver !== 'undefined') {
                    const observer = new ResizeObserver(syncMapBounds);
                    observer.observe(mainEl);
                }
            });
        })();
    </script>

    @stack('scripts')
</body>
</html>