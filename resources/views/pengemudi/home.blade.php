@extends('layouts.app')
@section('title', 'Beranda Pengemudi')

@section('content')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />

@php
    $driverDisplayName = Auth::check()
        ? (Auth::user()->nama_lengkap ?? Auth::user()->nama ?? Auth::user()->name ?? 'Pengemudi')
        : 'Pengemudi';

    $stationItems = isset($stations) && count($stations) > 0 ? collect($stations) : collect([
        (object)[
            'id' => 0,
            'nama_stasiun' => 'SPKLU PLN Dr. Sutomo (Dekat UKDW)',
            'kota' => 'Yogyakarta',
            'alamat' => 'Jl. Dr. Sutomo No.45, Baciro, Kec. Gondokusuman, Kota Yogyakarta',
            'jarak' => '1.2 km',
            'tarif' => 1650,
            'tersedia' => 2,
            'total_port' => 2,
            'lat' => -7.7868,
            'lng' => 110.3782,
            'tags' => ['CCS2 (Fast)', 'Type 2 (AC)', '50 kW'],
            'chargers' => [
                ['id_charger' => 1, 'type' => 'CCS2 (Fast)', 'tarif' => 1650, 'status' => 'Tersedia'],
                ['id_charger' => 2, 'type' => 'Type 2 (AC)', 'tarif' => 1650, 'status' => 'Tersedia'],
            ]
        ],
        (object)[
            'id' => 1,
            'nama_stasiun' => 'SPKLU PLN UP3 Yogyakarta (Tugu)',
            'kota' => 'Yogyakarta',
            'alamat' => 'Jl. Margo Utomo No.58, Gowongan, Kec. Jetis, Kota Yogyakarta',
            'jarak' => '2.8 km',
            'tarif' => 1870,
            'tersedia' => 3,
            'total_port' => 5,
            'lat' => -7.7891,
            'lng' => 110.3634,
            'tags' => ['CCS2 Ultra Fast', 'CHAdeMO', 'CCS2 Ultra Fast (150 kW)', 'CHAdeMO (50 kW)', 'CCS2 Ultra Fast'],
            'chargers' => [
                ['id_charger' => 3, 'type' => 'CCS2 Ultra Fast (150 kW)', 'tarif' => 1870, 'status' => 'Tersedia'],
                ['id_charger' => 4, 'type' => 'CHAdeMO (50 kW)', 'tarif' => 1870, 'status' => 'Tersedia'],
                ['id_charger' => 5, 'type' => 'CCS2 Ultra Fast', 'tarif' => 1870, 'status' => 'Tersedia'],
            ]
        ],
    ]);

    $totalLokasi = $totalStations ?? $stationItems->count();
    $readyPorts  = $readyPortsCount ?? $stationItems->sum('tersedia');
    $allPorts    = $totalPortsCount ?? $stationItems->sum('total_port');
@endphp

