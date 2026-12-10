@extends('layouts.app')
@section('title', 'Konfirmasi Pengisian Daya')

@section('content')
@php
    $walletRouteName = collect([
        'dompet.index',
        'pengemudi.wallet',
        'driver.wallet',
        'wallet.index',
        'wallet',
        'pengemudi.profil',
        'driver.profile',
        'profile.edit',
    ])->first(fn ($name) => \Illuminate\Support\Facades\Route::has($name));

    if ($walletRouteName) {
        $walletUrl = route($walletRouteName);
    } else {
        $matchedRoute = collect(\Illuminate\Support\Facades\Route::getRoutes()->get('GET') ?? [])
            ->first(fn ($r) => !str_contains($r->uri(), '{') && (
                str_contains($r->uri(), 'wallet') ||
                str_contains($r->uri(), 'dompet') ||
                str_contains($r->uri(), 'topup') ||
                str_contains($r->uri(), 'profil')
            ));
        $walletUrl = $matchedRoute ? url($matchedRoute->uri()) : route('dashboard');
    }
@endphp

<div class="w-full space-y-3 text-slate-900">

    <!-- Header Banner Stasiun -->
    <div class="relative overflow-hidden bg-gradient-to-br from-[#0b172a] via-[#0d2229] to-[#06241d] rounded-xl px-4 py-3 text-white shadow-2xs border border-emerald-400/20">
        <div class="absolute -right-10 -top-10 w-36 h-36 rounded-full bg-emerald-500/15 blur-2xl pointer-events-none"></div>
        <div class="relative flex flex-wrap items-center justify-between gap-3">
            <div class="space-y-1 min-w-0">
                <span class="inline-flex items-center gap-1.5 text-[9.5px] font-bold text-emerald-300 bg-emerald-500/15 px-2 py-0.5 rounded-full border border-emerald-400/30">
                    <i class="fa-solid fa-bolt text-[9px]"></i> Konfirmasi Sesi Charging
                </span>
                <h1 class="text-sm sm:text-base font-extrabold text-white tracking-tight truncate">{{ $stasiunNama }}</h1>
                <p class="text-[10.5px] text-slate-300 flex flex-wrap items-center gap-1.5">
                    <span class="px-2 py-0.5 rounded bg-white/10 border border-white/10 font-semibold text-white text-[10px]">Charger #{{ $idCharger }}</span>
                    <span>&bull;</span>
                    <span>Konektor <strong class="text-emerald-300">{{ $tipeKonektor }}</strong></span>
                    <span>&bull;</span>
                    <span>Tarif <strong class="text-emerald-300">Rp {{ number_format($tarifPerKwh, 0, ',', '.') }}/kWh</strong></span>
                </p>
            </div>
            <a href="{{ route('dashboard') }}" class="px-3 py-1.5 text-[10.5px] font-bold text-white bg-white/10 hover:bg-white/20 border border-white/15 rounded-lg transition flex items-center gap-1.5 shrink-0">
                <i class="fa-solid fa-arrow-left text-[9.5px]"></i> Kembali
            </a>
        </div>
    </div>

    @if(session('error'))
        <div class="bg-rose-950/80 border border-rose-500/40 text-rose-200 px-3.5 py-2.5 rounded-xl text-[11px] font-bold flex items-center justify-between gap-3 shadow-2xs">
            <span><i class="fa-solid fa-circle-exclamation mr-1 text-rose-400"></i> {{ session('error') }}</span>
            <a href="{{ $walletUrl }}" class="px-3 py-1 bg-rose-500 text-white rounded-lg font-bold hover:bg-rose-400 transition shrink-0 text-[10.5px]">
                Top Up Saldo
            </a>
        </div>
    @endif

    <!-- Grid Desktop 12 Kolom -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-3 items-start">

        <!-- Kolom Kiri (5 Kolom): Kartu Kendaraan Utama -->
        <div class="lg:col-span-5 bg-white p-4 rounded-xl border border-slate-200/80 shadow-2xs space-y-3 text-slate-900">
            <div class="flex items-center justify-between gap-2">
                <h2 class="text-xs font-extrabold text-slate-900 flex items-center gap-2">
                    <span class="w-5 h-5 rounded-md bg-emerald-600 text-white flex items-center justify-center text-[10px] font-bold">1</span>
                    <span>Kendaraan Utama Terdeteksi</span>
                </h2>
                <span class="text-[9.5px] font-extrabold px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 flex items-center gap-1 shrink-0">
                    <i class="fa-solid fa-star text-amber-500 text-[8.5px]"></i> Utama
                </span>
            </div>

            <div class="p-3 rounded-xl bg-slate-50 border border-slate-200/80 space-y-3">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-emerald-500 to-teal-600 text-white flex items-center justify-center text-sm shadow-2xs shrink-0">
                        <i class="fa-solid fa-car-side"></i>
                    </div>
                    <div class="min-w-0">
                        <h3 class="text-xs font-extrabold text-slate-900 truncate">{{ $primaryVehicle['nama'] }}</h3>
                        <span class="inline-block mt-1 px-2 py-0.5 rounded bg-slate-900 text-white font-mono text-[10px] font-bold tracking-wider">
                            {{ $primaryVehicle['plat'] }}
                        </span>
                    </div>
                </div>

                <div class="grid grid-cols-3 gap-1.5 pt-2.5 border-t border-slate-200/80 text-center">
                    <div class="bg-white p-2 rounded-lg border border-slate-200/70">
                        <p class="text-[9px] text-slate-400 font-bold uppercase">Port</p>
                        <p class="text-[11px] font-extrabold text-slate-800 mt-0.5 truncate">{{ $primaryVehicle['konektor'] }}</p>
                    </div>
                    <div class="bg-white p-2 rounded-lg border border-slate-200/70">
                        <p class="text-[9px] text-slate-400 font-bold uppercase">Kapasitas</p>
                        <p class="text-[11px] font-extrabold text-slate-800 mt-0.5">{{ $primaryVehicle['kapasitas'] }} kWh</p>
                    </div>
                    <div class="bg-white p-2 rounded-lg border border-slate-200/70">
                        <p class="text-[9px] text-slate-400 font-bold uppercase">Baterai</p>
                        <p class="text-[11px] font-extrabold text-emerald-600 mt-0.5">{{ $initialBattery }}%</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Kolom Kanan (7 Kolom): Validasi Port & Form Target -->
        <div class="lg:col-span-7 text-slate-900">
            @if(!$isPortCompatible)
                <div class="bg-white border border-rose-200 p-4 rounded-xl space-y-3 shadow-2xs">
                    <div class="flex items-start gap-3">
                        <div class="w-9 h-9 rounded-xl bg-rose-50 border border-rose-200 text-rose-600 flex items-center justify-center text-sm shrink-0">
                            <i class="fa-solid fa-plug-circle-xmark"></i>
                        </div>
                        <div>
                            <h3 class="text-xs font-extrabold text-rose-900">Port Konektor Tidak Kompatibel</h3>
                            <p class="text-[11px] text-rose-700 mt-0.5 leading-relaxed">
                                Kendaraan utama Anda (<strong>{{ $primaryVehicle['nama'] }}</strong>) menggunakan konektor
                                <strong>{{ $primaryVehicle['konektor'] }}</strong>, sedangkan charger yang dipilih bertipe
                                <strong>{{ $tipeKonektor }}</strong>. Silakan pilih charger lain yang sesuai atau ubah kendaraan utama Anda.
                            </p>
                        </div>
                    </div>
                    <div>
                        <button type="button" disabled class="w-full py-2.5 rounded-xl text-[11px] font-bold bg-slate-200 text-slate-400 cursor-not-allowed">
                            Mulai Pengisian Daya (Konektor Tidak Cocok)
                        </button>
                    </div>
                </div>
            @else
                <form action="{{ route('charging.start') }}" method="POST" id="chargingConfirmForm" class="bg-white p-4 rounded-xl border border-slate-200/80 shadow-2xs space-y-3.5">
                    @csrf
                    <input type="hidden" name="id_charger" value="{{ $idCharger }}">
                    <input type="hidden" name="stasiun_nama" value="{{ $stasiunNama }}">
                    <input type="hidden" name="tipe_konektor" value="{{ $tipeKonektor }}">
                    <input type="hidden" name="tarif_per_kwh" value="{{ $tarifPerKwh }}">
                    <input type="hidden" name="kendaraan_nama" value="{{ $primaryVehicle['nama'] }}">
                    <input type="hidden" name="kendaraan_plat" value="{{ $primaryVehicle['plat'] }}">
                    <input type="hidden" name="baterai_awal" value="{{ $initialBattery }}">
                    <input type="hidden" name="kapasitas_baterai" value="{{ $primaryVehicle['kapasitas'] }}">
                    <input type="hidden" name="estimasi_biaya" id="estimasiBiayaInput" value="0">

                    <div>
                        <h2 class="text-xs font-extrabold text-slate-900 flex items-center gap-2">
                            <span class="w-5 h-5 rounded-md bg-emerald-600 text-white flex items-center justify-center text-[10px] font-bold">2</span>
                            <span>Pilih Target Pengisian</span>
                        </h2>
                        <p class="text-[10.5px] text-slate-500 mt-0.5 ml-7">Tentukan batas pengisian daya untuk menghitung estimasi energi dan biaya.</p>
                    </div>

                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
                        <label class="cursor-pointer">
                            <input type="radio" name="target_type" value="full" class="peer sr-only" checked>
                            <div class="p-2.5 rounded-xl border border-slate-200 hover:border-emerald-300 peer-checked:border-emerald-600 peer-checked:bg-emerald-50/80 peer-checked:ring-1 peer-checked:ring-emerald-600 text-center transition">
                                <i class="fa-solid fa-battery-full text-emerald-600 text-xs mb-1"></i>
                                <p class="text-[11px] font-extrabold text-slate-800">Isi Penuh</p>
                                <p class="text-[9.5px] text-slate-500">Target 100%</p>
                            </div>
                        </label>

                        <label class="cursor-pointer">
                            <input type="radio" name="target_type" value="percent" class="peer sr-only">
                            <div class="p-2.5 rounded-xl border border-slate-200 hover:border-emerald-300 peer-checked:border-emerald-600 peer-checked:bg-emerald-50/80 peer-checked:ring-1 peer-checked:ring-emerald-600 text-center transition">
                                <i class="fa-solid fa-percent text-emerald-600 text-xs mb-1"></i>
                                <p class="text-[11px] font-extrabold text-slate-800">Target %</p>
                                <p class="text-[9.5px] text-slate-500">Persentase</p>
                            </div>
                        </label>

                        <label class="cursor-pointer">
                            <input type="radio" name="target_type" value="kwh" class="peer sr-only">
                            <div class="p-2.5 rounded-xl border border-slate-200 hover:border-emerald-300 peer-checked:border-emerald-600 peer-checked:bg-emerald-50/80 peer-checked:ring-1 peer-checked:ring-emerald-600 text-center transition">
                                <i class="fa-solid fa-bolt text-emerald-600 text-xs mb-1"></i>
                                <p class="text-[11px] font-extrabold text-slate-800">Target kWh</p>
                                <p class="text-[9.5px] text-slate-500">Energi Listrik</p>
                            </div>
                        </label>

                        <label class="cursor-pointer">
                            <input type="radio" name="target_type" value="nominal" class="peer sr-only">
                            <div class="p-2.5 rounded-xl border border-slate-200 hover:border-emerald-300 peer-checked:border-emerald-600 peer-checked:bg-emerald-50/80 peer-checked:ring-1 peer-checked:ring-emerald-600 text-center transition">
                                <i class="fa-solid fa-rupiah-sign text-emerald-600 text-xs mb-1"></i>
                                <p class="text-[11px] font-extrabold text-slate-800">Nominal Rp</p>
                                <p class="text-[9.5px] text-slate-500">Batas Biaya</p>
                            </div>
                        </label>
                    </div>

                    <div id="targetValueWrapper" class="hidden">
                        <label id="targetValueLabel" class="block text-[11px] font-bold text-slate-700 mb-1">Nilai Target</label>
                        <input type="number" name="target_value" id="targetValueInput" min="1" step="any" value="80"
                               class="w-full px-3 py-2 text-xs font-extrabold bg-slate-50 border border-slate-200 rounded-xl text-slate-900 focus:bg-white focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 focus:outline-none transition">
                    </div>

                    <div class="p-3 rounded-xl bg-slate-50 border border-slate-200/80 space-y-2 text-[11px]">
                        <div class="flex justify-between items-center">
                            <span class="text-slate-500 font-medium">Estimasi Energi Masuk</span>
                            <span class="font-extrabold text-slate-800 tabular-nums" id="estKwhText">0 kWh</span>
                        </div>
                        <div class="flex justify-between items-center">
                            <span class="text-slate-500 font-medium">Estimasi Total Biaya</span>
                            <span class="font-extrabold text-slate-900 tabular-nums" id="estCostText">Rp 0</span>
                        </div>
                        <div class="border-t border-slate-200 pt-2 flex justify-between items-center">
                            <span class="text-slate-700 font-bold flex items-center gap-1.5">
                                <i class="fa-solid fa-wallet text-emerald-600 text-[10.5px]"></i> Saldo Dompet EV Anda
                            </span>
                            <span class="text-xs font-extrabold text-emerald-700 tabular-nums">Rp {{ number_format($userBalance, 0, ',', '.') }}</span>
                        </div>
                    </div>

                    <div id="insufficientBalanceBox" class="hidden p-3 rounded-xl bg-amber-50 border border-amber-200 flex flex-col sm:flex-row sm:items-center justify-between gap-2.5">
                        <div class="text-[11px] text-amber-800">
                            <p class="font-extrabold"><i class="fa-solid fa-triangle-exclamation mr-1 text-amber-600"></i> Saldo Dompet Tidak Mencukupi</p>
                            <p class="mt-0.5 leading-snug">
                                Kekurangan saldo sebesar <strong id="shortfallText">Rp 0</strong>. Silakan top up saldo Anda terlebih dahulu atau kurangi target pengisian.
                            </p>
                        </div>
                        <a href="{{ $walletUrl }}" class="px-3 py-1.5 text-[10.5px] font-bold text-white bg-amber-600 hover:bg-amber-700 rounded-lg text-center shrink-0 shadow-2xs transition">
                            + Top Up Saldo
                        </a>
                    </div>

                    <button type="submit" id="startBtn"
                            class="w-full py-2.5 rounded-xl text-[11px] font-extrabold text-white bg-emerald-600 hover:bg-emerald-700 shadow-2xs transition flex items-center justify-center gap-1.5 cursor-pointer">
                        <i class="fa-solid fa-bolt"></i>
                        <span>Mulai Pengisian Daya</span>
                    </button>
                </form>
            @endif
        </div>

    </div>
