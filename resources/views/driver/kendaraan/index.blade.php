@extends('layouts.app')
@section('title', 'Kendaraan Saya')

@section('content')
<div class="space-y-3 text-slate-900 w-full">

    @if(session('success'))
        <div class="px-3.5 py-2 text-xs font-bold text-emerald-800 bg-emerald-50 border border-emerald-200 rounded-xl flex justify-between items-center shadow-2xs">
            <span class="flex items-center gap-2">
                <i class="fa-solid fa-circle-check text-emerald-600 text-sm"></i>
                {{ session('success') }}
            </span>
            <button type="button" onclick="this.parentElement.remove()" class="text-emerald-600 hover:text-emerald-800 font-bold text-base leading-none cursor-pointer">&times;</button>
        </div>
    @endif

    <!-- Header Banner Garasi EV -->
    <div class="bg-white rounded-2xl border border-slate-200/90 p-4 shadow-2xs flex flex-col sm:flex-row justify-between sm:items-center gap-3">
        <div class="flex items-center gap-3 min-w-0">
            <div class="w-10 h-10 rounded-xl bg-emerald-50 border border-emerald-200/80 text-emerald-600 flex items-center justify-center text-sm shrink-0">
                <i class="fa-solid fa-car-side"></i>
            </div>
            <div class="min-w-0 leading-tight">
                <div class="flex items-center gap-2 flex-wrap">
                    <h1 class="text-sm sm:text-base font-extrabold text-slate-900 truncate">Garasi Kendaraan Listrik</h1>
                    <span class="text-[10px] font-bold px-2 py-0.5 rounded-md bg-slate-100 text-slate-700 border border-slate-200/80">
                        {{ count($kendaraans) }} Unit
                    </span>
                </div>
                <p class="text-xs text-slate-500 truncate mt-0.5">Atur profil kendaraan utama Anda untuk pencocokan tipe konektor otomatis saat pengisian daya.</p>
            </div>
        </div>
        <button type="button" onclick="openTambahModal()" class="px-3.5 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs rounded-xl shadow-2xs transition flex items-center justify-center gap-1.5 shrink-0 cursor-pointer">
            <i class="fa-solid fa-plus text-[11px]"></i> Tambah Kendaraan
        </button>
    </div>

    <!-- Daftar Card Kendaraan -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
        @forelse($kendaraans as $k)
            <div class="bg-white rounded-2xl border {{ $k->is_utama ? 'border-emerald-400 shadow-2xs ring-1 ring-emerald-500/20' : 'border-slate-200/90 shadow-2xs' }} overflow-hidden transition flex flex-col justify-between">
                <div>
                    <!-- Top Accent Strip -->
                    <div class="h-1 w-full {{ $k->is_utama ? 'bg-gradient-to-r from-emerald-500 to-teal-500' : 'bg-slate-200' }}"></div>

                    <div class="p-3.5">
                        <!-- Header Kendaraan -->
                        <div class="flex justify-between items-start gap-2.5">
                            <div class="flex items-center gap-2.5 min-w-0">
                                <div class="w-9 h-9 rounded-xl {{ $k->is_utama ? 'bg-emerald-600 text-white' : 'bg-slate-100 text-slate-600' }} flex items-center justify-center text-xs shrink-0">
                                    <i class="fa-solid fa-car"></i>
                                </div>
                                <div class="min-w-0 leading-tight">
                                    <h2 class="font-extrabold text-slate-900 text-xs sm:text-sm truncate">
                                        {{ $k->merk_model ?? $k->nama_kendaraan ?? $k->nama ?? $k->merk }}
                                    </h2>
                                    <span class="inline-flex items-center gap-1 mt-1 px-2 py-0.5 bg-slate-900 text-white font-mono text-[10px] font-bold rounded-md tracking-wider">
                                        {{ $k->plat_nomor }}
                                    </span>
                                </div>
                            </div>

                            @if($k->is_utama)
                                <span class="text-[10px] font-extrabold px-2 py-0.5 bg-emerald-50 text-emerald-700 border border-emerald-200 rounded-md flex items-center gap-1 shrink-0">
                                    <i class="fa-solid fa-star text-amber-500 text-[9px]"></i> Utama
                                </span>
                            @endif
                        </div>

                        <!-- Spesifikasi Teknis -->
                        <div class="grid grid-cols-2 gap-2 mt-3">
                            <div class="bg-slate-50/80 p-2.5 rounded-xl border border-slate-200/75">
                                <span class="block text-[9px] font-extrabold text-slate-400 uppercase tracking-wider">Kapasitas Baterai</span>
                                <p class="text-xs font-extrabold text-slate-800 mt-0.5 flex items-center gap-1.5 truncate">
                                    <i class="fa-solid fa-battery-three-quarters text-emerald-500 text-[11px] shrink-0"></i>
                                    <span>{{ number_format($k->kapasitas_baterai_kwh ?? 0, 1) }} kWh</span>
                                </p>
                            </div>
                            <div class="bg-slate-50/80 p-2.5 rounded-xl border border-slate-200/75">
                                <span class="block text-[9px] font-extrabold text-slate-400 uppercase tracking-wider">Port Konektor</span>
                                <p class="text-xs font-extrabold text-emerald-700 mt-0.5 flex items-center gap-1.5 truncate">
                                    <i class="fa-solid fa-plug text-emerald-600 text-[11px] shrink-0"></i>
                                    <span class="truncate" data-connector="{{ $k->tipe_konektor }}">{{ $k->tipe_konektor }}</span>
                                </p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Actions Footer -->
                <div class="px-3.5 py-2.5 bg-slate-50/70 border-t border-slate-100 flex items-center justify-between gap-2">
                    @if(!$k->is_utama)
                        <form action="{{ url('/kendaraan/' . $k->id . '/set-utama') }}" method="POST" class="flex-1">
                            @csrf
                            <button type="submit" class="w-full py-1.5 px-2.5 bg-white hover:bg-emerald-50 text-slate-700 hover:text-emerald-700 border border-slate-200 hover:border-emerald-300 font-bold rounded-lg text-[11px] transition flex items-center justify-center gap-1.5 cursor-pointer">
                                <i class="fa-regular fa-star text-amber-500 text-[10px]"></i> Jadikan Utama
                            </button>
                        </form>
                    @else
                        <div class="flex-1 text-[11px] font-semibold text-emerald-700 flex items-center gap-1.5 truncate">
                            <i class="fa-solid fa-circle-check text-xs shrink-0"></i>
                            <span class="truncate">Digunakan untuk sesi charging</span>
                        </div>
                    @endif

                    <form action="{{ route('kendaraan.destroy', $k->id) }}" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menghapus kendaraan ini?');" class="shrink-0">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="px-3 py-1.5 bg-white hover:bg-rose-50 text-rose-600 border border-rose-200 hover:border-rose-300 font-bold rounded-lg text-[11px] transition flex items-center gap-1 cursor-pointer">
                            <i class="fa-solid fa-trash-can text-[10px]"></i> Hapus
                        </button>
                    </form>
                </div>
            </div>
        @empty
            <div class="md:col-span-2 bg-white rounded-2xl border border-dashed border-slate-300 shadow-2xs p-6 text-center space-y-2">
                <div class="w-10 h-10 rounded-xl bg-slate-100 text-slate-400 flex items-center justify-center text-base mx-auto">
                    <i class="fa-solid fa-car-side"></i>
                </div>
                <h2 class="text-xs sm:text-sm font-extrabold text-slate-800">Belum Ada Kendaraan Terdaftar</h2>
                <p class="text-xs text-slate-500 max-w-md mx-auto">
                    Tambahkan kendaraan listrik Anda untuk mempermudah validasi konektor saat mengisi daya di SPKLU.
                </p>
                <div class="pt-1">
                    <button type="button" onclick="openTambahModal()" class="inline-flex items-center gap-1.5 px-3.5 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs rounded-xl shadow-2xs transition cursor-pointer">
                        <i class="fa-solid fa-plus text-[11px]"></i> Tambah Kendaraan Pertama
                    </button>
                </div>
            </div>
        @endforelse
    </div>

