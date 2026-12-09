@extends('layouts.app')
@section('title', 'Nota Transaksi Pengisian Daya')

@section('content')
@php
    $tarifKwh     = (float) ($session->tarif_per_kwh_snapshot ?: 2467);
    $totalBiaya   = (float) ($session->total_biaya ?: ($session->estimasi_biaya ?? 0));
    $totalKwh     = (float) ($session->kwh_terisi ?: ($session->energi_kwh ?? 0));

    if ($totalKwh <= 0 && $totalBiaya > 0 && $tarifKwh > 0) {
        $totalKwh = round($totalBiaya / $tarifKwh, 2);
    }

    $estimasiAwal = (float) ($session->estimasi_biaya ?? 0);

    $kendaraanNama = $session->kendaraan_nama ?? session('kendaraan_nama', 'Kendaraan Listrik');
    $kendaraanPlat = $session->kendaraan_plat ?? session('kendaraan_plat', '-');
    $targetType    = $session->target_type ?? session('target_type', 'full');
    $targetVal     = (float) ($session->target_val ?? session('target_val', 0));

    $targetLabel = match ($targetType) {
        'percent' => 'Target Persentase (' . number_format($targetVal, 0) . '%)',
        'kwh'     => 'Target Energi (' . number_format($targetVal, 1, ',', '.') . ' kWh)',
        'nominal' => 'Batas Nominal (Rp ' . number_format($targetVal, 0, ',', '.') . ')',
        default   => 'Isi Penuh (100%)',
    };

    $bateraiAwal  = $session->baterai_awal ?? session('baterai_awal');
    $bateraiAkhir = $session->baterai_akhir;

    $isFromHistory = $fromHistory ?? (
        request()->query('from') === 'history' ||
        str_contains(strtolower(url()->previous()), 'riwayat') ||
        str_contains(strtolower(url()->previous()), 'history')
    );

    $backHistoryUrl = $historyUrl ?? (
        \Illuminate\Support\Facades\Route::has('pengemudi.history')
            ? route('pengemudi.history')
            : (\Illuminate\Support\Facades\Route::has('driver.history')
                ? route('driver.history')
                : (\Illuminate\Support\Facades\Route::has('pengemudi.riwayat')
                    ? route('pengemudi.riwayat')
                    : url('/pengemudi/riwayat')))
    );
@endphp

@push('styles')
<style>
    @media print {
        @page {
            size: A4 portrait;
            margin: 12mm;
        }

        html, body {
            background: #ffffff !important;
            margin: 0 !important;
            padding: 0 !important;
            height: auto !important;
            overflow: visible !important;
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }

        body *:not(:has(#printable-receipt)):not(#printable-receipt):not(#printable-receipt *) {
            display: none !important;
        }

        body *:has(#printable-receipt) {
            display: block !important;
            width: 100% !important;
            max-width: 100% !important;
            height: auto !important;
            overflow: visible !important;
            margin: 0 !important;
            padding: 0 !important;
            border: none !important;
            box-shadow: none !important;
            background: transparent !important;
        }

        #printable-receipt {
            width: 100% !important;
            max-width: 480px !important;
            margin: 0 auto !important;
            border: 1.5px solid #cbd5e1 !important;
            border-radius: 14px !important;
            box-shadow: none !important;
            break-inside: avoid !important;
            page-break-inside: avoid !important;
        }

        #printable-receipt .receipt-body {
            padding: 18px 20px !important;
        }

        #printable-receipt .no-print {
            display: none !important;
        }

        #printable-receipt .print-only-brand {
            display: flex !important;
        }
    }
</style>
@endpush

