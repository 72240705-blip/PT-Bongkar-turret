@extends('layouts.app')
@section('title', 'Sesi Pengisian Daya Berlangsung')

@section('content')
@php
    $bateraiAwal = (int) session('baterai_awal', 28);
    $kapasitasBaterai = (float) session('kapasitas_baterai', 60);
    $circumference = 376.99; // 2 * pi * 60
    $initialOffset = $circumference - (($bateraiAwal / 100) * $circumference);
@endphp

@push('styles')
<style>
    .tabular-nums {
        font-variant-numeric: tabular-nums;
    }

    #batteryRing {
        transition: stroke-dashoffset 180ms linear;
        will-change: stroke-dashoffset;
    }

    #progressBar {
        transition: width 180ms linear;
        will-change: width;
    }
</style>
@endpush

<div class="max-w-xl w-full mx-auto space-y-3 relative text-slate-900">

    <!-- ========================================== -->
    <!-- 1. MODAL SIMULASI COLOK CHARGER (LANGKAH AWAL) -->
    <!-- ========================================== -->
    <div id="modalPlug" class="fixed inset-0 z-50 bg-black/80 backdrop-blur-sm flex items-center justify-center p-4">
        <div class="bg-[#0d1424] rounded-2xl max-w-sm w-full overflow-hidden shadow-2xl border border-white/15 text-white">
            <div class="h-1 w-full bg-gradient-to-r from-emerald-400 via-teal-300 to-sky-400"></div>
            <div class="p-5 text-center space-y-3.5">
                <div class="w-12 h-12 mx-auto bg-emerald-500/15 border border-emerald-400/30 text-emerald-300 rounded-xl flex items-center justify-center text-lg">
                    <i class="fa-solid fa-plug"></i>
                </div>

                <div>
                    <span class="inline-block px-2 py-0.5 rounded-full bg-white/[0.06] border border-white/10 text-emerald-300 text-[9.5px] font-extrabold uppercase tracking-wider mb-1">
                        Langkah 1 &bull; Koneksi Fisik
                    </span>
                    <h3 class="text-sm font-extrabold text-white tracking-tight">Hubungkan Charger</h3>
                    <p class="text-[11px] text-slate-400 mt-0.5 leading-snug">
                        Silakan tancapkan nozzle charger stasiun ke port pengisian kendaraan listrik Anda.
                    </p>
                </div>

                <div class="p-3 bg-white/[0.04] rounded-xl border border-white/10 text-left text-[11px] space-y-2">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-slate-400 font-medium">Stasiun</span>
                        <span class="text-white font-bold text-right truncate">{{ $stasiunNama }}</span>
                    </div>
                    <div class="border-t border-white/10"></div>
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-slate-400 font-medium">Konektor</span>
                        <span class="px-2 py-0.5 rounded-md bg-emerald-500/15 border border-emerald-400/30 text-emerald-300 font-bold text-[10px]">{{ $tipeKonektor }}</span>
                    </div>
                </div>

                <button type="button" onclick="startPhysicalCharging()" class="w-full py-2.5 px-4 bg-gradient-to-r from-emerald-500 to-teal-500 hover:from-emerald-400 hover:to-teal-400 active:scale-[0.99] text-slate-950 text-[11px] font-extrabold rounded-xl shadow-md transition flex items-center justify-center gap-1.5 cursor-pointer">
                    <i class="fa-solid fa-bolt"></i>
                    <span>Saya Sudah Tancapkan Charger</span>
                </button>
            </div>
        </div>
    </div>

    <!-- ========================================== -->
    <!-- 2. TAMPILAN UTAMA LIVE CHARGING SESSION -->
    <!-- ========================================== -->
    <div class="bg-white rounded-2xl border border-slate-200/80 overflow-hidden shadow-sm">
        <div class="h-1 w-full bg-gradient-to-r from-emerald-500 via-teal-400 to-emerald-600"></div>

        <div class="p-4 space-y-3.5">
            <!-- Header Stasiun & Status Live -->
            <div class="flex flex-wrap items-center justify-between gap-2 pb-3 border-b border-slate-100">
                <div class="flex items-center gap-2.5 min-w-0">
                    <div class="w-9 h-9 rounded-xl bg-emerald-50 border border-emerald-200/80 text-emerald-600 flex items-center justify-center shrink-0">
                        <i class="fa-solid fa-charging-station text-xs"></i>
                    </div>
                    <div class="text-left min-w-0">
                        <p class="text-xs sm:text-sm font-extrabold text-slate-900 leading-snug truncate">{{ $stasiunNama }}</p>
                        <p class="text-[10.5px] text-slate-500 flex flex-wrap items-center gap-1.5 mt-0.5">
                            <span>Konektor <strong class="font-bold text-slate-700">{{ $tipeKonektor }}</strong></span>
                            <span>&bull;</span>
                            <span>Rp {{ number_format((float) $session->tarif_per_kwh_snapshot, 0, ',', '.') }}/kWh</span>
                        </p>
                    </div>
                </div>

                <span id="statusBadge" class="px-2.5 py-1 bg-amber-50 border border-amber-200 text-amber-700 text-[10.5px] font-semibold rounded-full flex items-center gap-1.5 shrink-0">
                    <span class="w-1.5 h-1.5 rounded-full bg-amber-500 animate-pulse"></span>
                    <span>Menunggu Koneksi Nozzle...</span>
                </span>
            </div>

            <!-- Circular SVG Battery Gauge -->
            <div class="flex flex-col items-center justify-center py-1">
                <div class="relative w-36 h-36 flex items-center justify-center">
                    <div class="absolute inset-3 rounded-full bg-emerald-500/10 blur-lg pointer-events-none"></div>
                    <svg class="w-36 h-36 -rotate-90 transform" viewBox="0 0 144 144">
                        <circle
                            cx="72"
                            cy="72"
                            r="60"
                            stroke="#E2E8F0"
                            stroke-width="9"
                            fill="transparent"
                        />
                        <circle
                            id="batteryRing"
                            cx="72"
                            cy="72"
                            r="60"
                            stroke="#10B981"
                            stroke-width="9"
                            stroke-linecap="round"
                            fill="transparent"
                            stroke-dasharray="{{ $circumference }}"
                            stroke-dashoffset="{{ $initialOffset }}"
                        />
                    </svg>

                    <div class="absolute inset-0 flex flex-col items-center justify-center text-center">
                        <div class="w-5 h-5 rounded-full bg-emerald-50 border border-emerald-200/70 text-emerald-600 flex items-center justify-center mb-0.5">
                            <i class="fa-solid fa-bolt text-[9px]"></i>
                        </div>
                        <h2 id="batteryPercent" class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight tabular-nums leading-none">
                            {{ $bateraiAwal }}%
                        </h2>
                        <p class="text-[9px] text-slate-400 font-extrabold uppercase tracking-wider mt-1">
                            Baterai Mobil
                        </p>
                    </div>
                </div>
            </div>

            <!-- Progress Bar & Target Pengisian -->
            <div class="bg-slate-50 border border-slate-200/80 rounded-xl p-3 space-y-2">
                <div class="flex items-center justify-between text-[11px]">
                    <span class="text-slate-500 font-medium">Awal: <strong class="text-slate-900 font-extrabold">{{ $bateraiAwal }}%</strong></span>
                    <span class="text-slate-500 font-medium">
                        Target:
                        <strong class="text-emerald-700 font-extrabold uppercase">
                            {{ $targetType === 'full' ? 'Isi Penuh (100%)' : $targetType . ' (' . number_format($targetVal ?? 0, 0, ',', '.') . ')' }}
                        </strong>
                    </span>
                </div>

                <div class="w-full bg-slate-200 h-2 rounded-full overflow-hidden">
                    <div id="progressBar" class="bg-gradient-to-r from-emerald-500 to-teal-500 h-full rounded-full" style="width: {{ $bateraiAwal }}%;"></div>
                </div>
            </div>
        </div>
    </div>

    <!-- ========================================== -->
    <!-- GRID INDIKATOR TELEMETRI REALTIME -->
    <!-- ========================================== -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
        <div class="bg-white px-3.5 py-2.5 rounded-xl border border-slate-200/80 shadow-2xs flex sm:flex-col items-center sm:items-start justify-between gap-1.5">
            <div class="flex items-center gap-2">
                <div class="w-7 h-7 rounded-lg bg-emerald-50 border border-emerald-200/60 text-emerald-600 flex items-center justify-center shrink-0">
                    <i class="fa-solid fa-bolt text-xs"></i>
                </div>
                <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Energi Terisi</p>
            </div>
            <p id="kwhValue" class="text-sm sm:text-base font-extrabold text-emerald-600 tabular-nums">0.00 kWh</p>
        </div>

        <div class="bg-white px-3.5 py-2.5 rounded-xl border border-slate-200/80 shadow-2xs flex sm:flex-col items-center sm:items-start justify-between gap-1.5">
            <div class="flex items-center gap-2">
                <div class="w-7 h-7 rounded-lg bg-sky-50 border border-sky-200/60 text-sky-600 flex items-center justify-center shrink-0">
                    <i class="fa-regular fa-clock text-xs"></i>
                </div>
                <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Durasi</p>
            </div>
            <p id="timerValue" class="text-sm sm:text-base font-extrabold text-slate-900 tabular-nums">00:00</p>
        </div>

        <div class="bg-white px-3.5 py-2.5 rounded-xl border border-slate-200/80 shadow-2xs flex sm:flex-col items-center sm:items-start justify-between gap-1.5">
            <div class="flex items-center gap-2">
                <div class="w-7 h-7 rounded-lg bg-amber-50 border border-amber-200/60 text-amber-600 flex items-center justify-center shrink-0">
                    <i class="fa-solid fa-wallet text-xs"></i>
                </div>
                <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Estimasi Biaya</p>
            </div>
            <p id="costValue" class="text-sm sm:text-base font-extrabold text-slate-900 tabular-nums">Rp 0</p>
        </div>
    </div>

    <!-- ========================================== -->
    <!-- TOMBOL HENTIKAN PENGISIAN DAYA -->
    <!-- ========================================== -->
    <form id="formStopCharging" action="{{ route('charging.stop', ['id' => $session->getKey()]) }}" method="POST">
        @csrf
        <input type="hidden" name="energi_kwh" id="inputKwh" value="0">
        <input type="hidden" name="total_biaya" id="inputBiaya" value="0">
        <input type="hidden" name="durasi_detik" id="inputDurasi" value="0">

        <button type="button" onclick="triggerUnplugModal()" class="w-full py-2.5 px-4 bg-white hover:bg-rose-50 text-rose-600 border border-rose-200 hover:border-rose-300 active:scale-[0.99] font-extrabold text-[11px] rounded-xl shadow-2xs transition flex justify-center items-center gap-2 cursor-pointer group">
            <span class="w-5 h-5 rounded-full bg-rose-100 group-hover:bg-rose-600 group-hover:text-white text-rose-600 flex items-center justify-center transition">
                <i class="fa-solid fa-stop text-[9px]"></i>
            </span>
            <span class="tracking-wide uppercase">Hentikan Pengisian Daya</span>
        </button>
    </form>

    <!-- ========================================== -->
    <!-- 3. MODAL SIMULASI COPOT CHARGER (LANGKAH AKHIR) -->
    <!-- ========================================== -->
    <div id="modalUnplug" class="hidden fixed inset-0 z-50 bg-black/80 backdrop-blur-sm flex items-center justify-center p-4">
        <div class="bg-[#0d1424] rounded-2xl max-w-sm w-full overflow-hidden shadow-2xl border border-white/15 text-white">
            <div class="h-1 w-full bg-gradient-to-r from-amber-400 via-emerald-400 to-teal-400"></div>
            <div class="p-5 text-center space-y-3.5">
                <div class="w-12 h-12 bg-emerald-500/15 border border-emerald-400/30 text-emerald-300 rounded-xl flex items-center justify-center mx-auto text-lg">
                    <i class="fa-solid fa-circle-check"></i>
                </div>

                <div>
                    <span class="inline-block px-2 py-0.5 rounded-full bg-emerald-500/15 text-emerald-300 border border-emerald-400/30 text-[9.5px] font-extrabold uppercase tracking-wider mb-1">
                        Sesi Selesai
                    </span>
                    <h3 class="text-sm font-extrabold text-white tracking-tight">Pengisian Selesai</h3>
                    <p class="text-[11px] text-slate-400 mt-0.5 leading-snug">
                        Silakan cabut nozzle charger dari mobil Anda dan kembalikan ke dudukan stasiun.
                    </p>
                </div>

                <div class="p-3 bg-white/[0.04] rounded-xl border border-white/10 text-left text-[11px] space-y-2">
                    <div class="flex items-center justify-between">
                        <span class="text-slate-400 font-medium">Total Energi</span>
                        <span id="finalKwh" class="text-emerald-300 font-extrabold tabular-nums">0 kWh</span>
                    </div>
                    <div class="border-t border-white/10"></div>
                    <div class="flex items-center justify-between">
                        <span class="text-slate-400 font-medium">Total Biaya</span>
                        <span id="finalCost" class="text-white font-extrabold tabular-nums">Rp 0</span>
                    </div>
                </div>

                <button type="button" id="btnFinalStop" onclick="submitFinalStop()" class="w-full py-2.5 px-4 bg-gradient-to-r from-emerald-500 to-teal-500 hover:from-emerald-400 hover:to-teal-400 active:scale-[0.99] text-slate-950 text-[11px] font-extrabold rounded-xl shadow-md transition flex items-center justify-center gap-1.5 cursor-pointer">
                    <i class="fa-solid fa-circle-check"></i>
                    <span>Saya Sudah Cabut &amp; Selesai</span>
                </button>
            </div>
        </div>
    </div>

