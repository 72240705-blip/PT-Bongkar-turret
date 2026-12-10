@extends('layouts.app')
@section('title', 'Profil Saya')

@section('content')
@php
    $nomorTelp = old(
        'nomor_telp',
        $user->nomor_telp
            ?? $user->no_hp
            ?? $user->nomor_telepon
            ?? $user->telepon
            ?? $user->phone
            ?? ''
    );

    $currentConnector = old('tipe_konektor', $kendaraanUtama->tipe_konektor ?? 'CCS2 (DC Fast Charging)');
    $connectorOptions = [
        'Type 2 (AC)',
        'CCS2 (DC Fast Charging)',
        'CHAdeMO',
        'GB/T',
    ];
@endphp

<div class="space-y-3 text-slate-900 w-full">

    @if(session('success'))
        <div class="px-3.5 py-2 bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-bold rounded-xl flex items-center justify-between shadow-2xs">
            <span class="flex items-center gap-2">
                <i class="fa-solid fa-circle-check text-emerald-600 text-sm"></i>
                {{ session('success') }}
            </span>
            <button type="button" onclick="this.parentElement.remove()" class="text-emerald-600 hover:text-emerald-800 font-bold text-base leading-none cursor-pointer">&times;</button>
        </div>
    @endif

    <!-- KARTU UTAMA PROFIL PENGEMUDI -->
    <div class="bg-white rounded-2xl border border-slate-200/90 shadow-2xs overflow-hidden">
        <div class="h-1.5 w-full bg-gradient-to-r from-emerald-600 via-teal-500 to-slate-800"></div>

        <div class="p-4 space-y-3.5">
            <!-- Header Identitas & Tombol Aksi -->
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-3 border-b border-slate-100">
                <div class="flex items-center gap-3 min-w-0">
                    <div class="w-11 h-11 rounded-xl bg-gradient-to-br from-emerald-600 to-teal-700 text-white font-extrabold text-base flex items-center justify-center shadow-2xs shrink-0">
                        {{ strtoupper(substr($user->nama_lengkap ?? $user->name ?? 'D', 0, 1)) }}
                    </div>
                    <div class="min-w-0 leading-tight">
                        <div class="flex items-center gap-1.5 flex-wrap">
                            <h1 class="text-sm sm:text-base font-extrabold text-slate-900 truncate">
                                {{ $user->nama_lengkap ?? $user->name }}
                            </h1>
                            <span class="px-2 py-0.5 rounded-md text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200/80 capitalize">
                                {{ $user->peran ?? 'Pengemudi' }}
                            </span>
                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-bold bg-slate-100 text-slate-700">
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span> Terverifikasi
                            </span>
                        </div>
                        <p class="text-xs text-slate-500 truncate mt-0.5">
                            <i class="fa-regular fa-envelope text-[11px] text-slate-400 mr-1"></i>{{ $user->email }}
                        </p>
                    </div>
                </div>

                <!-- Tombol Aksi -->
                <div class="flex items-center gap-2 shrink-0">
                    <button type="button" onclick="openEditProfileModal()"
                            class="px-3 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white font-bold rounded-xl text-xs shadow-2xs transition flex items-center gap-1.5 cursor-pointer">
                        <i class="fa-solid fa-user-pen text-[11px]"></i>
                        <span>Edit Profil</span>
                    </button>
                    <button type="button" onclick="openDeleteAccountModal()"
                            class="px-3 py-1.5 bg-white hover:bg-rose-50 text-rose-600 font-bold rounded-xl text-xs transition border border-rose-200 hover:border-rose-300 flex items-center gap-1.5 cursor-pointer">
                        <i class="fa-solid fa-trash-can text-[11px]"></i>
                        <span>Hapus Akun</span>
                    </button>
                </div>
            </div>

            <!-- Grid 2 Kolom Informasi Akun -->
            <div class="space-y-2">
                <div class="flex items-center justify-between">
                    <h2 class="text-xs font-extrabold uppercase tracking-wider text-slate-600 flex items-center gap-1.5">
                        <i class="fa-solid fa-id-card text-emerald-600 text-xs"></i> Informasi Akun Pengemudi
                    </h2>
                    <span class="text-[11px] text-slate-400 font-medium hidden sm:inline">Data profil &amp; kontak utama</span>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-2.5">
                    <div class="p-3 bg-slate-50/80 rounded-xl border border-slate-200/75">
                        <span class="block text-[9.5px] font-extrabold text-slate-400 uppercase tracking-wider">Nama Lengkap</span>
                        <p class="text-xs font-bold text-slate-800 truncate mt-0.5">{{ $user->nama_lengkap ?? $user->name }}</p>
                    </div>

                    <div class="p-3 bg-slate-50/80 rounded-xl border border-slate-200/75">
                        <span class="block text-[9.5px] font-extrabold text-slate-400 uppercase tracking-wider">Alamat Email</span>
                        <p class="text-xs font-bold text-slate-800 truncate mt-0.5">{{ $user->email }}</p>
                    </div>

                    <div class="p-3 bg-slate-50/80 rounded-xl border border-slate-200/75">
                        <span class="block text-[9.5px] font-extrabold text-slate-400 uppercase tracking-wider">Nomor Telepon / WhatsApp</span>
                        <p class="text-xs font-bold text-slate-800 truncate mt-0.5">{{ $nomorTelp !== '' ? $nomorTelp : 'Belum diisi' }}</p>
                    </div>

                    <div class="p-3 bg-slate-50/80 rounded-xl border border-slate-200/75">
                        <span class="block text-[9.5px] font-extrabold text-slate-400 uppercase tracking-wider">Status Keanggotaan</span>
                        <p class="text-xs font-extrabold text-emerald-700 flex items-center gap-1.5 truncate mt-0.5">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 shrink-0"></span>
                            <span>Aktif ({{ ucfirst($user->peran ?? 'Pengemudi') }})</span>
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- KARTU KENDARAAN UTAMA PENGEMUDI -->
    <div class="bg-white rounded-2xl border border-slate-200/90 shadow-2xs p-4 space-y-3">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pb-2.5 border-b border-slate-100">
            <div class="flex items-center gap-2">
                <h2 class="text-xs font-extrabold uppercase tracking-wider text-slate-700 flex items-center gap-1.5">
                    <i class="fa-solid fa-car-side text-emerald-600 text-xs"></i> Kendaraan Utama Pengemudi
                </h2>
                @if($kendaraanUtama)
                    <span class="px-2 py-0.5 rounded-md bg-emerald-50 text-emerald-700 border border-emerald-200/70 text-[10px] font-bold">
                        Utama
                    </span>
                @endif
            </div>

            @if($kendaraanUtama)
                <div class="flex items-center gap-1.5 shrink-0">
                    <button type="button" onclick="openEditKendaraanModal()"
                            class="px-3 py-1.5 bg-emerald-50 hover:bg-emerald-600 text-emerald-700 hover:text-white font-bold rounded-xl text-xs transition border border-emerald-200 flex items-center gap-1.5 cursor-pointer">
                        <i class="fa-solid fa-pen-to-square text-[10.5px]"></i>
                        <span>Edit Kendaraan</span>
                    </button>
                    <button type="button" onclick="openDeleteKendaraanModal()"
                            class="px-3 py-1.5 bg-white hover:bg-rose-50 text-rose-600 font-bold rounded-xl text-xs transition border border-rose-200 hover:border-rose-300 flex items-center gap-1.5 cursor-pointer">
                        <i class="fa-solid fa-trash-can text-[10.5px]"></i>
                        <span>Hapus Kendaraan</span>
                    </button>
                </div>
            @endif
        </div>

        @if($kendaraanUtama)
            <div class="grid grid-cols-1 md:grid-cols-3 gap-2.5">
                <div class="p-3 bg-slate-50/80 rounded-xl border border-slate-200/75">
                    <span class="block text-[9.5px] font-extrabold text-slate-400 uppercase tracking-wider">Merk &amp; Model</span>
                    <p class="text-xs font-extrabold text-slate-800 truncate mt-0.5">
                        {{ $kendaraanUtama->nama_kendaraan ?? $kendaraanUtama->nama ?? $kendaraanUtama->merk ?? $kendaraanUtama->merk_model ?? $kendaraanUtama->model ?? 'Kendaraan EV' }}
                    </p>
                </div>

                <div class="p-3 bg-slate-50/80 rounded-xl border border-slate-200/75">
                    <span class="block text-[9.5px] font-extrabold text-slate-400 uppercase tracking-wider">Plat Nomor</span>
                    <p class="text-xs font-mono font-extrabold text-slate-800 truncate mt-0.5">{{ $kendaraanUtama->plat_nomor ?? '-' }}</p>
                </div>

                <div class="p-3 bg-slate-50/80 rounded-xl border border-slate-200/75">
                    <span class="block text-[9.5px] font-extrabold text-slate-400 uppercase tracking-wider">Tipe Konektor</span>
                    <p class="text-xs font-extrabold text-emerald-700 truncate mt-0.5">{{ $kendaraanUtama->tipe_konektor ?? 'CCS2 (DC Fast Charging)' }}</p>
                </div>
            </div>
        @else
            <div class="p-4 bg-slate-50/80 rounded-xl border border-dashed border-slate-300 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3">
                <div class="flex items-center gap-2.5">
                    <div class="w-9 h-9 rounded-xl bg-slate-200/80 text-slate-500 flex items-center justify-center text-sm shrink-0">
                        <i class="fa-solid fa-car"></i>
                    </div>
                    <div class="leading-tight">
                        <p class="text-xs font-bold text-slate-700">Belum ada kendaraan utama terdaftar</p>
                        <p class="text-[11px] text-slate-500 mt-0.5">Tambahkan kendaraan EV Anda untuk mempercepat pemilihan konektor saat pengisian.</p>
                    </div>
                </div>
                <a href="{{ route('kendaraan.index') }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs rounded-xl transition shrink-0">
                    <i class="fa-solid fa-plus text-[10.5px]"></i>
                    <span>Kelola Kendaraan</span>
                </a>
            </div>
        @endif
    </div>