<div class="space-y-2 text-white">

    <!-- HERO BANNER -->
    <div class="rounded-xl bg-gradient-to-r from-[#06241d] via-[#093228] to-[#071c26] border border-emerald-500/25 px-3 py-2 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
        <div class="min-w-0">
            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-emerald-500/15 border border-emerald-400/30 text-emerald-300 text-[9.5px] font-bold">
                <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span> Jaringan SPKLU Aktif
            </span>
            <h1 class="text-sm font-extrabold text-white mt-0.5 leading-tight truncate">
                Halo, {{ $driverDisplayName }}.
            </h1>
            <p class="text-[10.5px] text-slate-300 leading-snug truncate">
                Temukan stasiun pengisian terdekat, pantau ketersediaan port, dan mulai pengisian daya secara instan.
            </p>
        </div>

        <div class="flex items-center gap-1.5 shrink-0">
            <div class="px-2.5 py-1 rounded-lg bg-[#07131d]/90 border border-white/10 text-center min-w-[72px]">
                <span class="text-[8.5px] font-bold uppercase tracking-wider text-slate-400 block">Lokasi SPKLU</span>
                <span class="text-xs font-extrabold text-white block leading-tight mt-0.5">{{ $totalLokasi }}</span>
            </div>
            <div class="px-2.5 py-1 rounded-lg bg-[#07131d]/90 border border-white/10 text-center min-w-[72px]">
                <span class="text-[8.5px] font-bold uppercase tracking-wider text-emerald-400 block">Port Siap</span>
                <span class="text-xs font-extrabold text-emerald-300 block leading-tight mt-0.5">{{ $readyPorts }}<span class="text-[10px] text-slate-400 font-semibold">/{{ $allPorts }}</span></span>
            </div>
        </div>
    </div>

    <!-- PENCARIAN & FILTER CEPAT -->
    <div class="rounded-xl bg-[#0b1322]/90 border border-white/10 p-2 space-y-1.5">
        <form id="stationSearchForm" onsubmit="event.preventDefault(); filterStations();" class="flex items-center gap-1.5">
            <div class="relative flex-1 min-w-0">
                <i class="fa-solid fa-magnifying-glass absolute left-2.5 top-1/2 -translate-y-1/2 text-slate-400 text-[10px]"></i>
                <input id="stationSearchInput" type="text" placeholder="Cari nama stasiun, jalan, atau wilayah kota..."
                       class="w-full pl-7 pr-2.5 py-1 bg-[#060b14] border border-white/10 rounded-lg text-[11px] text-white placeholder-slate-400 focus:outline-none focus:border-emerald-400">
            </div>
            <button type="submit" class="px-2.5 py-1 rounded-lg bg-emerald-500 hover:bg-emerald-400 text-slate-950 font-extrabold text-[10.5px] flex items-center gap-1 shrink-0 cursor-pointer transition">
                <i class="fa-solid fa-magnifying-glass text-[9.5px]"></i>
                <span>Cari Lokasi</span>
            </button>
        </form>

        <div class="flex flex-wrap items-center justify-between gap-1.5 text-[10px]">
            <div class="flex flex-wrap items-center gap-1">
                <span class="text-slate-400 font-semibold mr-0.5">Filter Cepat:</span>
                <button type="button" onclick="setQuickFilter('all', this)" data-filter="all"
                        class="quick-filter-btn px-2 py-0.5 rounded-full bg-emerald-500 text-slate-950 font-extrabold cursor-pointer">
                    Semua Lokasi
                </button>
                <button type="button" onclick="setQuickFilter('available', this)" data-filter="available"
                        class="quick-filter-btn px-2 py-0.5 rounded-full bg-white/[0.06] hover:bg-white/[0.12] text-emerald-300 border border-emerald-400/25 font-semibold cursor-pointer">
                    <i class="fa-solid fa-circle-check text-[9px]"></i> Port Tersedia
                </button>
                <button type="button" onclick="setQuickFilter('fast', this)" data-filter="fast"
                        class="quick-filter-btn px-2 py-0.5 rounded-full bg-white/[0.06] hover:bg-white/[0.12] text-amber-300 border border-amber-400/25 font-semibold cursor-pointer">
                    <i class="fa-solid fa-bolt text-[9px]"></i> Fast / Ultra Fast (≥50 kW)
                </button>
            </div>
            <span class="text-slate-400 hidden sm:inline">Klik kartu atau pin peta untuk memilih port</span>
        </div>
    </div>

    <!-- DAFTAR STASIUN (KIRI) & PETA PERSEBARAN (KANAN) -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-2.5 items-start">

        <!-- Sisi Kiri: Daftar Stasiun SPKLU -->
        <div class="lg:col-span-5 space-y-1.5">
            <div class="flex items-center justify-between px-0.5">
                <h2 class="text-[11px] font-bold text-white flex items-center gap-1">
                    <i class="fa-solid fa-charging-station text-emerald-400 text-[10px]"></i> Daftar Stasiun SPKLU
                </h2>
                <span class="px-1.5 py-0.2 rounded bg-white/[0.07] border border-white/10 text-[9.5px] font-bold text-slate-300">
                    {{ $totalLokasi }} Lokasi
                </span>
            </div>

            <div id="stationCardsContainer" class="space-y-1.5 max-h-[245px] overflow-y-auto pr-0.5">
                @foreach($stationItems as $idx => $st)
                @php
                    $stName    = $st->nama_stasiun ?? $st->name ?? 'SPKLU';
                    $stCity    = $st->kota ?? 'Yogyakarta';
                    $stAddr    = $st->alamat ?? $st->address ?? '-';
                    $stTarif   = $st->tarif ?? 1650;
                    $stAvail   = $st->tersedia ?? 1;
                    $stTotal   = $st->total_port ?? max($stAvail, 1);
                    $stTags    = $st->tags ?? ['CCS2'];
                    $stRatio   = $stTotal > 0 ? min(100, round(($stAvail / $stTotal) * 100)) : 0;
                    $isFastSt  = collect($stTags)->contains(fn($t) => str_contains(strtolower($t), 'fast') || str_contains(strtolower($t), 'kw'));
                @endphp
                <div onclick="showStationDetail({{ $idx }})"
                     data-name="{{ strtolower($stName . ' ' . $stAddr . ' ' . $stCity) }}"
                     data-available="{{ $stAvail > 0 ? '1' : '0' }}"
                     data-fast="{{ $isFastSt ? '1' : '0' }}"
                     class="station-card rounded-xl bg-[#0e1729]/95 hover:bg-[#132038] border border-white/10 hover:border-emerald-400/50 p-2.5 transition cursor-pointer space-y-1.5">
                    <div class="flex items-start justify-between gap-2">
                        <div class="flex items-start gap-2 min-w-0">
                            <div class="w-6 h-6 rounded-lg bg-emerald-500/15 border border-emerald-400/30 text-emerald-300 flex items-center justify-center text-[10px] shrink-0 mt-0.5">
                                <i class="fa-solid fa-bolt"></i>
                            </div>
                            <div class="min-w-0 leading-tight">
                                <h3 class="text-[11px] font-extrabold text-white truncate">{{ $stName }}</h3>
                                <p class="text-[9.5px] text-slate-400 truncate mt-0.5">
                                    <i class="fa-solid fa-location-dot text-rose-400 mr-0.5"></i>{{ $stAddr }}
                                </p>
                            </div>
                        </div>
                        <span class="px-1.5 py-0.5 rounded bg-white/[0.06] border border-white/10 text-[9px] font-semibold text-slate-300 shrink-0">
                            {{ $stCity }}
                        </span>
                    </div>

                    <div class="flex items-center justify-between gap-2">
                        <div class="flex flex-wrap items-center gap-1 min-w-0">
                            @foreach(array_slice($stTags, 0, 3) as $tag)
                                <span class="px-1.5 py-0.2 rounded bg-white/[0.06] border border-white/10 text-[8.5px] font-semibold text-slate-200">
                                    {{ $tag }}
                                </span>
                            @endforeach
                            @if(count($stTags) > 3)
                                <span class="px-1.5 py-0.2 rounded bg-amber-500/15 text-amber-300 text-[8.5px] font-bold">
                                    +{{ count($stTags) - 3 }} lagi
                                </span>
                            @endif
                        </div>
                        <span class="text-[10px] font-extrabold text-emerald-300 shrink-0">
                            Rp {{ number_format($stTarif, 0, ',', '.') }}<span class="text-[8.5px] text-slate-400 font-normal">/kWh</span>
                        </span>
                    </div>

                    <div class="pt-1 border-t border-white/10 space-y-1">
                        <div class="flex items-center justify-between text-[9.5px]">
                            <span class="text-emerald-300 font-semibold">
                                <i class="fa-solid fa-plug text-[8.5px]"></i> {{ $stAvail }} dari {{ $stTotal }} Konektor Tersedia
                            </span>
                            <span class="text-emerald-400 font-bold">Pilih Port &rarr;</span>
                        </div>
                        <div class="w-full h-1 rounded-full bg-white/10 overflow-hidden">
                            <div class="h-full bg-emerald-400 rounded-full" style="width: {{ $stRatio }}%"></div>
                        </div>
                    </div>
                </div>
                @endforeach
            </div>
        </div>

        <!-- Sisi Kanan: Peta Persebaran SPKLU -->
        <div class="lg:col-span-7 rounded-xl bg-[#0e1729]/95 border border-white/10 p-2 ev-map-frame">
            <div class="flex items-center justify-between mb-1.5 px-0.5">
                <h2 class="text-[11px] font-bold text-white flex items-center gap-1.5">
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span>
                    <span>Peta Persebaran SPKLU</span>
                </h2>
                <button type="button" onclick="resetMapView()" class="px-2 py-0.5 rounded-full bg-white/[0.06] hover:bg-white/[0.12] border border-white/10 text-[9.5px] font-semibold text-slate-200 flex items-center gap-1 cursor-pointer transition">
                    <i class="fa-solid fa-rotate-right text-[8.5px]"></i>
                    <span>Reset Tampilan</span>
                </button>
            </div>

            <div id="map" class="w-full h-[210px] lg:h-[225px] rounded-xl z-10 border border-white/10"></div>
        </div>

    </div>