</div>

<!-- SCRIPT SIMULASI REALTIME HALUS (requestAnimationFrame + EASE-IN-OUT, DURASI 10 DETIK) -->
<script>
    const tarifPerKwh  = {{ (float) $session->tarif_per_kwh_snapshot }};
    const targetType   = '{{ $targetType }}';
    const targetVal    = {{ (float) ($targetVal ?? 0) }};
    const startBattery = {{ $bateraiAwal }};
    const capacityKwh  = {{ $kapasitasBaterai > 0 ? $kapasitasBaterai : 60 }};
    const MAX_SECONDS  = 10;
    const RING_CIRCUMFERENCE = {{ $circumference }};

    let goalKwh = 0;
    let goalBattery = 100;
    let goalCost = 0;

    if (targetType === 'full') {
        goalBattery = 100;
        goalKwh = Math.max(0.5, ((100 - startBattery) / 100) * capacityKwh);
        goalCost = Math.round(goalKwh * tarifPerKwh);
    } else if (targetType === 'percent') {
        goalBattery = Math.min(100, Math.max(startBattery + 1, targetVal || 80));
        goalKwh = Math.max(0.5, ((goalBattery - startBattery) / 100) * capacityKwh);
        goalCost = Math.round(goalKwh * tarifPerKwh);
    } else if (targetType === 'kwh') {
        goalKwh = Math.max(0.1, targetVal || 10);
        goalBattery = Math.min(100, Math.round(startBattery + (goalKwh / capacityKwh) * 100));
        goalCost = Math.round(goalKwh * tarifPerKwh);
    } else if (targetType === 'nominal') {
        goalCost = Math.max(1000, targetVal || 10000);
        goalKwh = goalCost / tarifPerKwh;
        goalBattery = Math.min(100, Math.round(startBattery + (goalKwh / capacityKwh) * 100));
    } else {
        goalBattery = 100;
        goalKwh = Math.max(0.5, ((100 - startBattery) / 100) * capacityKwh);
        goalCost = Math.round(goalKwh * tarifPerKwh);
    }

    let rafId         = null;
    let startTimeMs   = null;
    let elapsedSec    = 0;
    let kwh           = 0.00;
    let batteryFloat  = startBattery;
    let currentCost   = 0;
    let isFinished    = false;

    function easeInOutQuad(t) {
        return t < 0.5 ? 2 * t * t : 1 - Math.pow(-2 * t + 2, 2) / 2;
    }

    function updateBatteryRing(percent) {
        const ring = document.getElementById('batteryRing');
        if (!ring) return;
        const clamped = Math.min(100, Math.max(0, percent));
        const offset = RING_CIRCUMFERENCE - ((clamped / 100) * RING_CIRCUMFERENCE);
        ring.style.strokeDashoffset = offset.toFixed(2);
    }

    function syncHiddenInputs(sec, energyKwh, costRp) {
        document.getElementById('inputDurasi').value = Math.max(0, Math.floor(sec));
        document.getElementById('inputKwh').value = Number(energyKwh).toFixed(4);
        document.getElementById('inputBiaya').value = Math.round(costRp);
    }

    function renderFrame(nowMs) {
        if (isFinished) return;

        if (!startTimeMs) {
            startTimeMs = nowMs;
        }

        const elapsedMs = Math.max(0, nowMs - startTimeMs);
        elapsedSec = Math.min(MAX_SECONDS, elapsedMs / 1000);

        const linearProgress = Math.min(1, elapsedSec / MAX_SECONDS);
        const smoothProgress = easeInOutQuad(linearProgress);

        kwh = goalKwh * smoothProgress;
        batteryFloat = startBattery + ((goalBattery - startBattery) * smoothProgress);
        currentCost = (linearProgress >= 1) ? goalCost : Math.round(goalCost * smoothProgress);

        const displayedBattery = (linearProgress >= 1)
            ? Math.min(100, Math.round(goalBattery))
            : Math.min(100, Math.floor(batteryFloat * 10) / 10);

        const ringPercent = startBattery + ((Math.min(100, goalBattery) - startBattery) * smoothProgress);
        updateBatteryRing(ringPercent);
        document.getElementById('progressBar').style.width = ringPercent.toFixed(2) + '%';

        document.getElementById('batteryPercent').innerText =
            (linearProgress >= 1 || Number.isInteger(displayedBattery))
                ? Math.round(displayedBattery) + '%'
                : displayedBattery.toFixed(1).replace('.', ',') + '%';

        document.getElementById('kwhValue').innerText = kwh.toFixed(2) + ' kWh';
        document.getElementById('costValue').innerText = 'Rp ' + currentCost.toLocaleString('id-ID');

        const wholeSec = Math.floor(elapsedSec);
        const m = String(Math.floor(wholeSec / 60)).padStart(2, '0');
        const s = String(wholeSec % 60).padStart(2, '0');
        document.getElementById('timerValue').innerText = `${m}:${s}`;

        syncHiddenInputs(elapsedSec, kwh, currentCost);

        if (linearProgress >= 1) {
            triggerUnplugModal(true);
            return;
        }

        rafId = requestAnimationFrame(renderFrame);
    }

    function startPhysicalCharging() {
        document.getElementById('modalPlug').classList.add('hidden');

        const badge = document.getElementById('statusBadge');
        badge.className = "px-2.5 py-1 bg-emerald-50 border border-emerald-200 text-emerald-700 text-[10.5px] font-semibold rounded-full flex items-center gap-1.5";
        badge.innerHTML = '<span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span> <span>Live Charging</span>';

        isFinished = false;
        startTimeMs = null;
        if (rafId) cancelAnimationFrame(rafId);
        rafId = requestAnimationFrame(renderFrame);
    }

    function triggerUnplugModal(isAutoCompleted = false) {
        if (isFinished && !isAutoCompleted) return;
        isFinished = true;
        if (rafId) {
            cancelAnimationFrame(rafId);
            rafId = null;
        }

        if (isAutoCompleted) {
            kwh = goalKwh;
            currentCost = goalCost;
            elapsedSec = MAX_SECONDS;
            updateBatteryRing(Math.min(100, goalBattery));
            document.getElementById('progressBar').style.width = Math.min(100, goalBattery).toFixed(2) + '%';
            document.getElementById('batteryPercent').innerText = Math.min(100, Math.round(goalBattery)) + '%';
            document.getElementById('kwhValue').innerText = kwh.toFixed(2) + ' kWh';
            document.getElementById('costValue').innerText = 'Rp ' + currentCost.toLocaleString('id-ID');
        }

        syncHiddenInputs(elapsedSec, kwh, currentCost);
        document.getElementById('finalKwh').innerText = kwh.toFixed(2) + ' kWh';
        document.getElementById('finalCost').innerText = 'Rp ' + currentCost.toLocaleString('id-ID');

        document.getElementById('modalUnplug').classList.remove('hidden');
    }

    function submitFinalStop() {
        syncHiddenInputs(Math.max(1, elapsedSec), kwh, currentCost);

        const btn = document.getElementById('btnFinalStop');
        if (btn) {
            btn.disabled = true;
            btn.classList.add('opacity-80', 'cursor-not-allowed');
            btn.innerHTML = '<i class="fa-solid fa-circle-notch fa-spin"></i> <span>Menyimpan Transaksi...</span>';
        }
        document.getElementById('formStopCharging').submit();
    }
</script>
@endsection