@extends('layouts.app')
@section('title', 'Beranda Pengemudi')

@section('content')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

@php
    $totalLokasi = count($stasiuns);
    $totalKonektorTersedia = collect($stasiuns)->sum(fn($s) => collect($s->konektors)->where('status', 'Tersedia')->count());
    $totalKonektorSemua = collect($stasiuns)->sum(fn($s) => count($s->konektors));
@endphp

<div class="space-y-2.5">

    <!-- Hero Banner Pengemudi -->
    <div class="relative overflow-hidden bg-gradient-to-br from-slate-900 via-slate-800 to-emerald-950 rounded-xl px-4 py-3 text-white shadow-2xs border border-slate-800">
        <div class="absolute -right-10 -top-10 w-36 h-36 rounded-full bg-emerald-500/15 blur-2xl pointer-events-none"></div>
        <div class="relative flex flex-col md:flex-row md:items-center justify-between gap-2.5">
            <div class="min-w-0">
                <div class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-full bg-emerald-500/15 border border-emerald-400/30 text-emerald-300 text-[9.5px] font-bold">
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse"></span>
                    <span>Jaringan SPKLU Aktif</span>
                </div>
                <h1 class="text-sm sm:text-base font-extrabold mt-1 tracking-tight truncate">
                    Halo, {{ auth()->user()->nama_lengkap ?? 'Pengemudi EV' }}
                </h1>
                <p class="text-[11px] text-slate-300 mt-0.5 truncate">
                    Temukan stasiun pengisian terdekat, pantau ketersediaan port, dan mulai pengisian daya secara instan.
                </p>
            </div>

            <!-- Ringkasan Cepat Jaringan -->
            <div class="flex items-center gap-2 shrink-0">
                <div class="bg-white/10 backdrop-blur-xs border border-white/10 rounded-lg px-3 py-1 text-center">
                    <p class="text-[8.5px] uppercase tracking-wider text-slate-300 font-semibold">Lokasi SPKLU</p>
                    <p class="text-xs sm:text-sm font-extrabold text-white">{{ $totalLokasi }}</p>
                </div>
                <div class="bg-emerald-500/15 backdrop-blur-xs border border-emerald-400/30 rounded-lg px-3 py-1 text-center">
                    <p class="text-[8.5px] uppercase tracking-wider text-emerald-300 font-semibold">Port Siap</p>
                    <p class="text-xs sm:text-sm font-extrabold text-emerald-300">{{ $totalKonektorTersedia }}<span class="text-[10px] font-medium text-emerald-200/70">/{{ $totalKonektorSemua }}</span></p>
                </div>
            </div>
        </div>
    </div>

    <!-- Search Bar & Filter Cepat -->
    <div class="bg-white px-3.5 py-2.5 rounded-xl border border-slate-200/80 shadow-2xs space-y-2">
        <form action="{{ route('dashboard') }}" method="GET" class="flex flex-col sm:flex-row gap-2">
            <div class="relative flex-1">
                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">
                    <i class="fa-solid fa-magnifying-glass text-[10.5px]"></i>
                </div>
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari nama stasiun, jalan, atau wilayah kota..."
                       class="w-full pl-8 pr-3 py-1.5 bg-slate-50 border border-slate-200 rounded-lg focus:bg-white focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 focus:outline-none text-xs placeholder-slate-400 transition">
            </div>
            <div class="flex gap-1.5">
                <button type="submit" class="flex-1 sm:flex-initial px-3.5 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white font-bold rounded-lg shadow-2xs transition text-[11px] flex items-center justify-center gap-1.5 cursor-pointer">
                    <i class="fa-solid fa-search text-[10px]"></i> Cari Lokasi
                </button>
                @if(request('search'))
                    <a href="{{ route('dashboard') }}" class="px-3 py-1.5 bg-slate-100 hover:bg-slate-200 text-slate-600 font-bold rounded-lg text-[11px] flex items-center justify-center transition">
                        Reset
                    </a>
                @endif
            </div>
        </form>

        <!-- Chip Filter Instan (Client-side) -->
        <div class="flex flex-wrap items-center justify-between gap-2 pt-1.5 border-t border-slate-100">
            <div class="flex flex-wrap items-center gap-1.5">
                <span class="text-[10px] font-semibold text-slate-400 mr-0.5">Filter Cepat:</span>
                <button type="button" onclick="filterStationCards('all', this)" class="filter-chip px-2.5 py-0.5 rounded-lg text-[10px] font-bold bg-emerald-600 text-white transition cursor-pointer">
                    Semua Lokasi
                </button>
                <button type="button" onclick="filterStationCards('available', this)" class="filter-chip px-2.5 py-0.5 rounded-lg text-[10px] font-semibold bg-slate-100 text-slate-600 hover:bg-slate-200 transition cursor-pointer">
                    <i class="fa-solid fa-circle-check text-emerald-500 mr-1"></i> Port Tersedia
                </button>
                <button type="button" onclick="filterStationCards('fast', this)" class="filter-chip px-2.5 py-0.5 rounded-lg text-[10px] font-semibold bg-slate-100 text-slate-600 hover:bg-slate-200 transition cursor-pointer">
                    <i class="fa-solid fa-bolt text-amber-500 mr-1"></i> Fast / Ultra Fast (&ge;50 kW)
                </button>
            </div>
            <span id="routeStatusHint" class="text-[10px] text-slate-400 font-medium hidden sm:inline">
                Klik kartu atau pin peta untuk memilih port
            </span>
        </div>
    </div>

    <!-- Split Layout: Daftar Stasiun (Kiri) & Peta Interaktif (Kanan) -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-3 items-start">

        <!-- Kolom Kiri: Daftar Stasiun -->
        <div class="lg:col-span-5 space-y-2 max-h-[50vh] lg:max-h-[52vh] overflow-y-auto pr-1">
            <div class="flex items-center justify-between px-0.5">
                <h2 class="font-extrabold text-slate-800 text-xs flex items-center gap-1.5">
                    <i class="fa-solid fa-charging-station text-emerald-600 text-[11px]"></i>
                    <span>Daftar Stasiun SPKLU</span>
                </h2>
                <span id="visibleStationCount" class="text-[10px] px-2 py-0.5 bg-slate-200/80 text-slate-700 font-bold rounded-full">{{ count($stasiuns) }} Lokasi</span>
            </div>

            @php $isEmpty = true; @endphp

            @foreach($stasiuns as $stasiun)
                @php
                    $isEmpty = false;
                    $konektors = collect($stasiun->konektors);
                    $availableCount = $konektors->where('status', 'Tersedia')->count();
                    $totalPorts = $konektors->count();
                    $maxPower = (int) ($konektors->max('daya_kw') ?? 0);
                    $minPrice = $konektors->min('harga_per_kwh');
                    $connectorTypes = $konektors->pluck('tipe_konektor')->filter()->unique()->values();
                    $percentReady = $totalPorts > 0 ? round(($availableCount / $totalPorts) * 100) : 0;
                @endphp
                <div class="station-card group bg-white rounded-xl border border-slate-200/80 p-2.5 shadow-2xs hover:shadow-sm hover:border-emerald-500 transition-all cursor-pointer"
                     data-available="{{ $availableCount > 0 ? '1' : '0' }}"
                     data-fast="{{ $maxPower >= 50 ? '1' : '0' }}"
                     onclick="showDetail({{ json_encode($stasiun) }})">

                    <!-- Header Kartu -->
                    <div class="flex justify-between items-start gap-2">
                        <div class="flex items-start gap-2 min-w-0">
                            <div class="w-7 h-7 rounded-lg {{ $availableCount > 0 ? 'bg-emerald-50 text-emerald-600 border-emerald-200/80' : 'bg-slate-100 text-slate-400 border-slate-200' }} border flex items-center justify-center shrink-0 mt-0.5 group-hover:bg-emerald-600 group-hover:text-white transition">
                                <i class="fa-solid fa-charging-station text-[11px]"></i>
                            </div>
                            <div class="min-w-0">
                                <h3 class="font-bold text-slate-900 text-xs leading-snug truncate group-hover:text-emerald-700 transition">
                                    {{ $stasiun->nama_stasiun }}
                                </h3>
                                <p class="text-[10px] text-slate-500 mt-0.5 flex items-center gap-1">
                                    <i class="fa-solid fa-location-dot text-rose-500 shrink-0 text-[9.5px]"></i>
                                    <span class="truncate">{{ $stasiun->alamat }}</span>
                                </p>
                            </div>
                        </div>
                        <span class="text-[9px] font-bold px-1.5 py-0.5 rounded bg-slate-100 text-slate-700 border border-slate-200/80 shrink-0">
                            {{ $stasiun->kota }}
                        </span>
                    </div>

                    <!-- Tag Konektor & Tarif -->
                    <div class="mt-1.5 flex flex-wrap items-center justify-between gap-1.5">
                        <div class="flex flex-wrap items-center gap-1">
                            @forelse($connectorTypes->take(3) as $type)
                                <span class="text-[9px] font-bold px-1.5 py-0.5 rounded bg-emerald-50/80 text-emerald-700 border border-emerald-200/60">
                                    {{ $type }}
                                </span>
                            @empty
                                <span class="text-[9px] font-medium px-1.5 py-0.5 rounded bg-slate-100 text-slate-400">
                                    Belum ada port
                                </span>
                            @endforelse
                            @if($connectorTypes->count() > 3)
                                <span class="text-[9px] font-bold px-1.5 py-0.5 rounded bg-slate-100 text-slate-600">
                                    +{{ $connectorTypes->count() - 3 }}
                                </span>
                            @endif
                            @if($maxPower > 0)
                                <span class="text-[9px] font-bold px-1.5 py-0.5 rounded bg-amber-50 text-amber-700 border border-amber-200/60">
                                    <i class="fa-solid fa-bolt text-[8px]"></i> {{ $maxPower }} kW
                                </span>
                            @endif
                        </div>

                        @if($minPrice)
                            <span class="text-[10px] font-extrabold text-slate-700 shrink-0">
                                Rp {{ number_format($minPrice, 0, ',', '.') }}<span class="text-[8.5px] font-normal text-slate-400">/kWh</span>
                            </span>
                        @endif
                    </div>

                    <!-- Progress Ketersediaan & CTA -->
                    <div class="mt-1.5 pt-1.5 border-t border-slate-100">
                        <div class="flex justify-between items-center gap-2 text-[10px] mb-1">
                            <span class="font-semibold {{ $availableCount > 0 ? 'text-emerald-700' : 'text-slate-400' }} truncate">
                                <i class="fa-solid fa-plug mr-1 text-[9px]"></i>
                                {{ $availableCount }} dari {{ $totalPorts }} Konektor Tersedia
                            </span>
                            <div class="flex items-center gap-2 shrink-0">
                                <button type="button"
                                        onclick="event.stopPropagation(); bukaRuteGoogleMaps({{ json_encode($stasiun) }});"
                                        title="Buka rute ke Google Maps"
                                        class="text-[10px] font-bold text-sky-600 hover:text-sky-700 inline-flex items-center gap-0.5 cursor-pointer">
                                    <i class="fa-solid fa-diamond-turn-right text-[9px]"></i> Rute
                                </button>
                                <span class="text-[10px] font-bold text-emerald-600 group-hover:translate-x-0.5 transition inline-flex items-center gap-1">
                                    Pilih Port <i class="fa-solid fa-arrow-right text-[8.5px]"></i>
                                </span>
                            </div>
                        </div>
                        <div class="w-full h-1 bg-slate-100 rounded-full overflow-hidden">
                            <div class="h-full rounded-full {{ $availableCount > 0 ? 'bg-emerald-500' : 'bg-slate-300' }}" style="width: {{ $percentReady }}%"></div>
                        </div>
                    </div>
                </div>
            @endforeach

            @if($isEmpty)
                <div class="bg-white rounded-xl border border-slate-200 p-6 text-center text-slate-400">
                    <div class="w-9 h-9 rounded-xl bg-slate-100 text-slate-300 flex items-center justify-center text-base mx-auto mb-2">
                        <i class="fa-solid fa-charging-station"></i>
                    </div>
                    <p class="text-xs font-bold text-slate-600">Stasiun pengisian tidak ditemukan</p>
                    <p class="text-[10.5px] text-slate-400 mt-0.5">Coba gunakan kata kunci lokasi atau nama stasiun lainnya.</p>
                </div>
            @endif
        </div>

        <!-- Kolom Kanan: Peta Interaktif -->
        <div class="lg:col-span-7">
            <div class="bg-white rounded-xl border border-slate-200/80 shadow-2xs overflow-hidden">
                <div class="px-3 py-1.5 bg-slate-50 border-b border-slate-200/80 flex items-center justify-between gap-2">
                    <div class="flex items-center gap-1.5 min-w-0">
                        <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse shrink-0"></span>
                        <span class="text-[11px] font-bold text-slate-700 truncate">Peta Persebaran SPKLU</span>
                        <span id="mapRouteBadge" class="hidden text-[9.5px] font-bold px-2 py-0.5 rounded-full bg-sky-50 text-sky-700 border border-sky-200 truncate"></span>
                    </div>
                    <button type="button" onclick="resetMapView()" class="px-2 py-0.5 rounded-lg bg-white hover:bg-slate-100 border border-slate-200 text-[10px] font-bold text-slate-600 transition flex items-center gap-1 cursor-pointer shrink-0">
                        <i class="fa-solid fa-crosshairs text-emerald-600 text-[9.5px]"></i> Reset Tampilan
                    </button>
                </div>
                <div class="p-1.5">
                    <div id="map" class="w-full h-[46vh] lg:h-[48vh] rounded-lg z-10"></div>
                </div>
            </div>
        </div>

    </div>