</div>

@if($isPortCompatible)
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const userBalance = {{ (float) $userBalance }};
        const tarifPerKwh = {{ (float) $tarifPerKwh }};
        const initialBatt = {{ (int) $initialBattery }};
        const capacityKwh = {{ (float) $primaryVehicle['kapasitas'] }};

        const radios        = document.querySelectorAll('input[name="target_type"]');
        const valWrapper    = document.getElementById('targetValueWrapper');
        const valLabel      = document.getElementById('targetValueLabel');
        const valInput      = document.getElementById('targetValueInput');
        const estKwhText    = document.getElementById('estKwhText');
        const estCostText   = document.getElementById('estCostText');
        const estCostInput  = document.getElementById('estimasiBiayaInput');
        const alertBox      = document.getElementById('insufficientBalanceBox');
        const shortfallText = document.getElementById('shortfallText');
        const startBtn      = document.getElementById('startBtn');

        function formatRupiah(num) {
            return 'Rp ' + Math.round(num).toLocaleString('id-ID');
        }

        function recalculate() {
            const selected = document.querySelector('input[name="target_type"]:checked').value;
            let estKwh  = 0;
            let estCost = 0;

            if (selected === 'full') {
                valWrapper.classList.add('hidden');
                estKwh  = Math.max(0, ((100 - initialBatt) / 100) * capacityKwh);
                estCost = Math.round(estKwh * tarifPerKwh);
            } else if (selected === 'percent') {
                valWrapper.classList.remove('hidden');
                valLabel.textContent = 'Target Persentase Baterai (' + (initialBatt + 1) + '% - 100%)';
                const targetPct = Math.min(100, Math.max(initialBatt + 1, parseFloat(valInput.value) || 80));
                estKwh  = ((targetPct - initialBatt) / 100) * capacityKwh;
                estCost = Math.round(estKwh * tarifPerKwh);
            } else if (selected === 'kwh') {
                valWrapper.classList.remove('hidden');
                valLabel.textContent = 'Target Energi (kWh)';
                estKwh  = Math.max(1, parseFloat(valInput.value) || 10);
                estCost = Math.round(estKwh * tarifPerKwh);
            } else if (selected === 'nominal') {
                valWrapper.classList.remove('hidden');
                valLabel.textContent = 'Target Nominal Biaya (Rp)';
                estCost = Math.max(5000, parseFloat(valInput.value) || 25000);
                estKwh  = estCost / tarifPerKwh;
            }

            estKwhText.textContent   = estKwh.toFixed(1).replace('.', ',') + ' kWh';
            estCostText.textContent  = formatRupiah(estCost);
            estCostInput.value       = estCost;

            if (userBalance < estCost || userBalance <= 0) {
                const kurang = Math.max(0, estCost - userBalance);
                shortfallText.textContent = formatRupiah(kurang);
                alertBox.classList.remove('hidden');
                startBtn.disabled = true;
                startBtn.classList.remove('bg-emerald-600', 'hover:bg-emerald-700', 'cursor-pointer');
                startBtn.classList.add('bg-slate-200', 'text-slate-500', 'cursor-not-allowed');
                startBtn.innerHTML = '<i class="fa-solid fa-wallet"></i> <span>Saldo Tidak Mencukupi (Top Up Terlebih Dahulu)</span>';
            } else {
                alertBox.classList.add('hidden');
                startBtn.disabled = false;
                startBtn.classList.remove('bg-slate-200', 'text-slate-500', 'cursor-not-allowed');
                startBtn.classList.add('bg-emerald-600', 'hover:bg-emerald-700', 'cursor-pointer');
                startBtn.innerHTML = '<i class="fa-solid fa-bolt"></i> <span>Mulai Pengisian Daya</span>';
            }
        }

        radios.forEach(r => {
            r.addEventListener('change', function () {
                if (this.value === 'percent') valInput.value = 80;
                if (this.value === 'kwh') valInput.value = 15;
                if (this.value === 'nominal') valInput.value = 50000;
                recalculate();
            });
        });

        valInput.addEventListener('input', recalculate);
        recalculate();
    });
</script>
@endif
@endsection