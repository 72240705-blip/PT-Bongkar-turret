<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lupa Kata Sandi - EVChargeHub</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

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

    <main class="relative z-10 flex-1 flex items-center justify-center px-4 sm:px-6 py-8">
        <div class="w-full max-w-[430px]">
            <div class="relative rounded-3xl bg-[#0d1424]/90 border border-white/15 shadow-2xl overflow-hidden">
                <div class="h-1 w-full bg-gradient-to-r from-emerald-400 via-teal-300 to-sky-400"></div>

                <div class="p-6 sm:p-8 space-y-6">
                    <div class="text-center space-y-2.5">
                        <div class="w-14 h-14 rounded-2xl bg-emerald-500/15 border border-emerald-400/30 text-emerald-300 flex items-center justify-center mx-auto shadow-lg shadow-emerald-500/10">
                            <i class="fa-solid fa-key text-xl"></i>
                        </div>
                        <div>
                            <p class="text-[11px] font-bold uppercase tracking-widest text-emerald-400">Pemulihan Akun</p>
                            <h1 class="text-2xl font-extrabold text-white tracking-tight mt-0.5">Lupa Kata Sandi</h1>
                            <p class="text-xs text-slate-400 mt-1 leading-relaxed">
                                Masukkan email terdaftar untuk mendapatkan kode OTP pemulihan akun.
                            </p>
                        </div>
                    </div>

                    @if (session('status') || session('success'))
                        <div class="flex items-center gap-2.5 p-3 rounded-xl bg-emerald-500/10 border border-emerald-400/30 text-emerald-200 text-xs font-medium">
                            <i class="fa-solid fa-circle-check text-emerald-400 text-sm shrink-0"></i>
                            <span>{{ session('status') ?? session('success') }}</span>
                        </div>
                    @endif

                    @if ($errors->any())
                        <div class="p-3 rounded-xl bg-red-500/10 border border-red-400/30 text-red-200 text-xs space-y-1">
                            <p class="font-bold flex items-center gap-1.5 text-red-300">
                                <i class="fa-solid fa-triangle-exclamation"></i>
                                <span>Periksa kembali data Anda:</span>
                            </p>
                            <ul class="list-disc list-inside text-[11px] space-y-0.5 pl-1 text-red-200/90">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <form id="forgotForm" action="{{ route('password.email') }}" method="POST" class="space-y-4">
                        @csrf

                        <div class="space-y-1.5">
                            <label for="email" class="block text-xs font-bold text-slate-200">Email Terdaftar</label>
                            <div class="relative">
                                <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-slate-400 pointer-events-none">
                                    <i class="fa-regular fa-envelope text-sm"></i>
                                </span>
                                <input
                                    type="email"
                                    id="email"
                                    name="email"
                                    value="{{ old('email') }}"
                                    required
                                    autofocus
                                    autocomplete="email"
                                    placeholder="nama@email.com"
                                    class="w-full pl-10 pr-4 py-3 text-sm bg-white/[0.05] border border-white/15 rounded-xl text-white placeholder-slate-500 focus:bg-white/[0.08] focus:outline-none focus:ring-2 focus:ring-emerald-400/30 focus:border-emerald-400 transition"
                                >
                            </div>
                        </div>

                        <button
                            type="submit"
                            id="btnSubmitForgot"
                            class="w-full py-3.5 px-4 bg-gradient-to-r from-emerald-500 to-teal-500 hover:from-emerald-400 hover:to-teal-400 active:scale-[0.99] text-slate-950 text-sm font-extrabold rounded-xl transition flex items-center justify-center gap-2 cursor-pointer"
                        >
                            <span>Kirim Kode OTP</span>
                            <i class="fa-solid fa-arrow-right text-xs"></i>
                        </button>
                    </form>

                    <div class="pt-4 border-t border-white/10 text-center">
                        <a href="{{ route('login') }}" class="inline-flex items-center gap-1.5 text-xs font-bold text-emerald-400 hover:text-emerald-300 hover:underline transition">
                            <i class="fa-solid fa-arrow-left text-[11px]"></i>
                            <span>Kembali ke halaman Masuk</span>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <footer class="relative z-10 w-full max-w-6xl mx-auto px-6 sm:px-8 py-4 flex flex-wrap items-center justify-between gap-3 border-t border-white/10 text-xs text-slate-400">
        <div class="inline-flex items-center gap-2">
            <i class="fa-solid fa-code text-emerald-400"></i>
            <span>Powered By <strong class="font-bold text-slate-200">PT. Bongkar Turret</strong></span>
        </div>
        <span>&copy; {{ date('Y') }} EVChargeHub</span>
    </footer>

    <script>
        document.getElementById('forgotForm').addEventListener('submit', function () {
            const btn = document.getElementById('btnSubmitForgot');
            btn.disabled = true;
            btn.classList.add('opacity-80', 'cursor-not-allowed');
            btn.innerHTML = '<i class="fa-solid fa-circle-notch fa-spin"></i> <span>Memeriksa Email...</span>';
        });
    </script>
</body>
</html>