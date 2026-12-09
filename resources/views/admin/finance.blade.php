<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tarif & Transaksi — EVChargeHub Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=JetBrains+Mono:wght@500;600;700&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, sans-serif;
            -webkit-font-smoothing: antialiased;
            background-color: #F1F5F9;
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
        $urlTarifStore = Route::has('admin.finance.tarif.store') ? route('admin.finance.tarif.store') : '#';
        $tarifUpdateBase = Route::has('admin.finance.tarif.update')
            ? route('admin.finance.tarif.update', ['id' => '__ID__'])
            : url('/admin/finance/tarif/__ID__');
        $verifyBase = Route::has('admin.finance.transaksi.verify')
            ? route('admin.finance.transaksi.verify', ['id' => '__ID__'])
            : url('/admin/finance/transaksi/__ID__/verify');

        $rawTariffs      = $tariffs ?? $tarif ?? $skemaTarif ?? [];
        $rawTransactions = $transactions ?? $transaksi ?? $riwayatTransaksi ?? [];

        $tariffsList = collect($rawTariffs)->map(function ($item) {
            $t = is_object($item) && method_exists($item, 'toArray') ? $item->toArray() : (array) $item;
            $idTarif = $t['id_tarif'] ?? $t['id'] ?? 0;
            $updated = !empty($t['updated_at']) ? Carbon::parse($t['updated_at'])->format('d M Y') : '-';

            return array_merge($t, [
                'id_tarif'      => $idTarif,
                'nama_skema'    => $t['nama_skema'] ?? $t['nama_tarif'] ?? 'Skema Tarif #' . $idTarif,
                'kategori_daya' => $t['kategori_daya'] ?? $t['tipe_konektor'] ?? 'Standar EV',
                'cakupan'       => $t['cakupan'] ?? $t['keterangan'] ?? 'Seluruh Cabang SPKLU',
                'harga_per_kwh' => (float) ($t['harga_per_kwh'] ?? 2467),
                'biaya_admin'   => (float) ($t['biaya_admin'] ?? 0),
                'biaya_parkir'  => (float) ($t['biaya_parkir'] ?? 0),
                'status_tarif'  => $t['status_tarif'] ?? ((isset($t['is_active']) && !$t['is_active']) ? 'Nonaktif' : 'Aktif'),
                'updated_at'    => $updated,
            ]);
        });

        $transactionsList = collect($rawTransactions)->map(function ($item) {
            $trx = is_object($item) && method_exists($item, 'toArray') ? $item->toArray() : (array) $item;
            $idTrx = $trx['id_transaksi'] ?? $trx['id'] ?? 0;
            $waktu = $trx['waktu'] ?? (!empty($trx['created_at']) ? Carbon::parse($trx['created_at'])->format('d M Y, H:i') : '-');

            return array_merge($trx, [
                'id_transaksi'           => $idTrx,
                'kode_invoice'           => $trx['kode_invoice'] ?? $trx['kode_transaksi'] ?? ('INV-' . str_pad((string) $idTrx, 5, '0', STR_PAD_LEFT)),
                'waktu'                  => $waktu,
                'pengemudi'              => $trx['pengemudi'] ?? $trx['nama_pengemudi'] ?? $trx['nama_lengkap'] ?? 'Pengemudi EV',
                'kendaraan'              => $trx['kendaraan'] ?? $trx['nama_kendaraan'] ?? 'Kendaraan Listrik',
                'stasiun'                => $trx['stasiun'] ?? $trx['nama_stasiun'] ?? 'SPKLU',
                'kode_unit_qr'           => $trx['kode_unit_qr'] ?? '-',
                'kwh_terpakai'           => (float) ($trx['kwh_terpakai'] ?? $trx['kwh_terisi'] ?? $trx['energi_kwh'] ?? 0),
                'tarif_per_kwh_snapshot' => (float) ($trx['tarif_per_kwh_snapshot'] ?? $trx['harga_per_kwh'] ?? 2467),
                'biaya_admin'            => (float) ($trx['biaya_admin'] ?? 0),
                'biaya_parkir'           => (float) ($trx['biaya_parkir'] ?? 0),
                'total_tagihan'          => (float) ($trx['total_tagihan'] ?? $trx['total_bayar'] ?? $trx['total_biaya'] ?? 0),
                'metode_pembayaran'      => $trx['metode_pembayaran'] ?? 'QRIS',
                'status_pembayaran'      => $trx['status_pembayaran'] ?? 'Berhasil',
            ]);
        });

        $suksesList      = $transactionsList->where('status_pembayaran', 'Berhasil');
        $totalPendapatan = $suksesList->sum('total_tagihan');
        $totalFeeLayanan = $suksesList->sum('biaya_admin') + $suksesList->sum('biaya_parkir');
        $totalEnergiRp   = max(0, $totalPendapatan - $totalFeeLayanan);
        $totalKwh        = $suksesList->sum('kwh_terpakai');
        $avgTarif        = $tariffsList->count() > 0 ? round($tariffsList->avg('harga_per_kwh')) : 0;

        $countBermasalah = $transactionsList->whereIn('status_pembayaran', ['Gagal', 'Pending'])->count();
        $totalTrxCount   = max(1, $transactionsList->count());

        $qrisCount       = $transactionsList->where('metode_pembayaran', 'QRIS')->count();
        $vaCount         = $transactionsList->where('metode_pembayaran', 'Virtual Account')->count();
        $ewalletCount    = $transactionsList->where('metode_pembayaran', 'E-Wallet')->count();
        $ccCount         = $transactionsList->where('metode_pembayaran', 'Kartu Kredit')->count();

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
                   class="relative flex items-center gap-3 px-3.5 py-2.5 rounded-xl bg-gradient-to-r from-indigo-600/90 to-blue-600/90 text-white text-[13px] font-semibold shadow-md shadow-indigo-950/80 border border-indigo-400/20">
                    <span class="absolute left-0 top-2 bottom-2 w-1 rounded-r-full bg-cyan-300"></span>
                    <i class="fa-solid fa-file-invoice-dollar w-4 text-center text-xs text-cyan-200"></i>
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

        <!-- TOP FINTECH COMMAND BAR -->
        <header class="sticky top-0 z-20 bg-white/95 backdrop-blur-md border-b border-slate-200/90 px-6 lg:px-8 h-16 flex items-center justify-between shrink-0">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-xl bg-emerald-950 text-emerald-400 flex items-center justify-center text-sm shadow-xs">
                    <i class="fa-solid fa-coins"></i>
                </div>
                <div>
                    <h1 class="text-base font-extrabold text-slate-900 tracking-tight">Kebijakan Tarif & Buku Besar Transaksi</h1>
                    <p class="text-[11px] text-slate-500 hidden sm:block">Pengaturan tarif kWh, biaya layanan, dan audit invoice sesi pengisian daya</p>
                </div>
            </div>

            <div class="flex items-center gap-2.5">
                <button type="button" onclick="openSimModal()"
                        class="hidden sm:inline-flex items-center gap-2 px-3.5 py-2 rounded-xl bg-slate-100 hover:bg-slate-200/80 text-slate-800 text-xs font-bold transition cursor-pointer">
                    <i class="fa-solid fa-calculator text-indigo-600"></i>
                    <span>Simulasi Tarif</span>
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

                <button type="button" onclick="openAddTarifModal()"
                        class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-emerald-700 hover:bg-emerald-600 text-white text-xs font-bold shadow-sm transition cursor-pointer">
                    <i class="fa-solid fa-plus text-[11px]"></i>
                    <span>Skema Tarif Baru</span>
                </button>
            </div>
        </header>

        <!-- MAIN WORKSPACE -->
        <main class="flex-1 p-6 lg:p-8 max-w-[1440px] w-full mx-auto space-y-7">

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

            <!-- BARIS 1: TREASURY OVERVIEW (3 KOLOM ASIMETRIS 5 : 4 : 3) -->
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">

                <!-- Kolom 1 (5 Cols): Primary Emerald Revenue Vault -->
                <div class="lg:col-span-5 bg-gradient-to-br from-[#06211B] via-[#0B2E26] to-[#0F3D33] text-white rounded-2xl p-6 shadow-lg border border-emerald-800/60 flex flex-col justify-between relative overflow-hidden">
                    <div class="absolute -right-12 -top-12 w-44 h-44 rounded-full bg-emerald-400/10 blur-2xl pointer-events-none"></div>

                    <div class="flex items-center justify-between relative z-10">
                        <span class="inline-flex items-center gap-2 text-[11px] font-bold uppercase tracking-wider text-emerald-300">
                            <i class="fa-solid fa-vault"></i> Pendapatan Terverifikasi
                        </span>
                        <span class="px-2.5 py-0.5 rounded-full bg-emerald-400/15 border border-emerald-400/25 text-[10px] font-bold text-emerald-200">
                            {{ number_format((float) $totalKwh, 1, ',', '.') }} kWh Terjual
                        </span>
                    </div>

                    <div class="my-4 relative z-10">
                        <p class="text-[11px] text-emerald-200/70">Total Transaksi Berhasil</p>
                        <p class="font-mono-num text-3xl font-extrabold tracking-tight text-white mt-1">
                            Rp {{ number_format((float) $totalPendapatan, 0, ',', '.') }}
                        </p>
                    </div>

                    <div class="grid grid-cols-2 gap-3 pt-3.5 border-t border-white/10 text-xs relative z-10">
                        <div>
                            <p class="text-[10px] text-emerald-200/65 uppercase font-semibold">Penjualan Energi (kWh)</p>
                            <p class="font-mono-num font-bold text-emerald-300 mt-0.5">Rp {{ number_format((float) $totalEnergiRp, 0, ',', '.') }}</p>
                        </div>
                        <div>
                            <p class="text-[10px] text-emerald-200/65 uppercase font-semibold">Biaya Admin & Parkir</p>
                            <p class="font-mono-num font-bold text-cyan-300 mt-0.5">Rp {{ number_format((float) $totalFeeLayanan, 0, ',', '.') }}</p>
                        </div>
                    </div>
                </div>

                <!-- Kolom 2 (4 Cols): Payment Gateway Channel Mix -->
                <div class="lg:col-span-4 bg-white rounded-2xl border border-slate-200/90 p-5 shadow-2xs flex flex-col justify-between">
                    <div class="flex items-center justify-between mb-3">
                        <div>
                            <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Kanal Pembayaran</p>
                            <h2 class="text-sm font-extrabold text-slate-900 mt-0.5">Distribusi Metode Bayar</h2>
                        </div>
                        <span class="font-mono-num text-xs font-bold text-slate-500 bg-slate-100 px-2.5 py-1 rounded-lg">{{ $transactionsList->count() }} Invoice</span>
                    </div>

                    <div class="space-y-3 text-xs">
                        <div>
                            <div class="flex justify-between font-semibold mb-1">
                                <span class="text-slate-700"><i class="fa-solid fa-qrcode text-indigo-600 w-4"></i> QRIS Instan</span>
                                <span class="font-mono-num text-slate-900">{{ $qrisCount }} trx</span>
                            </div>
                            <div class="w-full h-1.5 bg-slate-100 rounded-full overflow-hidden">
                                <div class="h-full bg-indigo-600 rounded-full" style="width: {{ round(($qrisCount / $totalTrxCount) * 100) }}%"></div>
                            </div>
                        </div>

                        <div>
                            <div class="flex justify-between font-semibold mb-1">
                                <span class="text-slate-700"><i class="fa-solid fa-building-columns text-sky-600 w-4"></i> Virtual Account</span>
                                <span class="font-mono-num text-slate-900">{{ $vaCount }} trx</span>
                            </div>
                            <div class="w-full h-1.5 bg-slate-100 rounded-full overflow-hidden">
                                <div class="h-full bg-sky-500 rounded-full" style="width: {{ round(($vaCount / $totalTrxCount) * 100) }}%"></div>
                            </div>
                        </div>

                        <div>
                            <div class="flex justify-between font-semibold mb-1">
                                <span class="text-slate-700"><i class="fa-solid fa-wallet text-emerald-600 w-4"></i> E-Wallet & Kartu</span>
                                <span class="font-mono-num text-slate-900">{{ $ewalletCount + $ccCount }} trx</span>
                            </div>
                            <div class="w-full h-1.5 bg-slate-100 rounded-full overflow-hidden">
                                <div class="h-full bg-emerald-500 rounded-full" style="width: {{ round((($ewalletCount + $ccCount) / $totalTrxCount) * 100) }}%"></div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Kolom 3 (3 Cols): Dual Compact KPI Stack -->
                <div class="lg:col-span-3 flex flex-col gap-4">
                    <div class="flex-1 bg-white rounded-2xl border border-slate-200/90 p-4 shadow-2xs flex flex-col justify-between">
                        <div class="flex items-center justify-between">
                            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Rata-rata Tarif Dasar</span>
                            <span class="w-7 h-7 rounded-lg bg-indigo-50 text-indigo-600 flex items-center justify-center text-xs">
                                <i class="fa-solid fa-bolt"></i>
                            </span>
                        </div>
                        <div class="mt-2">
                            <p class="font-mono-num text-xl font-extrabold text-slate-900">Rp {{ number_format((float) $avgTarif, 0, ',', '.') }}<span class="text-xs font-medium text-slate-400">/kWh</span></p>
                            <p class="text-[11px] text-slate-500 mt-0.5">{{ $tariffsList->count() }} skema tarif aktif berlaku</p>
                        </div>
                    </div>

                    <div class="flex-1 bg-white rounded-2xl border border-slate-200/90 p-4 shadow-2xs flex flex-col justify-between">
                        <div class="flex items-center justify-between">
                            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Perlu Rekonsiliasi</span>
                            <span class="w-7 h-7 rounded-lg bg-amber-50 text-amber-600 flex items-center justify-center text-xs">
                                <i class="fa-solid fa-clock-rotate-left"></i>
                            </span>
                        </div>
                        <div class="mt-2 flex items-end justify-between">
                            <div>
                                <p class="font-mono-num text-xl font-extrabold text-slate-900">{{ $countBermasalah }} <span class="text-xs font-semibold text-slate-500">Invoice</span></p>
                                <p class="text-[11px] text-amber-700 font-medium mt-0.5">Pending / Gagal bayar</p>
                            </div>
                            <button type="button" onclick="filterAttentionTrx()"
                                    class="text-[11px] font-bold text-indigo-600 hover:underline cursor-pointer">
                                Cek &rarr;
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- BARIS 2: MATRIKS SKEMA TARIF AKTIF (CARD DECK) -->
            <section class="space-y-3.5">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                    <div>
                        <h2 class="text-sm font-extrabold text-slate-900 flex items-center gap-2">
                            <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                            <span>Matriks Kebijakan Tarif Listrik & Layanan</span>
                        </h2>
                        <p class="text-[11px] text-slate-500">Setiap sesi pengisian mengunci harga saat mulai (<code class="font-mono-num text-indigo-700 bg-indigo-50 px-1 rounded">tarif_per_kwh_snapshot</code>) sehingga perubahan tarif aman bagi transaksi lama.</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    @forelse($tariffsList as $idx => $t)
                        @php
                            $accentBorder = match($idx % 3) {
                                0 => 'border-t-sky-500',
                                1 => 'border-t-indigo-600',
                                default => 'border-t-amber-500',
                            };
                        @endphp
                        <div class="bg-white rounded-2xl border border-slate-200/90 border-t-4 {{ $accentBorder }} p-5 shadow-2xs hover:shadow-md transition flex flex-col justify-between">
                            <div>
                                <div class="flex items-start justify-between gap-2">
                                    <div>
                                        <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">{{ $t['kategori_daya'] }}</span>
                                        <h3 class="text-sm font-extrabold text-slate-900 mt-0.5">{{ $t['nama_skema'] }}</h3>
                                    </div>
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $t['status_tarif'] === 'Aktif' ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-slate-100 text-slate-500' }}">
                                        {{ $t['status_tarif'] }}
                                    </span>
                                </div>

                                <!-- Harga Utama per kWh -->
                                <div class="my-4 p-3.5 rounded-xl bg-slate-50 border border-slate-200/70">
                                    <p class="text-[10px] font-semibold uppercase text-slate-400">Tarif Energi Dasar</p>
                                    <p class="font-mono-num text-2xl font-extrabold text-slate-900 mt-0.5">
                                        Rp {{ number_format((float) $t['harga_per_kwh'], 0, ',', '.') }}
                                        <span class="text-xs font-semibold text-slate-500">/ kWh</span>
                                    </p>
                                </div>

                                <!-- Komponen Biaya Tambahan -->
                                <div class="space-y-2 text-xs">
                                    <div class="flex items-center justify-between">
                                        <span class="text-slate-500">Biaya Admin Sesi</span>
                                        <span class="font-mono-num font-bold text-slate-800">Rp {{ number_format((float) $t['biaya_admin'], 0, ',', '.') }}</span>
                                    </div>
                                    <div class="flex items-center justify-between">
                                        <span class="text-slate-500">Biaya Parkir / Bay</span>
                                        <span class="font-mono-num font-bold text-slate-800">
                                            {{ $t['biaya_parkir'] > 0 ? 'Rp ' . number_format((float) $t['biaya_parkir'], 0, ',', '.') : 'Gratis (Rp 0)' }}
                                        </span>
                                    </div>
                                    <div class="flex items-center justify-between">
                                        <span class="text-slate-500">Cakupan Cabang</span>
                                        <span class="font-semibold text-indigo-700">{{ $t['cakupan'] }}</span>
                                    </div>
                                </div>
                            </div>

                            <div class="mt-4 pt-3.5 border-t border-slate-100 flex items-center justify-between">
                                <span class="text-[10px] text-slate-400">Update: {{ $t['updated_at'] }}</span>
                                <button type="button"
                                        data-tarif="{{ e(json_encode($t)) }}"
                                        onclick="openEditTarifModal(this)"
                                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-slate-900 hover:bg-indigo-600 text-white text-[11px] font-bold transition cursor-pointer">
                                    <i class="fa-solid fa-sliders text-[10px]"></i>
                                    <span>Ubah Tarif</span>
                                </button>
                            </div>
                        </div>
                    @empty
                        <div class="md:col-span-3 bg-white rounded-2xl border border-slate-200/90 p-8 text-center text-xs text-slate-500">
                            Belum ada skema tarif terdaftar. Klik tombol <strong>Skema Tarif Baru</strong> untuk menambahkan kebijakan tarif pertama.
                        </div>
                    @endforelse
                </div>
            </section>

            <!-- BARIS 3: BUKU BESAR TRANSAKSI & SESI CHARGING -->
            <section class="bg-white rounded-2xl border border-slate-200/90 shadow-2xs overflow-hidden">

                <!-- Toolbar Buku Besar -->
                <div class="p-4 lg:p-5 bg-slate-50/90 border-b border-slate-200/80 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                    <div>
                        <h2 class="text-sm font-extrabold text-slate-900">Buku Besar Transaksi & Invoice Pengisian</h2>
                        <p class="text-[11px] text-slate-500">Klik tombol struk untuk melihat rincian kalkulasi kWh dan snapshot tarif terkunci</p>
                    </div>

                    <div class="flex flex-wrap items-center gap-2.5">
                        <div class="relative w-full sm:w-64">
                            <i class="fa-solid fa-magnifying-glass text-slate-400 text-xs absolute left-3.5 top-1/2 -translate-y-1/2"></i>
                            <input type="text" id="trxSearch" onkeyup="filterTransactions()"
                                   placeholder="Cari no. invoice, pengemudi, stasiun..."
                                   class="w-full pl-9 pr-3.5 py-2 bg-white border border-slate-200 rounded-xl text-xs text-slate-800 focus:outline-none focus:ring-2 focus:ring-indigo-500/30">
                        </div>

                        <select id="trxMethodFilter" onchange="filterTransactions()"
                                class="px-3 py-2 bg-white border border-slate-200 rounded-xl text-xs font-semibold text-slate-700 focus:outline-none focus:ring-2 focus:ring-indigo-500/30 cursor-pointer">
                            <option value="">Semua Metode</option>
                            <option value="QRIS">QRIS</option>
                            <option value="Virtual Account">Virtual Account</option>
                            <option value="E-Wallet">E-Wallet</option>
                            <option value="Kartu Kredit">Kartu Kredit</option>
                        </select>

                        <select id="trxStatusFilter" onchange="filterTransactions()"
                                class="px-3 py-2 bg-white border border-slate-200 rounded-xl text-xs font-semibold text-slate-700 focus:outline-none focus:ring-2 focus:ring-indigo-500/30 cursor-pointer">
                            <option value="">Semua Status</option>
                            <option value="Berhasil">Berhasil</option>
                            <option value="Pending">Pending</option>
                            <option value="Gagal">Gagal</option>
                        </select>
                    </div>
                </div>

                <!-- Tabel Transaksi -->
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-slate-900 text-slate-300 text-[10px] font-bold uppercase tracking-wider">
                                <th class="py-3.5 px-6">No. Invoice & Waktu</th>
                                <th class="py-3.5 px-4">Pengemudi & Kendaraan</th>
                                <th class="py-3.5 px-4">Lokasi SPKLU</th>
                                <th class="py-3.5 px-4">Konsumsi & Snapshot</th>
                                <th class="py-3.5 px-4">Total Tagihan</th>
                                <th class="py-3.5 px-4">Status</th>
                                <th class="py-3.5 px-6 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-xs">
                            @forelse($transactionsList as $trx)
                                @php
                                    $verifyUrl = str_replace('__ID__', (string) $trx['id_transaksi'], $verifyBase);
                                @endphp
                                <tr class="trx-row hover:bg-slate-50/90 transition"
                                    data-search="{{ strtolower($trx['kode_invoice'] . ' ' . $trx['pengemudi'] . ' ' . $trx['stasiun'] . ' ' . $trx['kendaraan']) }}"
                                    data-method="{{ $trx['metode_pembayaran'] }}"
                                    data-status="{{ $trx['status_pembayaran'] }}">

                                    <!-- Kolom 1: Invoice -->
                                    <td class="py-4 px-6 whitespace-nowrap">
                                        <p class="font-mono-num font-bold text-indigo-700">{{ $trx['kode_invoice'] }}</p>
                                        <p class="text-[11px] text-slate-400 mt-0.5">{{ $trx['waktu'] }}</p>
                                    </td>

                                    <!-- Kolom 2: Pengemudi -->
                                    <td class="py-4 px-4">
                                        <p class="font-bold text-slate-900">{{ $trx['pengemudi'] }}</p>
                                        <p class="text-[11px] text-slate-500 mt-0.5">{{ $trx['kendaraan'] }}</p>
                                    </td>

                                    <!-- Kolom 3: Stasiun & Port QR -->
                                    <td class="py-4 px-4">
                                        <p class="font-semibold text-slate-800">{{ $trx['stasiun'] }}</p>
                                        <span class="inline-block mt-1 font-mono-num text-[10px] font-bold px-2 py-0.5 rounded bg-slate-100 text-slate-600 border border-slate-200">
                                            Port: {{ $trx['kode_unit_qr'] }}
                                        </span>
                                    </td>

                                    <!-- Kolom 4: Energi & Snapshot Tarif -->
                                    <td class="py-4 px-4 whitespace-nowrap">
                                        <p class="font-mono-num font-bold text-slate-900">{{ number_format((float) $trx['kwh_terpakai'], 2, ',', '.') }} kWh</p>
                                        <p class="font-mono-num text-[10px] text-slate-500 mt-0.5">
                                            @ Rp {{ number_format((float) $trx['tarif_per_kwh_snapshot'], 0, ',', '.') }}/kWh
                                        </p>
                                    </td>

                                    <!-- Kolom 5: Total & Metode -->
                                    <td class="py-4 px-4 whitespace-nowrap">
                                        <p class="font-mono-num font-extrabold text-slate-900">Rp {{ number_format((float) $trx['total_tagihan'], 0, ',', '.') }}</p>
                                        <span class="text-[10px] font-semibold text-slate-500">{{ $trx['metode_pembayaran'] }}</span>
                                    </td>

                                    <!-- Kolom 6: Status -->
                                    <td class="py-4 px-4 whitespace-nowrap">
                                        @if($trx['status_pembayaran'] === 'Berhasil')
                                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span> Berhasil
                                            </span>
                                        @elseif($trx['status_pembayaran'] === 'Pending')
                                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-bold bg-amber-50 text-amber-700 border border-amber-200">
                                                <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span> Pending
                                            </span>
                                        @else
                                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-bold bg-rose-50 text-rose-700 border border-rose-200">
                                                <span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span> Gagal
                                            </span>
                                        @endif
                                    </td>

                                    <!-- Kolom 7: Aksi -->
                                    <td class="py-4 px-6 text-right whitespace-nowrap">
                                        <div class="inline-flex items-center gap-1.5">
                                            <button type="button"
                                                    data-trx="{{ e(json_encode($trx)) }}"
                                                    onclick="openReceiptModal(this)"
                                                    class="px-2.5 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-900 text-slate-700 hover:text-white text-[11px] font-bold transition cursor-pointer">
                                                <i class="fa-solid fa-receipt mr-1"></i> Struk
                                            </button>

                                            @if($trx['status_pembayaran'] !== 'Berhasil')
                                                <form method="POST" action="{{ $verifyUrl }}"
                                                      onsubmit="return confirm('Verifikasi manual invoice {{ addslashes($trx['kode_invoice']) }} menjadi Berhasil?')">
                                                    @csrf
                                                    @method('PATCH')
                                                    <button type="submit"
                                                            class="px-2.5 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-500 text-white text-[11px] font-bold transition cursor-pointer"
                                                            title="Rekonsiliasi Pembayaran">
                                                        <i class="fa-solid fa-check"></i> Verifikasi
                                                    </button>
                                                </form>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="py-12 px-6 text-center text-slate-400">
                                        <i class="fa-solid fa-file-invoice-dollar text-2xl mb-2 block text-slate-300"></i>
                                        <p class="font-semibold text-slate-600">Belum ada transaksi tercatat</p>
                                        <p class="text-[11px] mt-0.5">Invoice otomatis muncul setelah pengemudi menyelesaikan sesi pengisian daya.</p>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <!-- Footer Tabel -->
                <div class="px-6 py-3.5 bg-slate-50 border-t border-slate-200/80 flex items-center justify-between text-xs text-slate-500">
                    <span>Menampilkan <strong id="visibleTrxCount" class="text-slate-900">{{ $transactionsList->count() }}</strong> dari {{ $transactionsList->count() }} transaksi tercatat</span>
                    <span class="text-[11px] text-slate-400">Seluruh nominal dalam mata uang Rupiah (IDR)</span>
                </div>
            </section>
        </main>
    </div>

    <!-- MODAL 1: TAMBAH / EDIT SKEMA TARIF -->
    <div id="tarifModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-950/70 backdrop-blur-xs p-4">
        <div class="bg-white rounded-2xl border border-slate-200 shadow-2xl w-full max-w-lg overflow-hidden">
            <div class="px-6 py-4 bg-slate-900 text-white flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <div class="w-9 h-9 rounded-xl bg-emerald-500/20 border border-emerald-400/30 text-emerald-300 flex items-center justify-center text-sm">
                        <i class="fa-solid fa-tags"></i>
                    </div>
                    <div>
                        <h3 id="tarifModalTitle" class="text-sm font-bold">Ubah Kebijakan Tarif</h3>
                        <p class="text-[11px] text-slate-300">Berlaku otomatis untuk sesi pengisian daya berikutnya</p>
                    </div>
                </div>
                <button type="button" onclick="closeTarifModal()" class="text-slate-400 hover:text-white cursor-pointer">
                    <i class="fa-solid fa-xmark text-base"></i>
                </button>
            </div>

            <form id="tarifForm" method="POST" action="{{ $urlTarifStore }}" class="p-6 space-y-4 text-xs">
                @csrf
                <input type="hidden" name="_method" id="tarifMethod" value="POST">

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block font-bold text-slate-700 mb-1.5">Nama Skema Tarif *</label>
                        <input type="text" name="nama_skema" id="fieldSkema" required placeholder="Contoh: DC Fast Charging"
                               class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500/30">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1.5">Kategori Konektor / Daya *</label>
                        <input type="text" name="kategori_daya" id="fieldDaya" required placeholder="CCS2 • 50 - 60 kW"
                               class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500/30">
                    </div>
                </div>

                <div>
                    <label class="block font-bold text-slate-700 mb-1.5">Cakupan Cabang SPKLU *</label>
                    <input type="text" name="cakupan" id="fieldCakupan" required placeholder="Contoh: Seluruh Cabang Hub Kota"
                           class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500/30">
                </div>

                <div class="grid grid-cols-3 gap-3 p-3.5 rounded-xl bg-slate-50 border border-slate-200/80">
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Harga / kWh (Rp) *</label>
                        <input type="number" name="harga_per_kwh" id="fieldHargaKwh" required min="100"
                               class="w-full px-3 py-2 font-mono-num bg-white border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500/30">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Biaya Admin (Rp) *</label>
                        <input type="number" name="biaya_admin" id="fieldAdminFee" required min="0"
                               class="w-full px-3 py-2 font-mono-num bg-white border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500/30">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Biaya Parkir (Rp) *</label>
                        <input type="number" name="biaya_parkir" id="fieldParkirFee" required min="0"
                               class="w-full px-3 py-2 font-mono-num bg-white border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500/30">
                    </div>
                </div>

                <div id="tarifStatusWrap">
                    <label class="block font-bold text-slate-700 mb-1.5">Status Kebijakan Tarif</label>
                    <select name="status_tarif" id="fieldTarifStatus"
                            class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none">
                        <option value="Aktif">Aktif Berlaku</option>
                        <option value="Nonaktif">Nonaktif</option>
                    </select>
                </div>

                <div class="pt-3 border-t border-slate-100 flex justify-end gap-2.5">
                    <button type="button" onclick="closeTarifModal()"
                            class="px-4 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold transition cursor-pointer">
                        Batal
                    </button>
                    <button type="submit"
                            class="px-5 py-2.5 rounded-xl bg-emerald-700 hover:bg-emerald-600 text-white font-bold shadow-md transition cursor-pointer">
                        Simpan Kebijakan Tarif
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL 2: RINCIAN STRUK / INVOICE DIGITAL -->
    <div id="receiptModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-950/70 backdrop-blur-xs p-4">
        <div class="bg-white rounded-2xl border border-slate-200 shadow-2xl w-full max-w-md overflow-hidden">
            <div class="px-6 py-4 bg-slate-900 text-white flex items-center justify-between">
                <div>
                    <p class="text-[10px] uppercase tracking-widest text-cyan-300 font-bold">Struk Sesi Pengisian Daya</p>
                    <h3 id="recInvoice" class="font-mono-num text-sm font-extrabold mt-0.5">INV-0000</h3>
                </div>
                <button type="button" onclick="closeReceiptModal()" class="text-slate-400 hover:text-white cursor-pointer">
                    <i class="fa-solid fa-xmark text-base"></i>
                </button>
            </div>

            <div class="p-6 space-y-4 text-xs">
                <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200/80 space-y-2">
                    <div class="flex justify-between">
                        <span class="text-slate-400">Pengemudi</span>
                        <span id="recDriver" class="font-bold text-slate-900">-</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-slate-400">Kendaraan</span>
                        <span id="recVehicle" class="font-semibold text-slate-700">-</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-slate-400">Cabang & Port</span>
                        <span id="recStation" class="font-semibold text-slate-700 text-right">-</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-slate-400">Waktu Selesai</span>
                        <span id="recTime" class="text-slate-600">-</span>
                    </div>
                </div>

                <!-- Rincian Perhitungan -->
                <div class="space-y-2.5 border-t border-dashed border-slate-200 pt-3">
                    <div class="flex justify-between">
                        <span id="recEnergyLabel" class="text-slate-600">Energi (0 kWh × Rp 0)</span>
                        <span id="recEnergySubtotal" class="font-mono-num font-bold text-slate-900">Rp 0</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-slate-600">Biaya Admin Layanan</span>
                        <span id="recAdmin" class="font-mono-num font-semibold text-slate-800">Rp 0</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-slate-600">Biaya Parkir Bay</span>
                        <span id="recParkir" class="font-mono-num font-semibold text-slate-800">Rp 0</span>
                    </div>
                </div>

                <div class="p-3.5 rounded-xl bg-emerald-50 border border-emerald-200 flex items-center justify-between">
                    <div>
                        <p class="text-[10px] font-bold uppercase text-emerald-700">Total Dibayar (<span id="recMethod">QRIS</span>)</p>
                        <p id="recStatus" class="text-[11px] font-semibold text-emerald-600 mt-0.5">Status: Berhasil</p>
                    </div>
                    <p id="recTotal" class="font-mono-num text-lg font-extrabold text-emerald-900">Rp 0</p>
                </div>

                <button type="button" onclick="closeReceiptModal()"
                        class="w-full py-2.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-white font-bold transition cursor-pointer">
                    Tutup Rincian Struk
                </button>
            </div>
        </div>
    </div>

    <!-- MODAL 3: SIMULATOR KALKULATOR TAGIHAN PENGEMUDI -->
    <div id="simModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-950/70 backdrop-blur-xs p-4">
        <div class="bg-white rounded-2xl border border-slate-200 shadow-2xl w-full max-w-md overflow-hidden">
            <div class="px-6 py-4 bg-indigo-950 text-white flex items-center justify-between">
                <div class="flex items-center gap-2.5">
                    <i class="fa-solid fa-calculator text-cyan-300"></i>
                    <h3 class="text-sm font-bold">Simulasi Estimasi Tagihan Sesi</h3>
                </div>
                <button type="button" onclick="closeSimModal()" class="text-slate-400 hover:text-white cursor-pointer">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>
            <div class="p-6 space-y-4 text-xs">
                <div>
                    <label class="block font-bold text-slate-700 mb-1.5">Pilih Skema Tarif</label>
                    <select id="simTarifSelect" onchange="calculateSim()"
                            class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl font-semibold">
                        @forelse($tariffsList as $t)
                            <option value="{{ $t['harga_per_kwh'] }}" data-admin="{{ $t['biaya_admin'] }}" data-parkir="{{ $t['biaya_parkir'] }}">
                                {{ $t['nama_skema'] }} (Rp {{ number_format((float) $t['harga_per_kwh'], 0, ',', '.') }}/kWh)
                            </option>
                        @empty
                            <option value="2467" data-admin="2500" data-parkir="0">Tarif Standar (Rp 2.467/kWh)</option>
                        @endforelse
                    </select>
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1.5">Simulasi Daya Terisi (kWh)</label>
                    <input type="number" id="simKwhInput" value="25" min="1" max="150" oninput="calculateSim()"
                           class="w-full px-3.5 py-2.5 font-mono-num bg-slate-50 border border-slate-200 rounded-xl font-bold">
                </div>
                <div class="p-4 rounded-xl bg-slate-900 text-white space-y-2">
                    <div class="flex justify-between text-slate-400">
                        <span>Biaya Energi Listrik</span>
                        <span id="simEnergyOut" class="font-mono-num text-white">Rp 0</span>
                    </div>
                    <div class="flex justify-between text-slate-400">
                        <span>Biaya Admin + Parkir</span>
                        <span id="simFeeOut" class="font-mono-num text-white">Rp 0</span>
                    </div>
                    <div class="border-t border-white/15 pt-2 flex justify-between items-center">
                        <span class="font-bold text-cyan-300">Estimasi Tagihan Akhir</span>
                        <span id="simTotalOut" class="font-mono-num text-lg font-extrabold text-emerald-400">Rp 0</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        const tarifStoreUrl = @json($urlTarifStore);
        const tarifUpdateTemplate = @json($tarifUpdateBase);
        const formatRp = (num) => 'Rp ' + Math.round(num).toLocaleString('id-ID');

        function filterTransactions() {
            const q      = document.getElementById('trxSearch').value.toLowerCase();
            const method = document.getElementById('trxMethodFilter').value;
            const status = document.getElementById('trxStatusFilter').value;
            let count    = 0;

            document.querySelectorAll('.trx-row').forEach(row => {
                const show = row.dataset.search.includes(q)
                          && (!method || row.dataset.method === method)
                          && (!status || row.dataset.status === status);
                row.style.display = show ? '' : 'none';
                if (show) count++;
            });
            document.getElementById('visibleTrxCount').textContent = count;
        }

        function filterAttentionTrx() {
            document.getElementById('trxMethodFilter').value = '';
            document.getElementById('trxStatusFilter').value = 'Pending';
            filterTransactions();
        }

        function openAddTarifModal() {
            document.getElementById('tarifModalTitle').textContent = 'Tambah Skema Tarif Baru';
            document.getElementById('tarifForm').action = tarifStoreUrl;
            document.getElementById('tarifMethod').value = 'POST';
            document.getElementById('fieldSkema').value = '';
            document.getElementById('fieldDaya').value = '';
            document.getElementById('fieldCakupan').value = '';
            document.getElementById('fieldHargaKwh').value = '2500';
            document.getElementById('fieldAdminFee').value = '2500';
            document.getElementById('fieldParkirFee').value = '0';
            document.getElementById('tarifStatusWrap').classList.add('hidden');
            document.getElementById('tarifModal').classList.replace('hidden', 'flex');
        }

        function openEditTarifModal(btn) {
            const t = JSON.parse(btn.getAttribute('data-tarif'));
            document.getElementById('tarifModalTitle').textContent = 'Ubah Skema: ' + t.nama_skema;
            document.getElementById('tarifForm').action = tarifUpdateTemplate.replace('__ID__', t.id_tarif);
            document.getElementById('tarifMethod').value = 'PUT';
            document.getElementById('fieldSkema').value = t.nama_skema;
            document.getElementById('fieldDaya').value = t.kategori_daya;
            document.getElementById('fieldCakupan').value = t.cakupan;
            document.getElementById('fieldHargaKwh').value = t.harga_per_kwh;
            document.getElementById('fieldAdminFee').value = t.biaya_admin;
            document.getElementById('fieldParkirFee').value = t.biaya_parkir;
            document.getElementById('fieldTarifStatus').value = t.status_tarif;
            document.getElementById('tarifStatusWrap').classList.remove('hidden');
            document.getElementById('tarifModal').classList.replace('hidden', 'flex');
        }

        function closeTarifModal() {
            document.getElementById('tarifModal').classList.replace('flex', 'hidden');
        }

        function openReceiptModal(btn) {
            const trx = JSON.parse(btn.getAttribute('data-trx'));
            const kwh = parseFloat(trx.kwh_terpakai) || 0;
            const snap = parseFloat(trx.tarif_per_kwh_snapshot) || 0;
            const admin = parseFloat(trx.biaya_admin) || 0;
            const parkir = parseFloat(trx.biaya_parkir) || 0;
            const total = parseFloat(trx.total_tagihan) || 0;
            const energySub = snap > 0 ? kwh * snap : Math.max(0, total - admin - parkir);

            document.getElementById('recInvoice').textContent = trx.kode_invoice;
            document.getElementById('recDriver').textContent = trx.pengemudi;
            document.getElementById('recVehicle').textContent = trx.kendaraan;
            document.getElementById('recStation').textContent = trx.stasiun + ' (' + trx.kode_unit_qr + ')';
            document.getElementById('recTime').textContent = trx.waktu;
            document.getElementById('recEnergyLabel').textContent = `Energi (${kwh} kWh × ${formatRp(snap)})`;
            document.getElementById('recEnergySubtotal').textContent = formatRp(energySub);
            document.getElementById('recAdmin').textContent = formatRp(admin);
            document.getElementById('recParkir').textContent = formatRp(parkir);
            document.getElementById('recMethod').textContent = trx.metode_pembayaran;
            document.getElementById('recStatus').textContent = 'Status Pembayaran: ' + trx.status_pembayaran;
            document.getElementById('recTotal').textContent = formatRp(total);

            document.getElementById('receiptModal').classList.replace('hidden', 'flex');
        }

        function closeReceiptModal() {
            document.getElementById('receiptModal').classList.replace('flex', 'hidden');
        }

        function openSimModal() {
            calculateSim();
            document.getElementById('simModal').classList.replace('hidden', 'flex');
        }

        function closeSimModal() {
            document.getElementById('simModal').classList.replace('flex', 'hidden');
        }

        function calculateSim() {
            const sel    = document.getElementById('simTarifSelect');
            const opt    = sel.options[sel.selectedIndex];
            const harga  = parseFloat(opt.value) || 0;
            const admin  = parseFloat(opt.getAttribute('data-admin')) || 0;
            const parkir = parseFloat(opt.getAttribute('data-parkir')) || 0;
            const kwh    = parseFloat(document.getElementById('simKwhInput').value) || 0;

            const energi = harga * kwh;
            const fee    = admin + parkir;
            document.getElementById('simEnergyOut').textContent = formatRp(energi);
            document.getElementById('simFeeOut').textContent = formatRp(fee);
            document.getElementById('simTotalOut').textContent = formatRp(energi + fee);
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