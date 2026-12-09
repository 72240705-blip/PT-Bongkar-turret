@extends('layouts.app')
@section('title', 'Dompet Saya')

@section('content')
<div class="space-y-3 text-slate-900 w-full">

    @if(session('success'))
        <div class="px-3.5 py-2 text-xs font-bold text-emerald-800 bg-emerald-50 border border-emerald-200 rounded-xl flex justify-between items-center shadow-2xs">
            <span class="flex items-center gap-2">
                <svg class="w-4 h-4 text-emerald-600 shrink-0" viewBox="0 0 20 20" fill="currentColor">
                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.857-9.809a.75.75 0 00-1.214-.882l-3.483 4.79-1.88-1.88a.75.75 0 10-1.06 1.061l2.5 2.5a.75.75 0 001.137-.089l4-5.5z" clip-rule="evenodd" />
                </svg>
                {{ session('success') }}
            </span>
            <button type="button" onclick="this.parentElement.remove()" class="text-emerald-600 hover:text-emerald-800 font-bold text-base leading-none cursor-pointer">&times;</button>
        </div>
    @endif

    @if($errors->any())
        <div class="px-3.5 py-2.5 text-xs font-semibold text-rose-800 bg-rose-50 border border-rose-200 rounded-xl">
            <ul class="list-disc pl-4 space-y-0.5">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- Virtual EV Wallet Card -->
    <div class="relative overflow-hidden bg-gradient-to-br from-slate-900 via-emerald-950 to-teal-900 rounded-2xl p-4 sm:p-5 text-white shadow-sm border border-emerald-500/20">
        <div class="absolute -right-10 -bottom-10 w-44 h-44 rounded-full bg-emerald-400/15 blur-2xl pointer-events-none"></div>
        <div class="relative flex flex-col sm:flex-row justify-between sm:items-center gap-4">
            <div class="min-w-0">
                <div class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-white/10 border border-white/15 text-[9.5px] font-bold uppercase tracking-wider text-emerald-300">
                    <svg class="w-3 h-3 text-emerald-300 shrink-0" viewBox="0 0 20 20" fill="currentColor">
                        <path fill-rule="evenodd" d="M10 1a4.5 4.5 0 00-4.5 4.5V9H5a2 2 0 00-2 2v6a2 2 0 002 2h10a2 2 0 002-2v-6a2 2 0 00-2-2h-.5V5.5A4.5 4.5 0 0010 1zm3 8V5.5a3 3 0 10-6 0V9h6z" clip-rule="evenodd" />
                    </svg>
                    <span>EVChargeHub Pay</span>
                </div>
                <p class="text-[11px] text-slate-300 font-medium mt-2">Saldo Aktif Tersedia</p>
                <h1 class="text-2xl sm:text-3xl font-extrabold mt-0.5 tracking-tight text-white">
                    Rp {{ number_format($wallet->balance, 0, ',', '.') }}
                </h1>
                <p class="text-[10.5px] text-slate-400 mt-1">
                    Dapat digunakan langsung di seluruh jaringan SPKLU EVChargeHub.
                </p>
            </div>

            <div class="flex flex-row sm:flex-col items-center sm:items-end gap-2 shrink-0">
                <a href="{{ route('dompet.topup') }}" class="flex-1 sm:flex-initial w-full sm:w-40 bg-emerald-500 hover:bg-emerald-400 text-slate-950 font-extrabold text-xs px-4 py-2 rounded-xl shadow-2xs transition flex items-center justify-center gap-1.5">
                    <svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 20 20" fill="currentColor">
                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm.75-11.25a.75.75 0 00-1.5 0v2.5h-2.5a.75.75 0 000 1.5h2.5v2.5a.75.75 0 001.5 0v-2.5h2.5a.75.75 0 000-1.5h-2.5v-2.5z" clip-rule="evenodd" />
                    </svg>
                    <span>Top Up Saldo</span>
                </a>
                <a href="{{ route('dashboard') }}" class="flex-1 sm:flex-initial w-full sm:w-40 bg-white/10 hover:bg-white/20 text-white font-bold text-xs px-4 py-2 rounded-xl border border-white/15 transition flex items-center justify-center gap-1.5">
                    <svg class="w-3.5 h-3.5 text-amber-300 shrink-0" viewBox="0 0 20 20" fill="currentColor">
                        <path d="M11.983 1.907a.75.75 0 00-1.292-.657l-8.5 9.5A.75.75 0 002.75 12h6.572l-1.305 6.093a.75.75 0 001.292.657l8.5-9.5A.75.75 0 0017.25 8h-6.572l1.305-6.093z" />
                    </svg>
                    <span>Mulai Charging</span>
                </a>
            </div>
        </div>
    </div>

    <!-- Riwayat Mutasi Saldo -->
    <div class="bg-white rounded-2xl border border-slate-200/90 p-4 shadow-2xs">
        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center border-b border-slate-100 pb-3 mb-3 gap-2.5">
            <div class="leading-tight">
                <h2 class="font-extrabold text-slate-900 text-xs sm:text-sm">Riwayat Mutasi Saldo</h2>
                <p class="text-[11px] text-slate-500 mt-0.5">Klik baris transaksi untuk melihat rincian bukti pembayaran digital.</p>
            </div>

            <!-- Tab Filter -->
            <div class="flex space-x-1 bg-slate-100 p-1 rounded-xl text-[11px] font-bold shrink-0">
                <a href="{{ route('dompet.index') }}"
                   class="px-2.5 py-1 rounded-lg transition {{ !request('type') ? 'bg-white text-slate-900 shadow-2xs' : 'text-slate-500 hover:text-slate-800' }}">
                   Semua
                </a>
                <a href="{{ route('dompet.index', ['type' => 'credit']) }}"
                   class="px-2.5 py-1 rounded-lg transition {{ request('type') == 'credit' ? 'bg-white text-emerald-600 shadow-2xs' : 'text-slate-500 hover:text-slate-800' }}">
                   Pemasukan (+)
                </a>
                <a href="{{ route('dompet.index', ['type' => 'debit']) }}"
                   class="px-2.5 py-1 rounded-lg transition {{ request('type') == 'debit' ? 'bg-white text-rose-600 shadow-2xs' : 'text-slate-500 hover:text-slate-800' }}">
                   Pengeluaran (-)
                </a>
            </div>
        </div>

        <!-- List Transaksi -->
        <div class="divide-y divide-slate-100">
            @forelse($transactions as $trx)
                @php
                    $isCredit = $trx->transaction_type === 'credit';
                    $isTopup  = $isCredit || str_contains(strtolower($trx->description ?? ''), 'top up');
                    $methodLabel = strtoupper(str_replace('_', ' ', $trx->payment_method ?? ($isTopup ? 'E-Wallet / VA' : 'EVChargeHub Pay')));
                    $trxData = [
                        'id' => $trx->id,
                        'type' => $trx->transaction_type,
                        'is_topup' => $isTopup,
                        'amount' => number_format($trx->amount, 0, ',', '.'),
                        'ref' => $trx->reference_number,
                        'method' => $methodLabel,
                        'desc' => $trx->description,
                        'date' => $trx->created_at->format('d M Y, H:i') . ' WIB',
                    ];
                @endphp

                <div onclick="showDetail({{ json_encode($trxData) }})"
                     class="py-2.5 px-2.5 rounded-xl flex justify-between items-center gap-3 hover:bg-slate-50 cursor-pointer transition group">

                    <div class="flex items-center gap-3 min-w-0">
                        @if($isTopup)
                            <div class="w-9 h-9 rounded-xl flex items-center justify-center shrink-0 bg-emerald-50 text-emerald-600 border border-emerald-200/80" title="Top Up Saldo">
                                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M19 7V4a1 1 0 0 0-1-1H5a2 2 0 0 0 0 4h15a1 1 0 0 1 1 1v4h-3a2 2 0 0 0 0 4h3a1 1 0 0 0 1-1v-2a1 1 0 0 0-1-1" />
                                    <path d="M3 5v14a2 2 0 0 0 2 2h15a1 1 0 0 0 1-1v-4" />
                                </svg>
                            </div>
                        @else
                            <div class="w-9 h-9 rounded-xl flex items-center justify-center shrink-0 bg-rose-50 text-rose-600 border border-rose-200/80" title="Transaksi Pengisian Daya">
                                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M13 2 3 14h9l-1 8 10-12h-9l1-8z" />
                                </svg>
                            </div>
                        @endif

                        <div class="min-w-0 leading-tight">
                            <div class="flex items-center gap-1.5 flex-wrap">
                                <p class="font-bold text-slate-800 text-xs group-hover:text-emerald-700 transition truncate">{{ $trx->description }}</p>
                                @if($isTopup)
                                    <span class="px-1.5 py-0.5 rounded text-[9px] font-extrabold bg-emerald-50 text-emerald-700 border border-emerald-200/80 shrink-0">
                                        TOP UP
                                    </span>
                                @else
                                    <span class="px-1.5 py-0.5 rounded text-[9px] font-extrabold bg-rose-50 text-rose-700 border border-rose-200/80 shrink-0">
                                        CHARGING
                                    </span>
                                @endif
                            </div>
                            <p class="text-[10.5px] text-slate-400 mt-0.5 truncate">
                                {{ $trx->created_at->format('d M Y, H:i') }} WIB &bull; <span class="text-slate-600 font-semibold">{{ $methodLabel }}</span> &bull; Ref: <span class="font-mono text-slate-500">{{ $trx->reference_number }}</span>
                            </p>
                        </div>
                    </div>

                    <div class="text-right flex items-center gap-2.5 shrink-0">
                        <div>
                            @if($isCredit)
                                <span class="text-xs sm:text-sm font-extrabold text-emerald-600">+ Rp {{ number_format($trx->amount, 0, ',', '.') }}</span>
                            @else
                                <span class="text-xs sm:text-sm font-extrabold text-rose-600">- Rp {{ number_format($trx->amount, 0, ',', '.') }}</span>
                            @endif
                        </div>
                        <svg class="w-3.5 h-3.5 text-slate-300 group-hover:text-emerald-600 transition shrink-0" viewBox="0 0 20 20" fill="currentColor">
                            <path fill-rule="evenodd" d="M7.21 14.77a.75.75 0 01.02-1.06L11.168 10 7.23 6.29a.75.75 0 111.04-1.08l4.5 4.25a.75.75 0 010 1.08l-4.5 4.25a.75.75 0 01-1.06-.02z" clip-rule="evenodd" />
                        </svg>
                    </div>
                </div>
            @empty
                <div class="py-8 text-center text-slate-400 space-y-1.5">
                    <div class="w-11 h-11 rounded-xl bg-slate-100 text-slate-400 flex items-center justify-center mx-auto">
                        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M4 2v20l2-1 2 1 2-1 2 1 2-1 2 1 2-1 2 1V2l-2 1-2-1-2 1-2-1-2 1-2-1-2 1-2-1Z" />
                            <path d="M14 8H8" />
                            <path d="M16 12H8" />
                            <path d="M13 16H8" />
                        </svg>
                    </div>
                    <p class="text-xs font-bold text-slate-600">Belum Ada Riwayat Mutasi Saldo</p>
                    <p class="text-[11px] text-slate-400">Transaksi top up maupun pengisian daya akan tercatat otomatis di sini.</p>
                </div>
            @endforelse
        </div>
    </div>