</div>

<!-- Modal Tambah Kendaraan -->
<div id="tambahModal" class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs z-50 hidden flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl max-w-md w-full overflow-hidden shadow-2xl border border-slate-200 text-slate-900 relative">
        <div class="bg-slate-900 px-4 py-3 text-white flex justify-between items-center border-b border-slate-800">
            <div>
                <h3 class="text-xs font-extrabold flex items-center gap-1.5">
                    <i class="fa-solid fa-car text-emerald-400"></i> Tambah Kendaraan Listrik
                </h3>
                <p class="text-[10.5px] text-slate-300 mt-0.5">Lengkapi spesifikasi kendaraan EV Anda.</p>
            </div>
            <button type="button" onclick="closeTambahModal()" class="w-7 h-7 rounded-lg bg-white/10 hover:bg-white/20 text-white flex items-center justify-center transition cursor-pointer">
                <i class="fa-solid fa-xmark text-xs"></i>
            </button>
        </div>

        <form action="{{ route('kendaraan.store') }}" method="POST" class="p-4 space-y-2.5">
            @csrf

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Merk &amp; Model Kendaraan</label>
                <input type="text" name="merk_model" placeholder="Contoh: Hyundai Ioniq 5 / BYD Seal" required class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-1.5 text-xs font-medium focus:bg-white focus:outline-none focus:ring-2 focus:ring-emerald-500">
            </div>

            <div class="grid grid-cols-2 gap-2.5">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Plat Nomor</label>
                    <input type="text" name="plat_nomor" placeholder="AB 1234 XY" required class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-1.5 text-xs font-mono font-bold uppercase focus:bg-white focus:outline-none focus:ring-2 focus:ring-emerald-500">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Kapasitas Baterai (kWh)</label>
                    <input type="number" step="0.01" name="kapasitas_baterai_kwh" placeholder="72.6" required class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-1.5 text-xs font-medium focus:bg-white focus:outline-none focus:ring-2 focus:ring-emerald-500">
                </div>
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Tipe Konektor</label>
                <select name="tipe_konektor" required class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-1.5 text-xs font-medium focus:bg-white focus:outline-none focus:ring-2 focus:ring-emerald-500">
                    <option value="" disabled selected>-- Pilih Tipe Konektor --</option>
                    <option value="Type 2 (AC)">Type 2 (AC)</option>
                    <option value="CCS2 (DC Fast Charging)">CCS2 (DC Fast Charging)</option>
                    <option value="CHAdeMO">CHAdeMO</option>
                    <option value="GB/T">GB/T</option>
                </select>
            </div>

            <div class="flex items-center gap-2 p-2.5 rounded-xl bg-emerald-50/70 border border-emerald-200/70">
                <input type="checkbox" name="is_utama" id="is_utama" value="1" class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                <label for="is_utama" class="text-xs text-slate-700 font-semibold cursor-pointer">Jadikan sebagai kendaraan utama</label>
            </div>

            <div class="flex gap-2 justify-end pt-2 border-t border-slate-100">
                <button type="button" onclick="closeTambahModal()" class="px-3 py-1.5 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold rounded-xl text-xs transition cursor-pointer">
                    Batal
                </button>
                <button type="submit" class="px-4 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white font-bold rounded-xl transition text-xs shadow-2xs flex items-center gap-1.5 cursor-pointer">
                    <i class="fa-solid fa-floppy-disk text-[11px]"></i> Simpan Kendaraan
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    function openTambahModal() {
        document.getElementById('tambahModal').classList.remove('hidden');
    }

    function closeTambahModal() {
        document.getElementById('tambahModal').classList.add('hidden');
    }
</script>
@endsection