</div>

<!-- MODAL DETAIL STASIUN -->
<div id="stationModal" class="fixed inset-0 bg-black/75 backdrop-blur-xs z-50 flex items-center justify-center hidden p-3">
    <div class="bg-[#0d1424] rounded-2xl max-w-md w-full overflow-hidden shadow-2xl border border-white/15 text-white">
        <div class="p-3.5 border-b border-white/10 flex justify-between items-start gap-2">
            <div class="flex items-start gap-2 min-w-0">
                <div class="w-8 h-8 rounded-lg bg-emerald-500/15 border border-emerald-400/30 text-emerald-300 flex items-center justify-center text-xs shrink-0">
                    <i class="fa-solid fa-charging-station"></i>
                </div>
                <div class="min-w-0">
                    <span id="modalBadge" class="text-[9px] bg-emerald-500/15 text-emerald-300 border border-emerald-400/25 font-bold px-1.5 py-0.2 rounded">Yogyakarta</span>
                    <h3 id="modalTitle" class="text-xs font-extrabold text-white mt-0.5 truncate">SPKLU</h3>
                    <p id="modalAddress" class="text-[10px] text-slate-400 mt-0.5 truncate">-</p>
                </div>
            </div>
            <button type="button" onclick="closeModal()" class="text-slate-400 hover:text-white bg-white/[0.06] p-1 rounded-lg cursor-pointer">
                <i class="fa-solid fa-xmark text-xs"></i>
            </button>
        </div>

        <div class="p-3.5 space-y-2.5 max-h-[65vh] overflow-y-auto">
            <div class="flex justify-between items-center text-[10.5px] pb-1.5 border-b border-white/10">
                <span class="text-slate-400">Status Stasiun:</span>
                <span id="modalStatusText" class="font-bold text-emerald-400">Aktif</span>
            </div>
            <div>
                <h4 class="text-[10px] font-bold text-slate-200 uppercase tracking-wider mb-1.5">Pilih Tipe Konektor:</h4>
                <div id="modalChargersList" class="space-y-1.5"></div>
            </div>
        </div>
    </div>
