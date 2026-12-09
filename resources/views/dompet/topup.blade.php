@extends('layouts.app')
@section('title', 'Top Up Saldo')

@push('styles')
<style>
    .payment-card input:checked + label {
        border-color: #059669;
        background-color: #ecfdf5;
        box-shadow: 0 0 0 1px #059669;
    }
</style>
@endpush

@section('content')
<div class="space-y-3 text-slate-900 w-full">

    <!-- Header Halaman -->
    <div class="bg-white rounded-2xl border border-slate-200/90 p-4 shadow-2xs flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-3 min-w-0">
            <div class="w-10 h-10 rounded-xl bg-emerald-50 border border-emerald-200/80 text-emerald-600 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" viewBox="0 0 20 20" fill="currentColor">
                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm.75-11.25a.75.75 0 00-1.5 0v2.5h-2.5a.75.75 0 000 1.5h2.5v2.5a.75.75 0 001.5 0v-2.5h2.5a.75.75 0 000-1.5h-2.5v-2.5z" clip-rule="evenodd" />
                </svg>
            </div>
            <div class="min-w-0 leading-tight">
                <h1 class="text-sm sm:text-base font-extrabold text-slate-900 truncate">Top Up Saldo Dompet</h1>
                <p class="text-xs text-slate-500 truncate mt-0.5">Isi ulang saldo EVChargeHub Pay Anda secara instan untuk transaksi pengisian daya.</p>
            </div>
        </div>
        <a href="{{ route('dompet.index') }}" class="px-3 py-1.5 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl text-xs font-bold transition flex items-center gap-1.5 shrink-0">
            <svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 20 20" fill="currentColor">
                <path fill-rule="evenodd" d="M17 10a.75.75 0 01-.75.75H5.612l4.158 3.96a.75.75 0 11-1.04 1.08l-5.5-5.25a.75.75 0 010-1.08l5.5-5.25a.75.75 0 111.04 1.08L5.612 9.25H16.25A.75.75 0 0117 10z" clip-rule="evenodd" />
            </svg>
            <span>Kembali ke Dompet</span>
        </a>
    </div>

    <form action="{{ route('dompet.topup.store') }}" method="POST" class="space-y-3">
        @csrf

        <!-- CARD 1: Pilihan Nominal -->
        <div class="bg-white rounded-2xl border border-slate-200/90 p-4 shadow-2xs space-y-3">
            <h2 class="text-xs sm:text-sm font-extrabold text-slate-900 flex items-center gap-2">
                <span class="w-5 h-5 rounded-md bg-emerald-600 text-white flex items-center justify-center text-[11px] font-bold">1</span>
                <span>Pilih atau Masukkan Nominal Top Up</span>
            </h2>

            <!-- Nominal Cepat -->
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
                <button type="button" onclick="setAmount(20000)" class="preset-btn border border-slate-200 hover:border-emerald-500 hover:bg-emerald-50 rounded-xl py-2 text-xs font-extrabold text-slate-700 transition cursor-pointer">
                    Rp 20.000
                </button>
                <button type="button" onclick="setAmount(50000)" class="preset-btn border border-slate-200 hover:border-emerald-500 hover:bg-emerald-50 rounded-xl py-2 text-xs font-extrabold text-slate-700 transition cursor-pointer">
                    Rp 50.000
                </button>
                <button type="button" onclick="setAmount(100000)" class="preset-btn border border-slate-200 hover:border-emerald-500 hover:bg-emerald-50 rounded-xl py-2 text-xs font-extrabold text-slate-700 transition cursor-pointer">
                    Rp 100.000
                </button>
                <button type="button" onclick="setAmount(200000)" class="preset-btn border border-slate-200 hover:border-emerald-500 hover:bg-emerald-50 rounded-xl py-2 text-xs font-extrabold text-slate-700 transition cursor-pointer">
                    Rp 200.000
                </button>
            </div>

            <!-- Input Nominal Manual -->
            <div>
                <label for="amount" class="block text-xs font-bold text-slate-700 mb-1">Nominal Lainnya (Rp)</label>
                <div class="relative">
                    <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-slate-400 font-extrabold text-xs">Rp</span>
                    <input type="number" id="amount" name="amount" min="10000" placeholder="Minimal 10.000" required
                           class="w-full pl-9 pr-3.5 py-2 bg-slate-50 border border-slate-200 rounded-xl text-sm font-extrabold text-slate-900 focus:bg-white focus:ring-2 focus:ring-emerald-500 focus:outline-none">
                </div>
            </div>
        </div>

        <!-- CARD 2: Metode Pembayaran -->
        <div class="bg-white rounded-2xl border border-slate-200/90 p-4 shadow-2xs space-y-4">
            <h2 class="text-xs sm:text-sm font-extrabold text-slate-900 flex items-center gap-2">
                <span class="w-5 h-5 rounded-md bg-emerald-600 text-white flex items-center justify-center text-[11px] font-bold">2</span>
                <span>Pilih Metode Pembayaran</span>
            </h2>

            <!-- Kategori 1: E-Wallet & QRIS -->
            <div>
                <p class="text-[10px] font-extrabold text-slate-400 uppercase tracking-wider mb-2">QRIS &amp; E-Wallet Instant</p>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-2">

                    <div class="payment-card">
                        <input type="radio" id="qris" name="payment_method" value="qris" class="hidden" required>
                        <label for="qris" class="flex items-center p-2.5 border border-slate-200 rounded-xl cursor-pointer hover:border-emerald-500 transition h-full">
                            <div class="flex items-center gap-2.5 min-w-0">
                                <div class="w-8 h-8 rounded-lg bg-slate-100 border border-slate-200/80 text-slate-800 flex items-center justify-center shrink-0">
                                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <rect x="3" y="3" width="7" height="7" rx="1"/>
                                        <rect x="14" y="3" width="7" height="7" rx="1"/>
                                        <rect x="3" y="14" width="7" height="7" rx="1"/>
                                        <path d="M14 14h3v3h-3zM17 17h4v4h-4zM20 14h1"/>
                                    </svg>
                                </div>
                                <div class="leading-tight min-w-0">
                                    <p class="font-bold text-xs text-slate-800 truncate">QRIS</p>
                                    <p class="text-[10px] text-slate-400 truncate">Semua E-Wallet</p>
                                </div>
                            </div>
                        </label>
                    </div>

                    <div class="payment-card">
                        <input type="radio" id="gopay" name="payment_method" value="gopay" class="hidden">
                        <label for="gopay" class="flex items-center p-2.5 border border-slate-200 rounded-xl cursor-pointer hover:border-emerald-500 transition h-full">
                            <div class="flex items-center gap-2.5 min-w-0">
                                <div class="w-8 h-8 rounded-lg bg-sky-50 border border-sky-200/80 text-sky-600 flex items-center justify-center shrink-0">
                                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="currentColor">
                                        <path d="M12 2a10 10 0 1 0 10 10A10 10 0 0 0 12 2zm0 15.5L6.5 12 12 6.5 17.5 12z"/>
                                    </svg>
                                </div>
                                <div class="leading-tight min-w-0">
                                    <p class="font-bold text-xs text-slate-800 truncate">GoPay</p>
                                    <p class="text-[10px] text-slate-400 truncate">Instant Pay</p>
                                </div>
                            </div>
                        </label>
                    </div>

                    <div class="payment-card">
                        <input type="radio" id="ovo" name="payment_method" value="ovo" class="hidden">
                        <label for="ovo" class="flex items-center p-2.5 border border-slate-200 rounded-xl cursor-pointer hover:border-emerald-500 transition h-full">
                            <div class="flex items-center gap-2.5 min-w-0">
                                <img src="https://upload.wikimedia.org/wikipedia/commons/e/eb/Logo_ovo_purple.svg" alt="OVO" class="h-4 w-10 object-contain shrink-0">
                                <div class="leading-tight min-w-0">
                                    <p class="font-bold text-xs text-slate-800 truncate">OVO</p>
                                    <p class="text-[10px] text-slate-400 truncate">Instant Pay</p>
                                </div>
                            </div>
                        </label>
                    </div>

                    <div class="payment-card">
                        <input type="radio" id="dana" name="payment_method" value="dana" class="hidden">
                        <label for="dana" class="flex items-center p-2.5 border border-slate-200 rounded-xl cursor-pointer hover:border-emerald-500 transition h-full">
                            <div class="flex items-center gap-2.5 min-w-0">
                                <img src="https://upload.wikimedia.org/wikipedia/commons/7/72/Logo_dana_blue.svg" alt="DANA" class="h-4 w-10 object-contain shrink-0">
                                <div class="leading-tight min-w-0">
                                    <p class="font-bold text-xs text-slate-800 truncate">DANA</p>
                                    <p class="text-[10px] text-slate-400 truncate">Instant Pay</p>
                                </div>
                            </div>
                        </label>
                    </div>

                </div>
            </div>

            <!-- Kategori 2: Virtual Account -->
            <div>
                <p class="text-[10px] font-extrabold text-slate-400 uppercase tracking-wider mb-2">Virtual Account (Transfer Bank)</p>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-2">

                    <div class="payment-card">
                        <input type="radio" id="bca_va" name="payment_method" value="bca_va" class="hidden">
                        <label for="bca_va" class="flex items-center p-2.5 border border-slate-200 rounded-xl cursor-pointer hover:border-emerald-500 transition h-full">
                            <div class="flex items-center gap-2.5 min-w-0">
                                <img src="https://upload.wikimedia.org/wikipedia/commons/5/5c/Bank_Central_Asia.svg" alt="BCA" class="h-4 w-10 object-contain shrink-0">
                                <div class="leading-tight min-w-0">
                                    <p class="font-bold text-xs text-slate-800 truncate">BCA VA</p>
                                    <p class="text-[10px] text-slate-400 truncate">Otomatis</p>
                                </div>
                            </div>
                        </label>
                    </div>

                    <div class="payment-card">
                        <input type="radio" id="mandiri_va" name="payment_method" value="mandiri_va" class="hidden">
                        <label for="mandiri_va" class="flex items-center p-2.5 border border-slate-200 rounded-xl cursor-pointer hover:border-emerald-500 transition h-full">
                            <div class="flex items-center gap-2.5 min-w-0">
                                <img src="https://upload.wikimedia.org/wikipedia/commons/a/ad/Bank_Mandiri_logo_2016.svg" alt="Mandiri" class="h-4 w-10 object-contain shrink-0">
                                <div class="leading-tight min-w-0">
                                    <p class="font-bold text-xs text-slate-800 truncate">Mandiri VA</p>
                                    <p class="text-[10px] text-slate-400 truncate">Otomatis</p>
                                </div>
                            </div>
                        </label>
                    </div>

                    <div class="payment-card">
                        <input type="radio" id="bri_va" name="payment_method" value="bri_va" class="hidden">
                        <label for="bri_va" class="flex items-center p-2.5 border border-slate-200 rounded-xl cursor-pointer hover:border-emerald-500 transition h-full">
                            <div class="flex items-center gap-2.5 min-w-0">
                                <img src="https://upload.wikimedia.org/wikipedia/commons/2/2e/BRI_2020.svg" alt="BRI" class="h-4 w-10 object-contain shrink-0">
                                <div class="leading-tight min-w-0">
                                    <p class="font-bold text-xs text-slate-800 truncate">BRI VA</p>
                                    <p class="text-[10px] text-slate-400 truncate">Otomatis</p>
                                </div>
                            </div>
                        </label>
                    </div>

                    <div class="payment-card">
                        <input type="radio" id="bni_va" name="payment_method" value="bni_va" class="hidden">
                        <label for="bni_va" class="flex items-center p-2.5 border border-slate-200 rounded-xl cursor-pointer hover:border-emerald-500 transition h-full">
                            <div class="flex items-center gap-2.5 min-w-0">
                                <div class="w-8 h-8 rounded-lg bg-orange-50 border border-orange-200/80 text-orange-600 flex items-center justify-center shrink-0">
                                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                                        <path d="M3 10h18M5 10V7l7-4 7 4v3M6 10v8M12 10v8M18 10v8M3 18h18"/>
                                    </svg>
                                </div>
                                <div class="leading-tight min-w-0">
                                    <p class="font-bold text-xs text-slate-800 truncate">BNI VA</p>
                                    <p class="text-[10px] text-slate-400 truncate">Otomatis</p>
                                </div>
                            </div>
                        </label>
                    </div>

                </div>
            </div>
        </div>

        <!-- Tombol Lanjut -->
        <div class="flex justify-end gap-2">
            <a href="{{ route('dompet.index') }}" class="px-4 py-2 bg-white border border-slate-200 hover:bg-slate-100 text-slate-700 font-bold rounded-xl text-xs transition">
                Batal
            </a>
            <button type="submit" class="px-5 py-2 bg-emerald-600 hover:bg-emerald-700 text-white font-extrabold rounded-xl text-xs shadow-2xs transition flex items-center gap-1.5 cursor-pointer">
                <svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 20 20" fill="currentColor">
                    <path fill-rule="evenodd" d="M10 1a4.5 4.5 0 00-4.5 4.5V9H5a2 2 0 00-2 2v6a2 2 0 002 2h10a2 2 0 002-2v-6a2 2 0 00-2-2h-.5V5.5A4.5 4.5 0 0010 1zm3 8V5.5a3 3 0 10-6 0V9h6z" clip-rule="evenodd" />
                </svg>
                <span>Bayar &amp; Konfirmasi Top Up</span>
            </button>
        </div>

    </form>

</div>

<script>
    function setAmount(value) {
        document.getElementById('amount').value = value;
    }
</script>
@endsection