</div>

<!-- MODAL DETAIL STRUK TRANSAKSI DIGITAL -->
<div id="detailModal" class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs z-50 flex items-center justify-center p-4 hidden">
    <div class="bg-white rounded-2xl max-w-sm w-full p-4 shadow-2xl relative border border-slate-200 text-slate-900">
        <button type="button" onclick="closeDetailModal()" class="absolute top-3.5 right-3.5 w-7 h-7 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-500 flex items-center justify-center transition cursor-pointer">
            <svg class="w-3.5 h-3.5" viewBox="0 0 20 20" fill="currentColor">
                <path d="M6.28 5.22a.75.75 0 00-1.06 1.06L8.94 10l-3.72 3.72a.75.75 0 101.06 1.06L10 11.06l3.72 3.72a.75.75 0 101.06-1.06L11.06 10l3.72-3.72a.75.75 0 00-1.06-1.06L10 8.94 6.28 5.22z" />
            </svg>
        </button>

        <div class="text-center pt-1 pb-3 border-b border-dashed border-slate-200">
            <div id="modalIconBg" class="w-11 h-11 rounded-xl flex items-center justify-center mx-auto mb-2"></div>
            <span id="modalStatusBadge" class="px-2.5 py-0.5 rounded-full text-[9.5px] font-extrabold uppercase tracking-wider">
                Transaksi Berhasil
            </span>
            <p id="modalTypeTitle" class="text-[11px] text-slate-400 mt-1.5 font-medium"></p>
            <h3 id="modalAmount" class="text-xl font-extrabold text-slate-800 mt-0.5"></h3>
        </div>

        <div class="py-3 space-y-2 text-xs">
            <div class="flex justify-between items-center">
                <span class="text-slate-400 font-medium">No. Referensi</span>
                <span id="modalRef" class="font-mono font-bold text-slate-700"></span>
            </div>
            <div class="flex justify-between items-center">
                <span class="text-slate-400 font-medium">Waktu Transaksi</span>
                <span id="modalDate" class="font-semibold text-slate-700"></span>
            </div>
            <div class="flex justify-between items-center">
                <span class="text-slate-400 font-medium">Metode Pembayaran</span>
                <span id="modalMethod" class="font-bold text-emerald-700 bg-emerald-50 px-2 py-0.5 rounded-md border border-emerald-200/70 text-[11px]"></span>
            </div>
            <div class="flex justify-between items-center gap-3">
                <span class="text-slate-400 font-medium shrink-0">Deskripsi</span>
                <span id="modalDesc" class="font-semibold text-slate-700 text-right"></span>
            </div>
        </div>

        <div class="pt-3 border-t border-dashed border-slate-200 text-center">
            <p class="text-[10px] text-slate-400 italic mb-3">EVChargeHub — Bukti Transaksi Sah Sistem</p>
            <button type="button" onclick="closeDetailModal()" class="w-full py-2 bg-slate-900 hover:bg-slate-800 text-white font-bold rounded-xl text-xs transition cursor-pointer">
                Tutup Bukti Transaksi
            </button>
        </div>
    </div>