</div>

<!-- MODAL DETAIL STASIUN -->
<div id="detailModal" class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs z-50 flex items-center justify-center p-4 hidden">
    <div class="bg-white rounded-2xl max-w-md w-full overflow-hidden shadow-2xl border border-slate-200 relative">

        <!-- Header Modal -->
        <div class="bg-gradient-to-r from-slate-900 to-emerald-950 p-4 text-white relative">
            <button onclick="closeModal()" class="absolute top-3.5 right-3.5 w-7 h-7 rounded-full bg-white/10 hover:bg-white/20 text-white flex items-center justify-center transition cursor-pointer">
                <i class="fa-solid fa-xmark text-xs"></i>
            </button>

            <div class="flex items-start gap-3 pr-8">
                <div class="w-10 h-10 rounded-xl bg-emerald-500/20 border border-emerald-400/30 text-emerald-300 flex items-center justify-center text-base shrink-0">
                    <i class="fa-solid fa-charging-station"></i>
                </div>
                <div class="min-w-0">
                    <div class="flex items-center gap-1.5 flex-wrap">
                        <span id="modalKota" class="text-[9.5px] font-bold px-2 py-0.5 rounded bg-emerald-500/20 text-emerald-300 border border-emerald-400/30"></span>
                        <span id="modalStatus" class="text-[9.5px] font-bold px-2 py-0.5 rounded bg-white/10 text-emerald-200"></span>
                    </div>
                    <h3 id="modalNama" class="font-extrabold text-white text-sm sm:text-base leading-snug mt-1 truncate"></h3>
                </div>
            </div>
        </div>

        <!-- Body Modal -->
        <div class="p-4 space-y-3">
            <div class="bg-slate-50 p-2.5 rounded-xl border border-slate-200/70 text-[11px] text-slate-600 flex items-start justify-between gap-2">
                <div class="flex items-start gap-2 min-w-0">
                    <i class="fa-solid fa-location-dot text-rose-500 mt-0.5 shrink-0"></i>
                    <p id="modalAlamat" class="leading-snug"></p>
                </div>
                <button type="button" id="modalRouteBtn" class="px-2.5 py-1.5 bg-sky-50 hover:bg-sky-100 text-sky-700 border border-sky-200 font-bold rounded-lg text-[10.5px] transition flex items-center gap-1 shrink-0 cursor-pointer">
                    <i class="fa-solid fa-diamond-turn-right text-[10px]"></i>
                    <span>Google Maps</span>
                </button>
            </div>

            <div>
                <div class="flex items-center justify-between mb-2">
                    <h4 class="font-extrabold text-slate-800 text-[11px] uppercase tracking-wider">Pilih Unit & Tipe Konektor</h4>
                    <span class="text-[10.5px] text-slate-400">Tarif per kWh</span>
                </div>
                <div id="modalKonektors" class="space-y-2 max-h-56 overflow-y-auto pr-1"></div>
            </div>

            <div class="pt-1">
                <button onclick="closeModal()" class="w-full py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold rounded-xl text-xs transition cursor-pointer">
                    Tutup Jendela
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Script Leaflet, Rute Google Maps & Modal Logic -->
<script>
    const confirmBaseUrl = "{{ route('charging.confirm') }}";

    function pilihKonektor(btn) {
        const stasiun   = btn.getAttribute('data-stasiun');
        const konektor  = btn.getAttribute('data-konektor');
        const tarif     = btn.getAttribute('data-tarif');
        const idCharger = btn.getAttribute('data-charger');

        const params = new URLSearchParams({
            stasiun: stasiun,
            konektor: konektor,
            tarif: tarif,
            id_charger: idCharger
        });

        window.location.href = `${confirmBaseUrl}?${params.toString()}`;
    }

    function filterStationCards(mode, btnEl) {
        document.querySelectorAll('.filter-chip').forEach(chip => {
            chip.className = 'filter-chip px-2.5 py-0.5 rounded-lg text-[10px] font-semibold bg-slate-100 text-slate-600 hover:bg-slate-200 transition cursor-pointer';
        });
        btnEl.className = 'filter-chip px-2.5 py-0.5 rounded-lg text-[10px] font-bold bg-emerald-600 text-white transition cursor-pointer';

        let shown = 0;
        document.querySelectorAll('.station-card').forEach(card => {
            const isAvail = card.getAttribute('data-available') === '1';
            const isFast  = card.getAttribute('data-fast') === '1';

            let visible = true;
            if (mode === 'available') visible = isAvail;
            if (mode === 'fast') visible = isFast;

            card.style.display = visible ? '' : 'none';
            if (visible) shown++;
        });

        const countBadge = document.getElementById('visibleStationCount');
        if (countBadge) countBadge.innerText = `${shown} Lokasi`;
    }

    const defaultLat = -7.7829;
    const defaultLng = 110.3670;
    const map = L.map('map').setView([defaultLat, defaultLng], 13);
    window.map = map;

    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '&copy; OpenStreetMap contributors'
    }).addTo(map);

    let driverMarker = null;
    let routePreviewLine = null;

    function hitungJarakKm(lat1, lon1, lat2, lon2) {
        const toRad = (v) => (v * Math.PI) / 180;
        const R = 6371;
        const dLat = toRad(lat2 - lat1);
        const dLon = toRad(lon2 - lon1);
        const a = Math.sin(dLat / 2) ** 2 +
                  Math.cos(toRad(lat1)) * Math.cos(toRad(lat2)) * Math.sin(dLon / 2) ** 2;
        return 2 * R * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
    }

    function updateMapRoutePreview(userLat, userLng, destLat, destLng, stasiunNama) {
        if (!map) return;

        if (driverMarker) {
            map.removeLayer(driverMarker);
        }
        if (routePreviewLine) {
            map.removeLayer(routePreviewLine);
        }

        driverMarker = L.circleMarker([userLat, userLng], {
            radius: 7,
            color: '#0284c7',
            weight: 2,
            fillColor: '#38bdf8',
            fillOpacity: 0.9
        }).addTo(map).bindPopup('Lokasi Anda Saat Ini');

        routePreviewLine = L.polyline([[userLat, userLng], [destLat, destLng]], {
            color: '#0284c7',
            weight: 3,
            dashArray: '6, 6'
        }).addTo(map);

        map.fitBounds(routePreviewLine.getBounds(), { padding: [30, 30] });

        const jarakKm = hitungJarakKm(userLat, userLng, destLat, destLng).toFixed(1);
        const badge = document.getElementById('mapRouteBadge');
        if (badge) {
            badge.textContent = `Rute ke ${stasiunNama} (±${jarakKm} km)`;
            badge.classList.remove('hidden');
        }
    }

    function buatUrlGoogleMaps(stasiun, originCoords = null) {
        const hasCoords = stasiun.latitude !== null && stasiun.latitude !== undefined &&
                          stasiun.longitude !== null && stasiun.longitude !== undefined &&
                          stasiun.latitude !== '' && stasiun.longitude !== '';

        const destination = hasCoords
            ? `${Number(stasiun.latitude)},${Number(stasiun.longitude)}`
            : `${stasiun.nama_stasiun || ''} ${stasiun.alamat || ''} ${stasiun.kota || ''}`.trim();

        const params = new URLSearchParams({
            api: '1',
            destination: destination,
            travelmode: 'driving'
        });

        if (originCoords && typeof originCoords.lat === 'number' && typeof originCoords.lng === 'number') {
            params.set('origin', `${originCoords.lat},${originCoords.lng}`);
        }

        return `https://www.google.com/maps/dir/?${params.toString()}`;
    }

    function bukaRuteGoogleMaps(stasiun) {
        if (!stasiun) return;

        const hasDestCoords = stasiun.latitude !== null && stasiun.latitude !== undefined &&
                              stasiun.longitude !== null && stasiun.longitude !== undefined &&
                              stasiun.latitude !== '' && stasiun.longitude !== '';

        const bukaTabBaru = (url) => {
            window.open(url, '_blank', 'noopener,noreferrer');
        };

        if (!navigator.geolocation) {
            bukaTabBaru(buatUrlGoogleMaps(stasiun, null));
            return;
        }

        navigator.geolocation.getCurrentPosition(
            function (pos) {
                const userLat = pos.coords.latitude;
                const userLng = pos.coords.longitude;

                if (hasDestCoords) {
                    updateMapRoutePreview(
                        userLat,
                        userLng,
                        Number(stasiun.latitude),
                        Number(stasiun.longitude),
                        stasiun.nama_stasiun || 'SPKLU'
                    );
                }

                bukaTabBaru(buatUrlGoogleMaps(stasiun, { lat: userLat, lng: userLng }));
            },
            function () {
                bukaTabBaru(buatUrlGoogleMaps(stasiun, null));
            },
            { enableHighAccuracy: true, timeout: 4500, maximumAge: 60000 }
        );
    }

    function resetMapView() {
        if (routePreviewLine) {
            map.removeLayer(routePreviewLine);
            routePreviewLine = null;
        }
        if (driverMarker) {
            map.removeLayer(driverMarker);
            driverMarker = null;
        }
        const badge = document.getElementById('mapRouteBadge');
        if (badge) {
            badge.textContent = '';
            badge.classList.add('hidden');
        }
        map.flyTo([defaultLat, defaultLng], 13, { duration: 0.8 });
    }

    const stasiuns = @json($stasiuns);
    const markers = {};

    stasiuns.forEach(stasiun => {
        if (stasiun.latitude && stasiun.longitude) {
            const marker = L.marker([stasiun.latitude, stasiun.longitude]).addTo(map);

            const popupContent = `
                <div style="padding: 2px; font-family: 'Plus Jakarta Sans', sans-serif;">
                    <b style="font-size: 12px; color: #0f172a;">${stasiun.nama_stasiun}</b><br>
                    <span style="font-size: 10.5px; color: #64748b;">${stasiun.alamat}</span>
                </div>
            `;

            marker.bindPopup(popupContent);
            markers[stasiun.nama_stasiun] = marker;

            marker.on('click', function() {
                showDetail(stasiun);
            });
        }
    });

    setTimeout(() => map.invalidateSize(), 150);

    function showDetail(stasiun) {
        if (stasiun.latitude && stasiun.longitude) {
            map.flyTo([stasiun.latitude, stasiun.longitude], 16, { duration: 0.9 });
        }
        if (markers[stasiun.nama_stasiun]) {
            markers[stasiun.nama_stasiun].openPopup();
        }

        document.getElementById('modalNama').innerText = stasiun.nama_stasiun;
        document.getElementById('modalKota').innerText = stasiun.kota;
        document.getElementById('modalAlamat').innerText = stasiun.alamat;
        document.getElementById('modalStatus').innerText = stasiun.status;

        const modalRouteBtn = document.getElementById('modalRouteBtn');
        if (modalRouteBtn) {
            modalRouteBtn.onclick = function () {
                bukaRuteGoogleMaps(stasiun);
            };
        }

        const konektorContainer = document.getElementById('modalKonektors');
        konektorContainer.innerHTML = '';

        if (stasiun.konektors && stasiun.konektors.length > 0) {
            stasiun.konektors.forEach(k => {
                const isAvailable = k.status === 'Tersedia';
                const statusBg = isAvailable
                    ? 'bg-emerald-100 text-emerald-700 border border-emerald-200'
                    : (k.status === 'Terpakai'
                        ? 'bg-amber-100 text-amber-700 border border-amber-200'
                        : 'bg-rose-100 text-rose-700 border border-rose-200');

                const idCharger = k.id_charger ?? k.id ?? 1;
                const labelKonektor = `${k.tipe_konektor} (${k.daya_kw} kW)`;

                const wrapper = document.createElement('div');
                wrapper.className = `flex items-center justify-between p-2.5 rounded-xl border text-xs transition ${isAvailable ? 'bg-white border-slate-200 hover:border-emerald-400 shadow-2xs' : 'bg-slate-50 border-slate-200/70 opacity-80'}`;

                const infoDiv = document.createElement('div');
                infoDiv.innerHTML = `
                    <div class="flex items-center gap-1.5">
                        <span class="font-extrabold text-slate-800 text-xs">${k.tipe_konektor}</span>
                        <span class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-600 font-bold text-[9.5px]">${k.daya_kw} kW</span>
                    </div>
                    <div class="mt-1 flex items-center gap-1.5">
                        <span class="font-extrabold text-emerald-600 text-[11px]">Rp ${Number(k.harga_per_kwh).toLocaleString('id-ID')}/kWh</span>
                        <span class="px-1.5 py-0.5 rounded text-[9.5px] font-bold ${statusBg}">${k.status}</span>
                    </div>
                `;

                const actionBtn = document.createElement('button');
                actionBtn.type = 'button';

                if (isAvailable) {
                    actionBtn.className = 'px-3 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white font-bold rounded-lg text-[11px] transition shadow-2xs cursor-pointer shrink-0';
                    actionBtn.innerHTML = 'Pilih <i class="fa-solid fa-arrow-right ml-1 text-[9.5px]"></i>';
                    actionBtn.setAttribute('data-stasiun', stasiun.nama_stasiun);
                    actionBtn.setAttribute('data-konektor', labelKonektor);
                    actionBtn.setAttribute('data-tarif', k.harga_per_kwh);
                    actionBtn.setAttribute('data-charger', idCharger);
                    actionBtn.onclick = function() { pilihKonektor(this); };
                } else {
                    actionBtn.className = 'px-3 py-1.5 bg-slate-200 text-slate-500 font-bold rounded-lg text-[11px] cursor-not-allowed shrink-0';
                    actionBtn.textContent = k.status;
                    actionBtn.disabled = true;
                }

                wrapper.appendChild(infoDiv);
                wrapper.appendChild(actionBtn);
                konektorContainer.appendChild(wrapper);
            });
        } else {
            konektorContainer.innerHTML = '<p class="text-[11px] text-slate-400 italic text-center py-3">Konektor belum tersedia pada stasiun ini.</p>';
        }

        document.getElementById('detailModal').classList.remove('hidden');
    }

    function closeModal() {
        document.getElementById('detailModal').classList.add('hidden');
    }
</script>
@endsection