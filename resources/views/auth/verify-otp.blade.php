<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verifikasi OTP - EVChargeHub</title>

    <!-- Google Fonts: Plus Jakarta Sans -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Tailwind CSS & Font Awesome -->
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

    <style>
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background-color: #050811;
        }
        .bg-luxury-dark {
            background-color: #050811;
            background-image:
                radial-gradient(ellipse 80% 60% at 15% 18%, rgba(16, 185, 129, 0.14), transparent 60%),
                radial-gradient(ellipse 70% 60% at 85% 22%, rgba(56, 189, 248, 0.11), transparent 60%),
                linear-gradient(135deg, #050811 0%, #0a101d 50%, #071516 100%);
        }
    </style>
</head>
<body class="min-h-screen bg-luxury-dark text-white antialiased relative overflow-x-hidden flex flex-col justify-between">

    <!-- Top Header -->
    <header class="relative z-10 w-full max-w-6xl mx-auto px-6 sm:px-8 pt-5 flex items-center justify-between gap-4">
        <a href="{{ url('/') }}" class="inline-flex items-center gap-2.5 group">
            <span class="w-2.5 h-2.5 rounded-full bg-emerald-400 group-hover:scale-125 transition"></span>
            <span class="text-base font-extrabold tracking-tight text-white">EVChargeHub</span>
            <span class="hidden sm:inline-block text-[11px] font-semibold uppercase tracking-widest text-slate-400 border-l border-white/15 pl-3">
                Enterprise SPKLU Platform
            </span>
        </a>

        <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-white/[0.05] border border-white/10 text-[11px] font-semibold text-emerald-300">
            <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
            <span>Jaringan SPKLU Online</span>
        </div>
    </header>

    <!-- Main Card -->
    <main class="relative z-10 flex-1 flex items-center justify-center px-4 sm:px-6 py-8">
        <div class="w-full max-w-[430px]">
            <div class="relative rounded-3xl bg-[#0d1424]/90 border border-white/15 shadow-2xl overflow-hidden">
                <div class="h-1 w-full bg-gradient-to-r from-emerald-400 via-teal-300 to-sky-400"></div>

                <div class="p-6 sm:p-8 space-y-6 text-center">
                    <div class="space-y-2.5">
                        <div class="w-14 h-14 rounded-2xl bg-emerald-500/15 border border-emerald-400/30 text-emerald-300 flex items-center justify-center mx-auto shadow-lg shadow-emerald-500/10">
                            <i class="fa-solid fa-shield-halved text-xl"></i>
                        </div>
                        <div>
                            <p class="text-[11px] font-bold uppercase tracking-widest text-emerald-400">Aktivasi Akun</p>
                            <h1 class="text-2xl font-extrabold text-white tracking-tight mt-0.5">Masukkan Kode OTP</h1>
                            <p class="text-xs text-slate-400 mt-1.5">
                                Gunakan kode dummy: <strong class="text-emerald-400 font-mono font-bold">123456</strong>
                            </p>
                        </div>
                    </div>

                    @if (session('info'))
                        <div class="flex items-center justify-center gap-2 p-3 rounded-xl bg-sky-500/10 border border-sky-400/30 text-sky-200 text-xs font-medium">
                            <i class="fa-solid fa-circle-info text-sky-400 text-sm shrink-0"></i>
                            <span>{{ session('info') }}</span>
                        </div>
                    @endif

                    @if (session('error'))
                        <div class="flex items-center justify-center gap-2 p-3 rounded-xl bg-red-500/10 border border-red-400/30 text-red-200 text-xs font-medium">
                            <i class="fa-solid fa-circle-exclamation text-red-400 text-sm shrink-0"></i>
                            <span>{{ session('error') }}</span>
                        </div>
                    @endif

                    @if ($errors->any())
                        <div class="p-3 rounded-xl bg-red-500/10 border border-red-400/30 text-red-200 text-xs space-y-0.5">
                            @foreach ($errors->all() as $error)
                                <p>{{ $error }}</p>
                            @endforeach
                        </div>
                    @endif

                    <form id="otpForm" action="{{ route('otp.post') }}" method="POST" class="space-y-4">
                        @csrf
                        <div>
                            <input
                                type="text"
                                name="otp"
                                maxlength="6"
                                inputmode="numeric"
                                required
                                autofocus
                                placeholder="123456"
                                class="w-full text-center text-2xl tracking-[0.45em] font-mono font-bold py-3.5 px-4 bg-white/[0.05] border border-white/15 rounded-xl text-white placeholder-slate-600 focus:bg-white/[0.08] focus:outline-none focus:ring-2 focus:ring-emerald-400/30 focus:border-emerald-400 transition"
                            >
                        </div>

                        <button
                            type="submit"
                            id="btnSubmitOtp"
                            class="w-full py-3.5 px-4 bg-gradient-to-r from-emerald-500 to-teal-500 hover:from-emerald-400 hover:to-teal-400 active:scale-[0.99] text-slate-950 text-sm font-extrabold rounded-xl transition flex items-center justify-center gap-2 cursor-pointer"
                        >
                            <span>Verifikasi</span>
                            <i class="fa-solid fa-check text-xs"></i>
                        </button>
                    </form>

                    <div class="pt-4 border-t border-white/10 text-center">
                        <a href="{{ route('register') }}" class="inline-flex items-center gap-1.5 text-xs font-bold text-slate-400 hover:text-emerald-400 transition">
                            <i class="fa-solid fa-arrow-left text-[11px]"></i>
                            <span>Kembali ke pendaftaran</span>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <!-- Footer -->
    <footer class="relative z-10 w-full max-w-6xl mx-auto px-6 sm:px-8 py-4 flex flex-wrap items-center justify-between gap-3 border-t border-white/10 text-xs text-slate-400">
        <div class="inline-flex items-center gap-2">
            <i class="fa-solid fa-code text-emerald-400"></i>
            <span>Powered By <strong class="font-bold text-slate-200">PT. Bongkar Turret</strong></span>
        </div>
        <span>&copy; {{ date('Y') }} EVChargeHub</span>
    </footer>

    <script>
        document.getElementById('otpForm').addEventListener('submit', function () {
            const btn = document.getElementById('btnSubmitOtp');
            btn.disabled = true;
            btn.classList.add('opacity-80', 'cursor-not-allowed');
            btn.innerHTML = '<i class="fa-solid fa-circle-notch fa-spin"></i> <span>Memverifikasi...</span>';
        });
    </script>
</body>
</html>