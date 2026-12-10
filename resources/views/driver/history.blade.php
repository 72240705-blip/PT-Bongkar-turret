@extends('layouts.app')
@section('title', 'Riwayat Pengisian Daya')

@section('content')
@php
    $activeVehicle  = $vehicleFilter ?? 'semua';
    $vehicleChoices = $vehicleOptions ?? collect();
@endphp

<div class="flex flex-col gap-2 flex-1 min-h-0">

    <!-- Header Halaman (Tetap di Atas) -->
    <div class="shrink-0 bg-white px-3.5 py-2.5 rounded-xl border border-slate-200/80 shadow-2xs flex flex-wrap items-center justify-between gap-2">
        <div class="flex items-center gap-2.5 min-w-0">
            <div class="w-8 h-8 rounded-lg bg-emerald-50 border border-emerald-200/80 text-emerald-600 flex items-center justify-center text-xs shrink-0">
                <i class="fa-solid fa-clock-rotate-left"></i>
            </div>
            <div class="min-w-0 leading-tight">
                <div class="flex items-center gap-1.5 flex-wrap">
                    <h1 class="text-xs sm:text-sm font-extrabold text-slate-900 truncate">Riwayat Pengisian Daya</h1>
                    <span class="text-[9px] font-extrabold uppercase tracking-wider text-emerald-700 bg-emerald-50 px-1.5 py-0.5 rounded border border-emerald-200/80">
                        Log Aktivitas EV
                    </span>
                </div>
                <p class="text-[10.5px] text-slate-500 truncate mt-0.5">Pantau seluruh catatan transaksi pengisian daya, konsumsi energi, dan struk digital Anda.</p>
            </div>
        </div>
        <a href="{{ route('dashboard') }}" class="px-3 py-1.5 text-[11px] font-bold text-white bg-emerald-600 hover:bg-emerald-700 rounded-lg shadow-2xs transition flex items-center gap-1.5 shrink-0">
            <i class="fa-solid fa-bolt text-[10px]"></i> Isi Daya Sekarang
        </a>
    </div>

    <!-- 3 Kartu Ringkasan Statistik (Tetap di Atas) -->
    <div class="shrink-0 grid grid-cols-1 sm:grid-cols-3 gap-2">
        <div class="bg-white px-3 py-2 rounded-xl border border-slate-200/80 shadow-2xs flex items-center gap-2.5">
            <div class="w-7 h-7 rounded-lg bg-emerald-50 text-emerald-600 border border-emerald-200/60 flex items-center justify-center text-xs shrink-0">
                <i class="fa-solid fa-charging-station"></i>
            </div>
            <div class="min-w-0 leading-tight">
                <p class="text-[9px] font-bold text-slate-400 uppercase tracking-wider">Total Pengisian</p>
                <p class="text-xs sm:text-sm font-extrabold text-slate-900 mt-0.5">{{ $totalSesi }} <span class="text-[10.5px] font-semibold text-slate-500">Sesi</span></p>
            </div>
        </div>

        <div class="bg-white px-3 py-2 rounded-xl border border-slate-200/80 shadow-2xs flex items-center gap-2.5">
            <div class="w-7 h-7 rounded-lg bg-teal-50 text-teal-600 border border-teal-200/60 flex items-center justify-center text-xs shrink-0">
                <i class="fa-solid fa-bolt"></i>
            </div>
            <div class="min-w-0 leading-tight">
                <p class="text-[9px] font-bold text-slate-400 uppercase tracking-wider">Total Energi Terisi</p>
                <p class="text-xs sm:text-sm font-extrabold text-slate-900 mt-0.5">{{ number_format($totalKwh, 1, ',', '.') }} <span class="text-[10.5px] font-semibold text-slate-500">kWh</span></p>
            </div>
        </div>

        <div class="bg-white px-3 py-2 rounded-xl border border-slate-200/80 shadow-2xs flex items-center gap-2.5">
            <div class="w-7 h-7 rounded-lg bg-amber-50 text-amber-600 border border-amber-200/60 flex items-center justify-center text-xs shrink-0">
                <i class="fa-solid fa-wallet"></i>
            </div>
            <div class="min-w-0 leading-tight">
                <p class="text-[9px] font-bold text-slate-400 uppercase tracking-wider">Total Pengeluaran</p>
                <p class="text-xs sm:text-sm font-extrabold text-slate-900 mt-0.5 truncate">Rp {{ number_format($totalBiaya, 0, ',', '.') }}</p>
            </div>
        </div>
    </div>

    <!-- Filter Status, Filter Mobil & Pencarian (Tetap di Atas) -->
    <div class="shrink-0 bg-white px-3 py-2 rounded-xl border border-slate-200/80 shadow-2xs flex flex-col lg:flex-row lg:items-center justify-between gap-2">
        <div class="flex flex-wrap items-center gap-1">
            @foreach(['semua' => 'Semua', 'Selesai' => 'Selesai', 'Berjalan' => 'Berjalan'] as $key => $label)
                <a href="{{ route('pengemudi.history', ['status' => $key, 'kendaraan' => $activeVehicle, 'search' => $searchQuery]) }}"
                   class="px-2.5 py-1 rounded-lg text-[10.5px] font-bold transition {{ strtolower($statusFilter) === strtolower($key) ? 'bg-emerald-600 text-white shadow-2xs' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                    {{ $label }}
                </a>
            @endforeach
        </div>

        <form action="{{ route('pengemudi.history') }}" method="GET" class="flex flex-col sm:flex-row items-stretch sm:items-center gap-1.5 w-full lg:w-auto">
            <input type="hidden" name="status" value="{{ $statusFilter }}">

            @if($vehicleChoices->isNotEmpty())
                <div class="relative">
                    <select name="kendaraan" onchange="this.form.submit()"
                            class="w-full sm:w-40 px-2.5 py-1 text-[10.5px] font-bold text-slate-700 bg-slate-50 border border-slate-200 rounded-lg focus:bg-white focus:border-emerald-500 focus:outline-none cursor-pointer">
                        <option value="semua" {{ strtolower($activeVehicle) === 'semua' ? 'selected' : '' }}>
                            Semua Kendaraan
                        </option>
                        @foreach($vehicleChoices as $vName)
                            <option value="{{ $vName }}" {{ strtolower($activeVehicle) === strtolower($vName) ? 'selected' : '' }}>
                                {{ $vName }}
                            </option>
                        @endforeach
                    </select>
                </div>
            @endif

            <div class="relative w-full sm:w-52">
                <i class="fa-solid fa-magnifying-glass text-slate-400 text-[10px] absolute left-2.5 top-2"></i>
                <input type="text" name="search" value="{{ $searchQuery }}" placeholder="Cari stasiun, mobil, plat..."
                       class="w-full pl-7 pr-2.5 py-1 text-[10.5px] bg-slate-50 border border-slate-200 rounded-lg focus:bg-white focus:border-emerald-500 focus:outline-none">
            </div>

            @if($searchQuery !== '' || strtolower($activeVehicle) !== 'semua')
                <a href="{{ route('pengemudi.history', ['status' => $statusFilter]) }}" class="px-2.5 py-1 text-[10.5px] font-bold text-center text-slate-600 hover:text-slate-800 bg-slate-100 rounded-lg">
                    Reset
                </a>
            @endif
        </form>
    </div>

    <!-- Daftar Riwayat Pengisian Daya (Hanya Bagian Ini yang Scroll di Desktop) -->
    @if($histories->isEmpty())
        <div class="flex-1 min-h-0 overflow-y-auto bg-white p-6 rounded-xl border border-slate-200/80 shadow-2xs text-center flex flex-col items-center justify-center space-y-2">
            <div class="w-10 h-10 mx-auto rounded-xl bg-slate-100 text-slate-400 flex items-center justify-center text-base">
                <i class="fa-solid fa-clock-rotate-left"></i>
            </div>
            <h3 class="text-xs font-extrabold text-slate-900">Belum Ada Riwayat Pengisian Daya</h3>
            <p class="text-[10.5px] text-slate-500 max-w-md mx-auto">
                Riwayat sesi pengisian daya dan struk transaksi Anda akan otomatis muncul di halaman ini setelah Anda melakukan pengisian di SPKLU.
            </p>
            <div class="pt-1">
                <a href="{{ route('dashboard') }}" class="inline-flex items-center gap-1.5 px-3.5 py-1.5 text-[11px] font-bold text-white bg-emerald-600 hover:bg-emerald-700 rounded-lg shadow-2xs transition">
                    <i class="fa-solid fa-location-dot text-[10px]"></i> Cari SPKLU di Beranda
                </a>
            </div>
        </div>
    @else
        <div class="flex-1 min-h-0 overflow-y-auto pr-1 space-y-2">
            @foreach($histories as $item)
                @php
                    $isDone = strtolower($item['status']) === 'selesai';
                @endphp
                <div class="bg-white px-3.5 py-2.5 rounded-xl border border-slate-200/80 shadow-2xs hover:border-emerald-400 transition flex flex-col md:flex-row md:items-center justify-between gap-2.5">

                    <!-- Kiri: Info Stasiun, Mobil & Waktu -->
                    <div class="flex items-start gap-2.5 min-w-0">
                        <div class="w-7 h-7 rounded-lg {{ $isDone ? 'bg-emerald-50 text-emerald-600 border-emerald-200/80' : 'bg-amber-50 text-amber-600 border-amber-200/80' }} border flex items-center justify-center text-xs shrink-0 mt-0.5">
                            <i class="fa-solid {{ $isDone ? 'fa-circle-check' : 'fa-bolt fa-beat' }}"></i>
                        </div>

                        <div class="space-y-0.5 min-w-0">
                            <div class="flex flex-wrap items-center gap-1.5">
                                <span class="text-[9.5px] font-mono font-bold text-slate-400">#TRX-{{ str_pad($item['id'], 4, '0', STR_PAD_LEFT) }}</span>
                                <span class="text-[9px] font-extrabold px-2 py-0.2 rounded-full {{ $isDone ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-amber-50 text-amber-700 border border-amber-200' }}">
                                    {{ $item['status'] }}
                                </span>
                                <span class="text-[9px] font-bold px-1.5 py-0.2 rounded bg-slate-100 text-slate-600">
                                    Port #{{ $item['id_charger'] }} &bull; {{ $item['tipe_konektor'] }}
                                </span>
                                <span class="inline-flex items-center gap-1 text-[9px] font-bold px-1.5 py-0.2 rounded bg-emerald-50/80 text-emerald-800 border border-emerald-200/70">
                                    <i class="fa-solid fa-car-side text-emerald-600 text-[8.5px]"></i>
                                    {{ $item['kendaraan_nama'] }}
                                    @if(!empty($item['kendaraan_plat']))
                                        <span class="font-mono text-emerald-700/80">&bull; {{ $item['kendaraan_plat'] }}</span>
                                    @endif
                                </span>
                            </div>

                            <h3 class="text-xs sm:text-sm font-extrabold text-slate-900 truncate">{{ $item['stasiun_nama'] }}</h3>

                            @if($item['alamat'] && $item['alamat'] !== '-')
                                <p class="text-[10px] text-slate-500 truncate">{{ $item['alamat'] }}</p>
                            @endif

                            <div class="flex flex-wrap items-center gap-x-3 gap-y-0.5 text-[10px] text-slate-500">
                                @if($item['waktu_mulai'])
                                    <span>
                                        <i class="fa-regular fa-calendar mr-1 text-slate-400"></i>
                                        {{ $item['waktu_mulai']->translatedFormat('d M Y') }}
                                    </span>
                                    <span>
                                        <i class="fa-regular fa-clock mr-1 text-slate-400"></i>
                                        {{ $item['waktu_mulai']->format('H:i') }}
                                        @if($item['waktu_selesai'])
                                            &ndash; {{ $item['waktu_selesai']->format('H:i') }}
                                        @else
                                            &ndash; Sekarang
                                        @endif
                                        ({{ $item['durasi_menit'] }} menit)
                                    </span>
                                @endif
                            </div>
                        </div>
                    </div>

                    <!-- Kanan: Detail Energi, Biaya & Tombol Aksi -->
                    <div class="flex items-center justify-between md:justify-end gap-3 pt-2 md:pt-0 border-t md:border-t-0 border-slate-100 shrink-0">
                        <div class="text-left md:text-right leading-tight">
                            <p class="text-[10px] font-semibold text-slate-500">
                                {{ number_format($item['energi_kwh'], 2, ',', '.') }} kWh
                                <span class="text-slate-400">(@ Rp {{ number_format($item['tarif_kwh'], 0, ',', '.') }})</span>
                            </p>
                            <p class="text-xs sm:text-sm font-extrabold text-slate-900 mt-0.5">
                                Rp {{ number_format($item['total_biaya'], 0, ',', '.') }}
                            </p>
                            <p class="text-[9px] font-bold text-emerald-700">{{ $item['metode_pembayaran'] }}</p>
                        </div>

                        @if($isDone)
                            <a href="{{ route('charging.summary', ['id' => $item['id'], 'from' => 'history']) }}"
                               class="px-3 py-1 text-[10.5px] font-bold text-emerald-700 bg-emerald-50 hover:bg-emerald-600 hover:text-white border border-emerald-200 rounded-lg transition shrink-0">
                                Lihat Struk
                            </a>
                        @else
                            <a href="{{ route('charging.session', $item['id']) }}"
                               class="px-3 py-1 text-[10.5px] font-bold text-white bg-amber-500 hover:bg-amber-600 rounded-lg shadow-2xs transition shrink-0">
                                Pantau Sesi
                            </a>
                        @endif
                    </div>

                </div>
            @endforeach
        </div>
    @endif

</div>
@endsection