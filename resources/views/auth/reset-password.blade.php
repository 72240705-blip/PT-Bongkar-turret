<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Atur Ulang Kata Sandi - EVChargeHub</title>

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

                <div class="p-6 sm:p-8 space-y-6">
                    <div class="text-center space-y-2.5">
                        <div class="w-14 h-14 rounded-2xl bg-emerald-500/15 border border-emerald-400/30 text-emerald-300 flex items-center justify-center mx-auto shadow-lg shadow-emerald-500/10">
                            <i class="fa-solid fa-lock-open text-xl"></i>
                        </div>
                        <div>
                            <p class="text-[11px] font-bold uppercase tracking-widest text-emerald-400">Pembaruan Kredensial</p>
                            <h1 class="text-2xl font-extrabold text-white tracking-tight mt-0.5">Buat Kata Sandi Baru</h1>
                            <p class="text-xs text-slate-400 mt-1.5 leading-relaxed">
                                Masukkan kata sandi baru untuk akun <strong class="text-slate-200">{{ session('reset_password_email') }}</strong>.
                            </p>
                        </div>
                    </div>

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

                    <form id="newPasswordForm" action="{{ route('password.update') }}" method="POST" class="space-y-4">
                        @csrf

                        <div class="space-y-1.5">
                            <label for="kata_sandi" class="block text-xs font-bold text-slate-200">Kata Sandi Baru</label>
                            <div class="relative">
                                <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-slate-400 pointer-events-none">
                                    <i class="fa-solid fa-lock text-sm"></i>
                                </span>
                                <input
                                    type="password"
                                    id="kata_sandi"
                                    name="kata_sandi"
                                    required
                                    autofocus
                                    autocomplete="new-password"
                                    placeholder="Minimal 6 karakter"
                                    class="w-full pl-10 pr-11 py-3 text-sm bg-white/[0.05] border border-white/15 rounded-xl text-white placeholder-slate-500 focus:bg-white/[0.08] focus:outline-none focus:ring-2 focus:ring-emerald-400/30 focus:border-emerald-400 transition"
                                >
                                <button
                                    type="button"
                                    onclick="toggleResetPass('kata_sandi', 'eyeNew1')"
                                    aria-label="Tampilkan atau sembunyikan kata sandi baru"
                                    class="absolute inset-y-0 right-0 pr-3.5 flex items-center text-slate-400 hover:text-white transition cursor-pointer"
                                >
                                    <i id="eyeNew1" class="fa-regular fa-eye text-sm"></i>
                                </button>
                            </div>
                        </div>

                        <div class="space-y-1.5">
                            <label for="kata_sandi_confirmation" class="block text-xs font-bold text-slate-200">Konfirmasi Kata Sandi Baru</label>
                            <div class="relative">
                                <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-slate-400 pointer-events-none">
                                    <i class="fa-solid fa-shield-halved text-sm"></i>
                                </span>
                                <input
                                    type="password"
                                    id="kata_sandi_confirmation"
                                    name="kata_sandi_confirmation"
                                    required
                                    autocomplete="new-password"
                                    placeholder="Ulangi kata sandi baru"
                                    class="w-full pl-10 pr-11 py-3 text-sm bg-white/[0.05] border border-white/15 rounded-xl text-white placeholder-slate-500 focus:bg-white/[0.08] focus:outline-none focus:ring-2 focus:ring-emerald-400/30 focus:border-emerald-400 transition"
                                >
                                <button
                                    type="button"
                                    onclick="toggleResetPass('kata_sandi_confirmation', 'eyeNew2')"
                                    aria-label="Tampilkan atau sembunyikan konfirmasi kata sandi baru"
                                    class="absolute inset-y-0 right-0 pr-3.5 flex items-center text-slate-400 hover:text-white transition cursor-pointer"
                                >
                                    <i id="eyeNew2" class="fa-regular fa-eye text-sm"></i>
                                </button>
                            </div>
                        </div>

                        <button
                            type="submit"
                            id="btnSubmitNewPass"
                            class="w-full py-3.5 px-4 bg-gradient-to-r from-emerald-500 to-teal-500 hover:from-emerald-400 hover:to-teal-400 active:scale-[0.99] text-slate-950 text-sm font-extrabold rounded-xl transition flex items-center justify-center gap-2 cursor-pointer mt-2"
                        >
                            <span>Simpan Kata Sandi Baru</span>
                            <i class="fa-solid fa-check text-xs"></i>
                        </button>
                    </form>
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
        function toggleResetPass(inputId, iconId) {
            const input = document.getElementById(inputId);
            const icon = document.getElementById(iconId);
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

        document.getElementById('newPasswordForm').addEventListener('submit', function () {
            const btn = document.getElementById('btnSubmitNewPass');
            btn.disabled = true;
            btn.classList.add('opacity-80', 'cursor-not-allowed');
            btn.innerHTML = '<i class="fa-solid fa-circle-notch fa-spin"></i> <span>Menyimpan...</span>';
        });
    </script>
</body>
</html>