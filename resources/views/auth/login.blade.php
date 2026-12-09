<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk - EVChargeHub</title>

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

    @php
        $logoCandidates = [
            'images/evchargehub-logo.png',
            'images/Modern EV Charger Energy Logo.png',
            'images/logo.png',
            'images/evchargehub.png',
        ];

        $logoUrl = null;
        foreach ($logoCandidates as $candidate) {
            if (file_exists(public_path($candidate))) {
                $logoUrl = asset($candidate);
                break;
            }
        }
    @endphp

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
            <span class="w-2 h-2 rounded-full bg-emerald-400"></span>
            <span>Jaringan SPKLU Online</span>
        </div>
    </header>

    <!-- Main 2-Column Content -->
    <main class="relative z-10 flex-1 flex items-center justify-center px-6 sm:px-8 py-6">
        <div class="w-full max-w-6xl grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-10 items-center">

            <!-- KOLOM KIRI: Logo & Brand Statement -->
            <section class="lg:col-span-7 space-y-6 text-center lg:text-left">
                <div class="flex flex-col sm:flex-row items-center gap-4">
                    <!-- UBAH UKURAN LOGO DI SINI -->
                    @if ($logoUrl)
                        <img src="{{ $logoUrl }}"
                             alt="Logo EVChargeHub"
                             class="w-36 h-36 sm:w-44 sm:h-44 object-contain shrink-0">
                    @else
                        <div class="w-36 h-36 sm:w-44 sm:h-44 rounded-3xl bg-white/[0.05] border border-white/15 flex items-center justify-center shrink-0">
                            <i class="fa-solid fa-charging-station text-6xl text-emerald-300"></i>
                        </div>
                    @endif

                    <div class="space-y-2 max-w-sm">
                        <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-emerald-400/10 border border-emerald-400/25 text-emerald-300 text-[11px] font-bold tracking-wider uppercase">
                            <i class="fa-solid fa-bolt text-[10px]"></i>
                            <span>Smart EV Charging Ecosystem</span>
                        </div>
                        <p class="text-xs sm:text-sm text-slate-300 leading-relaxed">
                            Platform terintegrasi untuk pengisian daya kendaraan listrik, monitoring stasiun SPKLU, dan pengelolaan transaksi digital.
                        </p>
                    </div>
                </div>

                <div class="space-y-2.5">
                    <h1 class="text-3xl sm:text-4xl xl:text-[2.75rem] font-extrabold tracking-tight leading-[1.15] text-white">
                        Energi Bersih, <span class="bg-gradient-to-r from-emerald-300 via-teal-200 to-sky-300 bg-clip-text text-transparent">Kendali Penuh</span> di Ujung Jari.
                    </h1>
                    <p class="text-xs sm:text-sm text-slate-400 leading-relaxed max-w-xl mx-auto lg:mx-0">
                        Temukan stasiun terdekat, pantau status konektor secara langsung, kelola saldo EV Anda, dan nikmati pengalaman pengisian daya yang cepat serta terukur.
                    </p>
                </div>

                <!-- 3 Feature Strip -->
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-left">
                    <div class="p-3.5 rounded-2xl bg-white/[0.04] border border-white/10">
                        <div class="flex items-center justify-between text-emerald-300 text-[11px] font-bold uppercase tracking-wider mb-1">
                            <span>Real-Time Port</span>
                            <i class="fa-solid fa-plug-circle-bolt"></i>
                        </div>
                        <p class="text-sm font-extrabold text-white">AC &amp; DC Fast</p>
                        <p class="text-[11px] text-slate-400 mt-0.5">Status konektor aktif &amp; siap pakai</p>
                    </div>

                    <div class="p-3.5 rounded-2xl bg-white/[0.04] border border-white/10">
                        <div class="flex items-center justify-between text-sky-300 text-[11px] font-bold uppercase tracking-wider mb-1">
                            <span>Smart Metering</span>
                            <i class="fa-solid fa-gauge-high"></i>
                        </div>
                        <p class="text-sm font-extrabold text-white">Presisi kWh</p>
                        <p class="text-[11px] text-slate-400 mt-0.5">Pantau daya, durasi &amp; tarif akurat</p>
                    </div>

                    <div class="p-3.5 rounded-2xl bg-white/[0.04] border border-white/10">
                        <div class="flex items-center justify-between text-teal-300 text-[11px] font-bold uppercase tracking-wider mb-1">
                            <span>EV Wallet</span>
                            <i class="fa-solid fa-shield-halved"></i>
                        </div>
                        <p class="text-sm font-extrabold text-white">Aman &amp; Instan</p>
                        <p class="text-[11px] text-slate-400 mt-0.5">Pembayaran cepat &amp; riwayat digital</p>
                    </div>
                </div>
            </section>

            <!-- KOLOM KANAN: Login Card -->
            <section class="lg:col-span-5 w-full max-w-[420px] mx-auto lg:ml-auto">
                <div class="relative rounded-3xl bg-[#0d1424]/90 border border-white/15 shadow-2xl overflow-hidden">
                    <div class="h-1 w-full bg-gradient-to-r from-emerald-400 via-teal-300 to-sky-400"></div>

                    <div class="p-6 sm:p-8 space-y-5">
                        <!-- Header Form -->
                        <div class="space-y-1">
                            <p class="text-[11px] font-bold uppercase tracking-widest text-emerald-400">Portal Pengguna &amp; Mitra</p>
                            <h2 class="text-2xl font-extrabold text-white tracking-tight">Masuk ke Akun</h2>
                            <p class="text-xs text-slate-400">
                                Silakan masuk menggunakan email dan kata sandi Anda.
                            </p>
                        </div>

                        <!-- Alert Status / Berhasil Keluar -->
                        @if (session('status') || session('success'))
                            <div class="flex items-center gap-2.5 p-3 rounded-xl bg-emerald-500/10 border border-emerald-400/30 text-emerald-200 text-xs font-medium">
                                <i class="fa-solid fa-circle-check text-emerald-400 text-sm shrink-0"></i>
                                <span>{{ session('status') ?? session('success') }}</span>
                            </div>
                        @endif

                        <!-- Alert Error -->
                        @if (session('error'))
                            <div class="flex items-center gap-2.5 p-3 rounded-xl bg-red-500/10 border border-red-400/30 text-red-200 text-xs font-medium">
                                <i class="fa-solid fa-circle-exclamation text-red-400 text-sm shrink-0"></i>
                                <span>{{ session('error') }}</span>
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

                        <!-- Form Login -->
                        <form id="loginForm" action="{{ route('login') }}" method="POST" class="space-y-3.5">
                            @csrf

                            <!-- Email -->
                            <div class="space-y-1">
                                <label for="email" class="block text-xs font-bold text-slate-200">Email</label>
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
                                        class="w-full pl-10 pr-4 py-2.5 text-sm bg-white/[0.05] border border-white/15 rounded-xl text-white placeholder-slate-500 focus:bg-white/[0.08] focus:outline-none focus:ring-2 focus:ring-emerald-400/30 focus:border-emerald-400 transition"
                                    >
                                </div>
                            </div>

                            <!-- Kata Sandi (name="kata_sandi") -->
                            <div class="space-y-1">
                                <label for="kata_sandi" class="block text-xs font-bold text-slate-200">Kata Sandi</label>
                                <div class="relative">
                                    <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-slate-400 pointer-events-none">
                                        <i class="fa-solid fa-lock text-sm"></i>
                                    </span>
                                    <input
                                        type="password"
                                        id="kata_sandi"
                                        name="kata_sandi"
                                        required
                                        autocomplete="current-password"
                                        placeholder="••••••••"
                                        class="w-full pl-10 pr-11 py-2.5 text-sm bg-white/[0.05] border border-white/15 rounded-xl text-white placeholder-slate-500 focus:bg-white/[0.08] focus:outline-none focus:ring-2 focus:ring-emerald-400/30 focus:border-emerald-400 transition"
                                    >
                                    <button
                                        type="button"
                                        onclick="togglePassword()"
                                        aria-label="Tampilkan atau sembunyikan kata sandi"
                                        class="absolute inset-y-0 right-0 pr-3.5 flex items-center text-slate-400 hover:text-white transition"
                                    >
                                        <i id="eyeIcon" class="fa-regular fa-eye text-sm"></i>
                                    </button>
                                </div>
                            </div>

                            <!-- Remember Me & Lupa Kata Sandi -->
                            <div class="flex items-center justify-between pt-0.5">
                                <label class="inline-flex items-center gap-2 cursor-pointer select-none">
                                    <input type="checkbox" name="remember" class="w-4 h-4 rounded border-white/20 bg-white/10 text-emerald-500 focus:ring-emerald-400">
                                    <span class="text-xs text-slate-300 font-medium">Ingat saya</span>
                                </label>

                                <a href="{{ route('password.request') }}" class="text-xs font-semibold text-emerald-400 hover:text-emerald-300 hover:underline transition">
                                    Lupa kata sandi?
                                </a>
                            </div>

                            <!-- Tombol Masuk -->
                            <button
                                type="submit"
                                id="btnSubmitLogin"
                                class="w-full py-3 px-4 bg-gradient-to-r from-emerald-500 to-teal-500 hover:from-emerald-400 hover:to-teal-400 active:scale-[0.99] text-slate-950 text-sm font-extrabold rounded-xl transition flex items-center justify-center gap-2 cursor-pointer mt-1.5"
                            >
                                <span>Masuk</span>
                                <i class="fa-solid fa-arrow-right text-xs"></i>
                            </button>
                        </form>

                        <!-- Tautan Register -->
                        @if (Route::has('register'))
                            <div class="pt-4 border-t border-white/10 text-center">
                                <p class="text-xs text-slate-400">
                                    Belum punya akun?
                                    <a href="{{ route('register') }}" class="font-bold text-emerald-400 hover:text-emerald-300 hover:underline transition">
                                        Daftar sekarang
                                    </a>
                                </p>
                            </div>
                        @endif
                    </div>
                </div>
            </section>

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
        function togglePassword() {
            const input = document.getElementById('kata_sandi');
            const icon = document.getElementById('eyeIcon');

            if (input.type === 'password') {
                input.type = 'text';
                icon.classList.remove('fa-eye');
                icon.classList.add('fa-eye-slash');
            } else {
                input.type = 'password';
                icon.classList.remove('fa-eye-slash');
                icon.classList.add('fa-eye');
            }
        }

        document.getElementById('loginForm').addEventListener('submit', function () {
            const btn = document.getElementById('btnSubmitLogin');
            btn.disabled = true;
            btn.classList.add('opacity-80', 'cursor-not-allowed');
            btn.innerHTML = '<i class="fa-solid fa-circle-notch fa-spin"></i> <span>Memproses...</span>';
        });
    </script>
</body>
</html>