</div>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
    const stationsData = @json($stationItems->values()->map(function ($st, $i) {
        $name = $st->nama_stasiun ?? $st->name ?? 'SPKLU';
        $addr = $st->alamat ?? $st->address ?? '-';
        $city = $st->kota ?? 'Yogyakarta';
        $tarif = $st->tarif ?? 1650;
        $chargers = $st->chargers ?? [
            ['id_charger' => $i + 1, 'type' => $st->tags[0] ?? 'CCS2', 'tarif' => $tarif, 'status' => ($st->tersedia ?? 1) > 0 ? 'Tersedia' : 'Terpakai']
        ];
        return [
            'id' => $i,
            'name' => $name,
            'address' => $addr,
            'badge' => $city,
            'statusText' => 'Aktif',
            'lat' => (float)($st->lat ?? $st->latitude ?? -7.7829),
            'lng' => (float)($st->lng ?? $st->longitude ?? 110.3788),
            'chargers' => $chargers,
        ];
    }));

    let map;
    window.map = null;
    let markers = [];
    let currentFilter = 'all';

    function pilihKonektor(stasiunNama, tipeKonektor, tarif, idCharger) {
        const baseUrl = "{{ route('charging.confirm') }}";
        const url = `${baseUrl}?stasiun=${encodeURIComponent(stasiunNama)}&konektor=${encodeURIComponent(tipeKonektor)}&tarif=${tarif}&id_charger=${idCharger}`;
        window.location.href = url;
    }

    function setQuickFilter(mode, btn) {
        currentFilter = mode;
        document.querySelectorAll('.quick-filter-btn').forEach(el => {
            el.className = 'quick-filter-btn px-2 py-0.5 rounded-full bg-white/[0.06] hover:bg-white/[0.12] text-slate-300 border border-white/10 font-semibold cursor-pointer';
        });
        if (btn) {
            btn.className = 'quick-filter-btn px-2 py-0.5 rounded-full bg-emerald-500 text-slate-950 font-extrabold cursor-pointer';
        }
        filterStations();
    }

    function filterStations() {
        const q = (document.getElementById('stationSearchInput')?.value || '').toLowerCase().trim();
        document.querySelectorAll('.station-card').forEach(card => {
            const nameMatch = !q || (card.dataset.name || '').includes(q);
            const availMatch = currentFilter !== 'available' || card.dataset.available === '1';
            const fastMatch = currentFilter !== 'fast' || card.dataset.fast === '1';
            card.classList.toggle('hidden', !(nameMatch && availMatch && fastMatch));
        });
    }

    function resetMapView() {
        if (map) {
            map.setView([-7.7829, 110.3788], 13);
            map.invalidateSize();
        }
    }

    document.addEventListener("DOMContentLoaded", function () {
        map = L.map('map').setView([-7.7829, 110.3788], 13);
        window.map = map;

        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '&copy; OpenStreetMap contributors'
        }).addTo(map);

        stationsData.forEach((st, index) => {
            const marker = L.marker([st.lat, st.lng]).addTo(map);
            marker.bindPopup(`
                <div style="font-family: sans-serif; cursor: pointer;" onclick="showStationDetail(${index})">
                    <strong style="color: #065f46; font-size: 11px;">${st.name}</strong><br>
                    <span style="font-size: 10px; color: #4b5563;">Klik untuk pilih port →</span>
                </div>
            `);
            markers.push(marker);
        });

        setTimeout(() => map.invalidateSize(), 150);
    });

    function showStationDetail(index) {
        const st = stationsData[index];
        if (!st) return;

        document.getElementById('modalTitle').innerText = st.name;
        document.getElementById('modalAddress').innerText = st.address;
        document.getElementById('modalBadge').innerText = st.badge;
        document.getElementById('modalStatusText').innerText = st.statusText;

        let chargersHTML = '';
        (st.chargers || []).forEach(c => {
            const isAvailable = c.status === 'Tersedia';
            const cleanStation = String(st.name).replace(/'/g, "\\'");
            const cleanType = String(c.type).replace(/'/g, "\\'");
            const badgeCls = isAvailable ? 'bg-emerald-500/15 text-emerald-300' : 'bg-amber-500/15 text-amber-300';

            chargersHTML += `
                <div class="p-2 bg-white/[0.04] rounded-xl border border-white/10 flex items-center justify-between gap-2">
                    <div class="min-w-0">
                        <h5 class="font-bold text-white text-[11px] truncate">${c.type}</h5>
                        <div class="flex items-center gap-1.5 mt-0.5">
                            <span class="text-[10px] font-bold text-emerald-300">Rp ${parseInt(c.tarif || 1650).toLocaleString('id-ID')}/kWh</span>
                            <span class="text-[9px] font-semibold px-1.5 py-0.2 rounded ${badgeCls}">${c.status}</span>
                        </div>
                    </div>
                    ${isAvailable
                        ? `<button type="button" onclick="pilihKonektor('${cleanStation}', '${cleanType}', ${c.tarif || 1650}, ${c.id_charger || 1})"
                               class="px-2.5 py-1 bg-emerald-500 hover:bg-emerald-400 text-slate-950 font-extrabold text-[10px] rounded-lg cursor-pointer shrink-0">Pilih</button>`
                        : `<span class="text-[9.5px] font-bold text-slate-400 shrink-0">Terpakai</span>`
                    }
                </div>
            `;
        });

        document.getElementById('modalChargersList').innerHTML = chargersHTML;
        if (map && markers[index]) {
            map.setView([st.lat, st.lng], 15);
            markers[index].openPopup();
        }
        document.getElementById('stationModal').classList.remove('hidden');
    }

    function closeModal() {
        document.getElementById('stationModal').classList.add('hidden');
    }
</script>
@endsection