</div>

<script>
    const walletSvgIcon = `
        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M19 7V4a1 1 0 0 0-1-1H5a2 2 0 0 0 0 4h15a1 1 0 0 1 1 1v4h-3a2 2 0 0 0 0 4h3a1 1 0 0 0 1-1v-2a1 1 0 0 0-1-1" />
            <path d="M3 5v14a2 2 0 0 0 2 2h15a1 1 0 0 0 1-1v-4" />
        </svg>
    `;

    const boltSvgIcon = `
        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M13 2 3 14h9l-1 8 10-12h-9l1-8z" />
        </svg>
    `;

    function showDetail(trx) {
        const isCredit = trx.type === 'credit';
        const isTopup = Boolean(trx.is_topup || isCredit);

        const iconBg = document.getElementById('modalIconBg');
        const statusBadge = document.getElementById('modalStatusBadge');
        const amount = document.getElementById('modalAmount');

        iconBg.innerHTML = isTopup ? walletSvgIcon : boltSvgIcon;

        if (isCredit) {
            iconBg.className = 'w-11 h-11 rounded-xl flex items-center justify-center mx-auto mb-2 bg-emerald-100 text-emerald-600';
            statusBadge.className = 'px-2.5 py-0.5 rounded-full text-[9.5px] font-extrabold uppercase tracking-wider bg-emerald-50 text-emerald-700 border border-emerald-200';
            amount.innerText = '+ Rp ' + trx.amount;
            amount.className = 'text-xl font-extrabold text-emerald-600 mt-0.5';
            document.getElementById('modalTypeTitle').innerText = 'Top Up Saldo Pemasukan';
        } else {
            iconBg.className = 'w-11 h-11 rounded-xl flex items-center justify-center mx-auto mb-2 bg-rose-100 text-rose-600';
            statusBadge.className = 'px-2.5 py-0.5 rounded-full text-[9.5px] font-extrabold uppercase tracking-wider bg-rose-50 text-rose-700 border border-rose-200';
            amount.innerText = '- Rp ' + trx.amount;
            amount.className = 'text-xl font-extrabold text-rose-600 mt-0.5';
            document.getElementById('modalTypeTitle').innerText = isTopup ? 'Top Up Saldo' : 'Pengeluaran Pengisian Daya';
        }

        document.getElementById('modalRef').innerText = trx.ref;
        document.getElementById('modalDate').innerText = trx.date;
        document.getElementById('modalMethod').innerText = trx.method;
        document.getElementById('modalDesc').innerText = trx.desc;

        document.getElementById('detailModal').classList.remove('hidden');
    }

    function closeDetailModal() {
        document.getElementById('detailModal').classList.add('hidden');
    }
</script>
@endsection