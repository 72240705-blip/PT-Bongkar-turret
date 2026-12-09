<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Riwayat Pengisian — EVChargeHub</title>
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

        $listRiwayat = $riwayatSesi ?? collect();
        $listChargers = $chargers ?? collect();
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
                   class="flex items-center gap-2.5 px-3 py-2 rounded-lg bg-gradient-to-r from-emerald-600 to-teal-600 text-white text-xs font-semibold shadow-sm shadow-emerald-950/50">
                    <i class="fa-solid fa-clock-rotate-left w-4 text-center text-emerald-100 text-[11px]"></i>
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
                <span class="text-xs font-semibold text-slate-900">Riwayat Pengisian Daya</span>
            </div>

            <div class="flex items-center gap-2 lg:gap-3">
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
                    <span class="font-semibold truncate max-w-[220px]">{{ $stasiun->nama_stasiun ?? 'SPKLU PLN UP3 Yogyakarta (Tugu)' }}</span>
                </div>
            </div>
        </header>

        <!-- MAIN WORKSPACE -->
        <main class="flex-1 p-4 lg:p-5 max-w-7xl w-full mx-auto space-y-4">

            <!-- 3 RINGKASAN STATISTIK RIWAYAT -->
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div class="bg-white rounded-xl border border-slate-200/90 p-3.5 shadow-2xs">
                    <div class="flex items-center justify-between">
                        <span class="text-[11px] font-medium text-slate-500">Total Sesi Tercatat</span>
                        <div class="w-7 h-7 rounded-lg bg-indigo-50 text-indigo-600 flex items-center justify-center text-xs">
                            <i class="fa-solid fa-clock-rotate-left"></i>
                        </div>
                    </div>
                    <p class="font-mono-num text-lg font-bold text-slate-900 mt-1.5 leading-tight">
                        {{ $totalSesi ?? 0 }} <span class="text-[11px] font-semibold text-slate-500">Sesi</span>
                    </p>
                    <p class="text-[10.5px] text-slate-500 mt-0.5">Seluruh transaksi pengisian pada stasiun</p>
                </div>

                <div class="bg-white rounded-xl border border-slate-200/90 p-3.5 shadow-2xs">
                    <div class="flex items-center justify-between">
                        <span class="text-[11px] font-medium text-slate-500">Akumulasi Energi Keluar</span>
                        <div class="w-7 h-7 rounded-lg bg-blue-50 text-blue-600 flex items-center justify-center text-xs">
                            <i class="fa-solid fa-bolt"></i>
                        </div>
                    </div>
                    <p class="font-mono-num text-lg font-bold text-slate-900 mt-1.5 leading-tight">
                        {{ number_format($totalEnergi ?? 0, 1, ',', '.') }} <span class="text-[11px] font-semibold text-slate-500">kWh</span>
                    </p>
                    <p class="text-[10.5px] text-slate-500 mt-0.5">Total daya listrik terdistribusi</p>
                </div>

                <div class="bg-white rounded-xl border border-slate-200/90 p-3.5 shadow-2xs">
                    <div class="flex items-center justify-between">
                        <span class="text-[11px] font-medium text-slate-500">Total Nilai Transaksi</span>
                        <div class="w-7 h-7 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center text-xs">
                            <i class="fa-solid fa-receipt"></i>
                        </div>
                    </div>
                    <p class="font-mono-num text-lg font-bold text-slate-900 mt-1.5 leading-tight">
                        Rp {{ number_format($totalPendapatan ?? 0, 0, ',', '.') }}
                    </p>
                    <p class="text-[10.5px] text-emerald-600 font-medium mt-0.5">Pendapatan kotor stasiun</p>
                </div>
            </div>

            <!-- FILTER & PENCARIAN RIWAYAT -->
            <div class="bg-white rounded-xl border border-slate-200/90 shadow-xs p-4">
                <div class="pb-3 border-b border-slate-100">
                    <h1 class="text-base font-bold text-slate-900 tracking-tight">Log Sesi & Transaksi Pengisian</h1>
                    <p class="text-[11px] text-slate-500 mt-0.5">
                        Rekam jejak penggunaan unit charger oleh pengemudi kendaraan listrik di stasiun ini.
                    </p>
                </div>

                <form method="GET" action="{{ route('operator.history.index') }}" class="pt-3 flex flex-wrap items-center justify-between gap-2.5">
                    <div class="flex flex-wrap items-center gap-2 flex-1">
                        <div class="relative w-full sm:w-56">
                            <i class="fa-solid fa-magnifying-glass text-slate-400 text-[11px] absolute left-2.5 top-1/2 -translate-y-1/2"></i>
                            <input type="text" name="search" value="{{ request('search') }}"
                                   placeholder="Cari nama pengemudi / kode port..."
                                   class="w-full pl-7 pr-2.5 py-1.5 bg-slate-50 border border-slate-200 rounded-lg text-xs text-slate-800 focus:bg-white focus:outline-none focus:ring-2 focus:ring-emerald-500/30 focus:border-emerald-500">
                        </div>

                        <select name="charger" onchange="this.form.submit()"
                                class="px-2.5 py-1.5 bg-slate-50 border border-slate-200 rounded-lg text-xs text-slate-700 focus:bg-white focus:outline-none focus:ring-2 focus:ring-emerald-500/30 focus:border-emerald-500 cursor-pointer">
                            <option value="">Semua Unit Port</option>
                            @foreach($listChargers as $unit)
                                <option value="{{ $unit->id_charger }}" {{ request('charger') == $unit->id_charger ? 'selected' : '' }}>
                                    {{ $unit->kode_perangkat }} ({{ $unit->tipe_konektor }})
                                </option>
                            @endforeach
                        </select>

                        <select name="status" onchange="this.form.submit()"
                                class="px-2.5 py-1.5 bg-slate-50 border border-slate-200 rounded-lg text-xs text-slate-700 focus:bg-white focus:outline-none focus:ring-2 focus:ring-emerald-500/30 focus:border-emerald-500 cursor-pointer">
                            <option value="">Semua Status</option>
                            <option value="Selesai" {{ request('status') == 'Selesai' ? 'selected' : '' }}>Selesai</option>
                            <option value="Berlangsung" {{ request('status') == 'Berlangsung' ? 'selected' : '' }}>Berlangsung</option>
                            <option value="Dihentikan" {{ request('status') == 'Dihentikan' ? 'selected' : '' }}>Dihentikan</option>
                        </select>

                        @if(request()->hasAny(['search', 'charger', 'status']) && (request('search') || request('charger') || request('status')))
                            <a href="{{ route('operator.history.index') }}"
                               class="px-2.5 py-1.5 rounded-lg bg-slate-200/80 hover:bg-slate-300/80 text-slate-700 text-xs font-medium transition">
                                Reset Filter
                            </a>
                        @endif
                    </div>

                    <span class="text-[11px] text-slate-500 font-medium">
                        Menampilkan <strong class="text-slate-800 tabular-nums">{{ $listRiwayat->count() }}</strong> riwayat sesi
                    </span>
                </form>
            </div>

            <!-- TABEL RIWAYAT PENGISIAN -->
            <div class="bg-white rounded-xl border border-slate-200/90 shadow-xs overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-slate-800 text-slate-200 text-[10.5px] font-semibold uppercase tracking-wider">
                                <th class="py-2.5 px-4">Waktu Pengisian</th>
                                <th class="py-2.5 px-3">Unit Port</th>
                                <th class="py-2.5 px-3">Pengemudi</th>
                                <th class="py-2.5 px-3">Energi (kWh)</th>
                                <th class="py-2.5 px-3">Total Biaya</th>
                                <th class="py-2.5 px-3">Pembayaran</th>
                                <th class="py-2.5 px-4 text-right">Status Sesi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-xs">
                            @if($listRiwayat->count() > 0)
                                @foreach($listRiwayat as $item)
                                @php
                                    $waktuMulai = isset($item->waktu_mulai) ? Carbon::parse($item->waktu_mulai)->format('d M Y • H:i') : '-';
                                    $waktuSelesai = isset($item->waktu_selesai) ? Carbon::parse($item->waktu_selesai)->format('H:i') : 'Aktif';
                                @endphp
                                <tr class="hover:bg-slate-50">
                                    <td class="py-2.5 px-4 font-mono-num text-[11px] text-slate-600">
                                        <span class="font-semibold text-slate-800 block">{{ $waktuMulai }}</span>
                                        <span class="text-[10px] text-slate-400">Selesai: {{ $waktuSelesai }}</span>
                                    </td>
                                    <td class="py-2.5 px-3">
                                        <span class="font-mono-num text-[11px] font-bold text-slate-900 bg-slate-100 px-2 py-0.5 rounded border border-slate-200">
                                            {{ $item->kode_perangkat }}
                                        </span>
                                        <span class="text-[10.5px] text-slate-500 block mt-0.5">{{ $item->tipe_konektor }}</span>
                                    </td>
                                    <td class="py-2.5 px-3 text-[11.5px] font-medium text-slate-800">{{ $item->nama_pengemudi }}</td>
                                    <td class="py-2.5 px-3 font-mono-num text-[11.5px] font-semibold text-blue-600">
                                        {{ number_format($item->energi_val, 2, ',', '.') }} kWh
                                    </td>
                                    <td class="py-2.5 px-3 font-mono-num text-[11.5px] font-semibold text-slate-900">
                                        Rp {{ number_format($item->biaya_val, 0, ',', '.') }}
                                    </td>
                                    <td class="py-2.5 px-3 text-[11.5px] text-slate-600">{{ $item->metode_bayar }}</td>
                                    <td class="py-2.5 px-4 text-right">
                                        @if($item->status_val === 'Selesai')
                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10.5px] font-semibold bg-emerald-100 text-emerald-800">
                                                <i class="fa-solid fa-check text-[9px]"></i> Selesai
                                            </span>
                                        @elseif(in_array($item->status_val, ['Aktif', 'Berlangsung', 'Mengisi']))
                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10.5px] font-semibold bg-amber-100 text-amber-800">
                                                <span class="w-1.5 h-1.5 rounded-full bg-amber-500 animate-pulse"></span> Berlangsung
                                            </span>
                                        @else
                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10.5px] font-semibold bg-slate-100 text-slate-700">
                                                {{ $item->status_val }}
                                            </span>
                                        @endif
                                    </td>
                                </tr>
                                @endforeach
                            @else
                                <tr>
                                    <td colspan="7" class="py-9 px-4 text-center">
                                        <div class="w-9 h-9 rounded-xl bg-slate-100 text-slate-400 flex items-center justify-center mx-auto mb-2 text-xs">
                                            <i class="fa-solid fa-charging-station"></i>
                                        </div>
                                        <p class="text-xs font-semibold text-slate-700">Belum Ada Riwayat Pengisian</p>
                                        <p class="text-[11px] text-slate-400 max-w-md mx-auto mt-0.5 leading-relaxed">
                                            Stasiun ini belum memiliki catatan sesi pengisian kendaraan listrik. Data transaksi akan otomatis muncul di tabel ini setelah pengemudi mulai menggunakan port charger.
                                        </p>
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