<div class="max-w-md w-full mx-auto text-slate-900">

    <div id="printable-receipt" class="bg-white rounded-xl shadow-2xs border border-slate-200/80 overflow-hidden">
        <!-- Strip Aksen Atas -->
        <div class="h-1 w-full bg-gradient-to-r from-emerald-500 via-teal-400 to-emerald-600"></div>

        <div class="receipt-body p-3 space-y-2">
            <!-- Kop Resmi Khusus Mode Cetak PDF/Printer -->
            <div class="print-only-brand hidden items-center justify-between pb-2 border-b border-slate-200">
                <div class="flex items-center gap-2">
                    <span class="w-6 h-6 rounded-md bg-emerald-600 text-white flex items-center justify-center text-[10px] font-bold">
                        <i class="fa-solid fa-bolt"></i>
                    </span>
                    <div>
                        <p class="text-[11px] font-extrabold text-slate-900 leading-none">EVChargeHub</p>
                        <p class="text-[9px] text-slate-500 mt-0.5">Bukti Transaksi Resmi SPKLU</p>
                    </div>
                </div>
                <span class="text-[10px] font-mono font-bold text-slate-500">
                    #CHG-{{ str_pad((string) $session->id_session, 3, '0', STR_PAD_LEFT) }}
                </span>
            </div>

            <!-- Header Struk -->
            <div class="text-center pb-2 border-b border-dashed border-slate-200">
                <div class="w-7 h-7 rounded-lg bg-emerald-50 border border-emerald-200/80 text-emerald-600 flex items-center justify-center text-xs mx-auto mb-1">
                    <i class="fa-solid fa-circle-check"></i>
                </div>
                <span class="inline-block px-2 py-0.5 bg-emerald-50 text-emerald-700 border border-emerald-200 text-[9px] font-extrabold rounded-full uppercase tracking-wider">
                    Pengisian Selesai
                </span>
                <p class="text-[11px] text-slate-600 mt-1 font-bold leading-tight">{{ $stasiunNama }}</p>
                <h2 class="text-xl font-extrabold text-slate-900 mt-0.5 tracking-tight tabular-nums leading-tight">
                    Rp {{ number_format($totalBiaya, 0, ',', '.') }}
                </h2>
                <p class="text-[9.5px] text-slate-400">Total Pembayaran Realisasi</p>
            </div>

            <!-- Bagian 1: Rincian Invoice Awal (Pilihan Pengemudi) -->
            <div class="p-2 rounded-lg bg-slate-50 border border-slate-200/70 space-y-1 text-[10px]">
                <p class="text-[8.5px] font-extrabold text-slate-400 uppercase tracking-wider">
                    Rincian Pesanan / Invoice Awal
                </p>

                <div class="flex justify-between items-center gap-2">
                    <span class="text-slate-500 font-medium">Kendaraan</span>
                    <span class="font-extrabold text-slate-800 text-right truncate">
                        {{ $kendaraanNama }}
                        @if($kendaraanPlat && $kendaraanPlat !== '-')
                            <span class="ml-1 px-1.5 py-0.2 rounded bg-slate-900 text-white font-mono text-[8.5px] font-bold">{{ $kendaraanPlat }}</span>
                        @endif
                    </span>
                </div>

                <div class="flex justify-between items-center gap-2">
                    <span class="text-slate-500 font-medium">Target Pengisian</span>
                    <span class="font-bold text-emerald-700 text-right">{{ $targetLabel }}</span>
                </div>

                @if($estimasiAwal > 0)
                    <div class="flex justify-between items-center gap-2">
                        <span class="text-slate-500 font-medium">Estimasi Biaya Awal</span>
                        <span class="font-bold text-slate-700 tabular-nums">Rp {{ number_format($estimasiAwal, 0, ',', '.') }}</span>
                    </div>
                @endif
            </div>

            <!-- Bagian 2: Realisasi Pengisian & Pembayaran -->
            <div class="space-y-1 text-[10px]">
                <p class="text-[8.5px] font-extrabold text-slate-400 uppercase tracking-wider">
                    Detail Realisasi Sesi
                </p>

                <div class="flex justify-between items-center">
                    <span class="text-slate-400 font-medium">ID Transaksi</span>
                    <span class="font-mono font-bold text-slate-700">#CHG-{{ str_pad((string) $session->id_session, 3, '0', STR_PAD_LEFT) }}</span>
                </div>

                <div class="flex justify-between items-center">
                    <span class="text-slate-400 font-medium">Tipe Konektor</span>
                    <span class="font-bold text-slate-700">{{ $tipeKonektor }}</span>
                </div>

                @if($bateraiAwal !== null && $bateraiAkhir !== null)
                    <div class="flex justify-between items-center">
                        <span class="text-slate-400 font-medium">Status Baterai</span>
                        <span class="font-bold text-slate-700 tabular-nums">{{ $bateraiAwal }}% &rarr; <span class="text-emerald-600 font-extrabold">{{ $bateraiAkhir }}%</span></span>
                    </div>
                @endif

                <div class="flex justify-between items-center">
                    <span class="text-slate-400 font-medium">Total Energi Terisi</span>
                    <span class="font-extrabold text-emerald-600 tabular-nums">{{ number_format($totalKwh, 2, ',', '.') }} kWh</span>
                </div>

                <div class="flex justify-between items-center">
                    <span class="text-slate-400 font-medium">Tarif Listrik</span>
                    <span class="font-bold text-slate-700 tabular-nums">Rp {{ number_format($tarifKwh, 0, ',', '.') }}/kWh</span>
                </div>

                <div class="flex justify-between items-center">
                    <span class="text-slate-400 font-medium">Waktu Selesai</span>
                    <span class="font-semibold text-slate-700">
                        {{ $session->waktu_selesai ? \Carbon\Carbon::parse($session->waktu_selesai)->format('d M Y, H:i') . ' WIB' : '-' }}
                    </span>
                </div>

                <div class="flex justify-between items-center pt-1.5 border-t border-slate-100">
                    <span class="text-slate-400 font-medium">Metode Pembayaran</span>
                    <span class="font-bold text-emerald-700 bg-emerald-50 px-2 py-0.2 rounded border border-emerald-200/80 text-[9px]">
                        {{ $session->metode_pembayaran ?? 'Dompet EV' }}
                    </span>
                </div>

                <div class="flex justify-between items-center">
                    <span class="text-slate-400 font-medium">Sisa Saldo Dompet</span>
                    <span class="font-extrabold text-slate-900 tabular-nums">Rp {{ number_format($wallet->balance ?? 0, 0, ',', '.') }}</span>
                </div>
            </div>

            <!-- Action Buttons (Otomatis Tersembunyi Saat Cetak) -->
            <div class="no-print pt-2 border-t border-dashed border-slate-200 grid grid-cols-2 gap-1.5">
                <button type="button" onclick="window.print()" class="w-full py-1.5 px-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-[10px] rounded-lg transition flex justify-center items-center gap-1 cursor-pointer">
                    <i class="fa-solid fa-print text-[9.5px]"></i> Cetak Struk
                </button>

                @if($isFromHistory)
                    <a href="{{ $backHistoryUrl }}" class="w-full py-1.5 px-2.5 bg-emerald-600 hover:bg-emerald-700 text-white font-extrabold text-[10px] rounded-lg shadow-2xs transition flex justify-center items-center gap-1">
                        <i class="fa-solid fa-arrow-left text-[9.5px]"></i> Kembali ke Riwayat
                    </a>
                @else
                    <a href="{{ route('dashboard') }}" class="w-full py-1.5 px-2.5 bg-emerald-600 hover:bg-emerald-700 text-white font-extrabold text-[10px] rounded-lg shadow-2xs transition flex justify-center items-center gap-1">
                        <i class="fa-solid fa-house text-[9.5px]"></i> Kembali ke Beranda
                    </a>
                @endif
            </div>
        </div>
    </div>

</div>
@endsection