</div>

<!-- MODAL POPUP EDIT PROFIL -->
<div id="editProfileModal" class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs z-50 flex items-center justify-center p-4 hidden">
    <div class="bg-white rounded-2xl max-w-md w-full overflow-hidden shadow-2xl border border-slate-200 text-slate-900">
        <div class="bg-slate-900 px-4 py-3 text-white flex justify-between items-center border-b border-slate-800">
            <h3 class="font-extrabold text-xs flex items-center gap-1.5">
                <i class="fa-solid fa-user-pen text-emerald-400"></i> Edit Informasi Profil
            </h3>
            <button type="button" onclick="closeEditProfileModal()" class="w-7 h-7 rounded-lg bg-white/10 hover:bg-white/20 text-white flex items-center justify-center transition cursor-pointer">
                <i class="fa-solid fa-xmark text-xs"></i>
            </button>
        </div>

        <form action="{{ route('profil.update') }}" method="POST" class="p-4 space-y-2.5">
            @csrf
            @method('PUT')

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Nama Lengkap</label>
                <input type="text" name="nama_lengkap" value="{{ old('nama_lengkap', $user->nama_lengkap ?? $user->name) }}" required class="w-full px-3 py-1.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-medium focus:ring-2 focus:ring-emerald-500 focus:bg-white focus:outline-none">
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Alamat Email</label>
                <input type="email" name="email" value="{{ old('email', $user->email) }}" required class="w-full px-3 py-1.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-medium focus:ring-2 focus:ring-emerald-500 focus:bg-white focus:outline-none">
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Nomor Telepon / WhatsApp</label>
                <input type="text" name="nomor_telp" value="{{ $nomorTelp }}" placeholder="Contoh: 081234567890" class="w-full px-3 py-1.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-medium focus:ring-2 focus:ring-emerald-500 focus:bg-white focus:outline-none">
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Password Baru (Opsional)</label>
                <input type="password" name="password" placeholder="Kosongkan jika tidak ingin mengubah password" class="w-full px-3 py-1.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-medium focus:ring-2 focus:ring-emerald-500 focus:bg-white focus:outline-none">
            </div>

            <div class="pt-2 flex gap-2 justify-end border-t border-slate-100">
                <button type="button" onclick="closeEditProfileModal()" class="px-3 py-1.5 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold rounded-xl text-xs transition cursor-pointer">
                    Batal
                </button>
                <button type="submit" class="px-4 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white font-bold rounded-xl text-xs transition flex items-center gap-1.5 cursor-pointer">
                    <i class="fa-solid fa-floppy-disk text-[11px]"></i> Simpan Perubahan
                </button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL POPUP EDIT KENDARAAN UTAMA -->
@if($kendaraanUtama)
    <div id="editKendaraanModal" class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs z-50 flex items-center justify-center p-4 hidden">
        <div class="bg-white rounded-2xl max-w-md w-full overflow-hidden shadow-2xl border border-slate-200 text-slate-900">
            <div class="bg-slate-900 px-4 py-3 text-white flex justify-between items-center border-b border-slate-800">
                <h3 class="font-extrabold text-xs flex items-center gap-1.5">
                    <i class="fa-solid fa-car text-emerald-400"></i> Edit Kendaraan Utama
                </h3>
                <button type="button" onclick="closeEditKendaraanModal()" class="w-7 h-7 rounded-lg bg-white/10 hover:bg-white/20 text-white flex items-center justify-center transition cursor-pointer">
                    <i class="fa-solid fa-xmark text-xs"></i>
                </button>
            </div>

            <form action="{{ route('kendaraan.update', $kendaraanUtama->getKey()) }}" method="POST" class="p-4 space-y-2.5">
                @csrf
                @method('PUT')

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Nama / Merk Kendaraan</label>
                    <input type="text" name="nama_kendaraan" value="{{ old('nama_kendaraan', $kendaraanUtama->nama_kendaraan ?? $kendaraanUtama->nama ?? $kendaraanUtama->merk ?? $kendaraanUtama->merk_model ?? $kendaraanUtama->model) }}" required class="w-full px-3 py-1.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-medium focus:ring-2 focus:ring-emerald-500 focus:bg-white focus:outline-none">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Plat Nomor</label>
                    <input type="text" name="plat_nomor" value="{{ old('plat_nomor', $kendaraanUtama->plat_nomor) }}" required class="w-full px-3 py-1.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-mono font-bold focus:ring-2 focus:ring-emerald-500 focus:bg-white focus:outline-none">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Tipe Konektor</label>
                    <select name="tipe_konektor" required class="w-full px-3 py-1.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-medium focus:ring-2 focus:ring-emerald-500 focus:bg-white focus:outline-none cursor-pointer">
                        @if(!in_array($currentConnector, $connectorOptions, true) && $currentConnector !== '')
                            <option value="{{ $currentConnector }}" selected>{{ $currentConnector }}</option>
                        @endif
                        @foreach($connectorOptions as $option)
                            <option value="{{ $option }}" @selected($currentConnector === $option)>{{ $option }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="pt-2 flex gap-2 justify-end border-t border-slate-100">
                    <button type="button" onclick="closeEditKendaraanModal()" class="px-3 py-1.5 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold rounded-xl text-xs transition cursor-pointer">
                        Batal
                    </button>
                    <button type="submit" class="px-4 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white font-bold rounded-xl text-xs transition flex items-center gap-1.5 cursor-pointer">
                        <i class="fa-solid fa-floppy-disk text-[11px]"></i> Simpan Perubahan
                    </button>
                </div>
            </form>
        </div>
    </div>
@endif

<!-- MODAL POPUP KONFIRMASI HAPUS AKUN -->
<div id="deleteAccountModal" class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs z-50 flex items-center justify-center p-4 hidden">
    <div class="bg-white rounded-2xl max-w-xs w-full p-4 shadow-2xl text-center border border-slate-200 text-slate-900">
        <div class="w-10 h-10 bg-rose-100 text-rose-600 rounded-xl flex items-center justify-center mx-auto mb-2 text-base">
            <i class="fa-solid fa-user-xmark"></i>
        </div>
        <h3 class="font-extrabold text-xs text-slate-900 mb-1">Konfirmasi Hapus Akun</h3>
        <p class="text-[11px] text-slate-500 mb-3.5 leading-snug">Apakah Anda yakin ingin menghapus akun ini? Seluruh data pendaftaran dan riwayat pengisian Anda akan dihapus permanen.</p>

        <form action="{{ route('profil.destroy') }}" method="POST" class="flex gap-2 justify-center">
            @csrf
            @method('DELETE')
            <button type="button" onclick="closeDeleteAccountModal()" class="w-full py-1.5 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold rounded-xl text-xs transition cursor-pointer">
                Batal
            </button>
            <button type="submit" class="w-full py-1.5 bg-rose-600 hover:bg-rose-700 text-white font-bold rounded-xl text-xs transition cursor-pointer">
                Ya, Hapus
            </button>
        </form>
    </div>
</div>

<!-- MODAL POPUP KONFIRMASI HAPUS KENDARAAN -->
@if($kendaraanUtama)
    <div id="deleteKendaraanModal" class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs z-50 flex items-center justify-center p-4 hidden">
        <div class="bg-white rounded-2xl max-w-xs w-full p-4 shadow-2xl text-center border border-slate-200 text-slate-900">
            <div class="w-10 h-10 bg-rose-100 text-rose-600 rounded-xl flex items-center justify-center mx-auto mb-2 text-base">
                <i class="fa-solid fa-car-burst"></i>
            </div>
            <h3 class="font-extrabold text-xs text-slate-900 mb-1">Hapus Kendaraan</h3>
            <p class="text-[11px] text-slate-500 mb-3.5 leading-snug">Apakah Anda yakin ingin menghapus kendaraan <b>{{ $kendaraanUtama->nama_kendaraan ?? $kendaraanUtama->nama ?? $kendaraanUtama->merk ?? $kendaraanUtama->merk_model ?? $kendaraanUtama->model }}</b> ({{ $kendaraanUtama->plat_nomor }}) ini?</p>

            <form action="{{ route('kendaraan.destroy', $kendaraanUtama->getKey()) }}" method="POST" class="flex gap-2 justify-center">
                @csrf
                @method('DELETE')
                <button type="button" onclick="closeDeleteKendaraanModal()" class="w-full py-1.5 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold rounded-xl text-xs transition cursor-pointer">
                    Batal
                </button>
                <button type="submit" class="w-full py-1.5 bg-rose-600 hover:bg-rose-700 text-white font-bold rounded-xl text-xs transition cursor-pointer">
                    Ya, Hapus
                </button>
            </form>
        </div>
    </div>
@endif

<script>
    function openEditProfileModal() {
        document.getElementById('editProfileModal').classList.remove('hidden');
    }
    function closeEditProfileModal() {
        document.getElementById('editProfileModal').classList.add('hidden');
    }
    function openEditKendaraanModal() {
        document.getElementById('editKendaraanModal').classList.remove('hidden');
    }
    function closeEditKendaraanModal() {
        document.getElementById('editKendaraanModal').classList.add('hidden');
    }
    function openDeleteAccountModal() {
        document.getElementById('deleteAccountModal').classList.remove('hidden');
    }
    function closeDeleteAccountModal() {
        document.getElementById('deleteAccountModal').classList.add('hidden');
    }
    function openDeleteKendaraanModal() {
        document.getElementById('deleteKendaraanModal').classList.remove('hidden');
    }
    function closeDeleteKendaraanModal() {
        document.getElementById('deleteKendaraanModal').classList.add('hidden');
    }
</script>
@endsection