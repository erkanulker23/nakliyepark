@extends('layouts.app')

@section('title', $metaTitle ?? 'Karayolu Mesafe Hesaplama - NakliyePark')
@section('meta_description', $metaDescription ?? 'İl bazlı karayolu mesafesini tahmini hesaplayın. Nakliye planlaması için km bilgisi alın.')

@push('styles')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="">
<style>
#map-container { border-radius: 1rem; overflow: hidden; box-shadow: 0 4px 20px rgba(0,0,0,.08); }
#map-container .leaflet-control-zoom { border: none !important; }
#map-container .leaflet-control-zoom a { width: 36px; height: 36px; line-height: 36px; font-size: 18px; border-radius: 10px; }
.distance-marker-start .leaflet-marker-icon { border-radius: 50%; box-shadow: 0 3px 12px rgba(220,38,38,.4); }
.distance-marker-end .leaflet-marker-icon { border-radius: 50%; box-shadow: 0 3px 12px rgba(21, 135, 182,.4); }
</style>
@endpush

@section('content')
<div class="page-container py-6 sm:py-8">
    <header class="mb-6 sm:mb-8">
        <h1 class="text-2xl sm:text-3xl font-bold text-zinc-900 dark:text-white tracking-tight">Karayolu Mesafe Hesaplama</h1>
        <p class="mt-1.5 text-sm text-zinc-500 dark:text-zinc-400">Başlangıç ve varış ili seçin; karayolu mesafesini tahmini olarak hesaplayın. Kuş uçuşu mesafeye karşılık karayolu katsayısı uygulanır.</p>
    </header>

    <div class="max-w-3xl mx-auto space-y-6">
        <div class="card rounded-2xl border border-zinc-200/80 dark:border-zinc-800 bg-white dark:bg-zinc-900 shadow-sm p-5 sm:p-6">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-zinc-700 dark:text-zinc-300 mb-1">Başlangıç ili *</label>
                    <select id="from-province" class="input-touch w-full border border-zinc-200 dark:border-zinc-600 dark:bg-zinc-800 rounded-xl">
                        <option value="">İl seçin</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-zinc-700 dark:text-zinc-300 mb-1">Varış ili *</label>
                    <select id="to-province" class="input-touch w-full border border-zinc-200 dark:border-zinc-600 dark:bg-zinc-800 rounded-xl">
                        <option value="">İl seçin</option>
                    </select>
                </div>
            </div>
        </div>

        <div id="map-wrapper" class="relative rounded-2xl overflow-hidden border border-zinc-200/80 dark:border-zinc-800 bg-zinc-100 dark:bg-zinc-800/50 hidden shadow-lg">
            <div id="map-container" class="w-full" style="height: 380px;">
                <div id="map" class="w-full h-full"></div>
            </div>
        </div>

        <div id="result" class="rounded-2xl border border-emerald-200/80 dark:border-emerald-800/80 bg-emerald-50/80 dark:bg-emerald-950/30 p-5 sm:p-6 hidden">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <div>
                    <p class="text-sm text-zinc-600 dark:text-zinc-400">Kuş uçuşu mesafe</p>
                    <p class="text-xl font-semibold text-zinc-800 dark:text-zinc-200 mt-0.5"><span id="result-air">0</span> km</p>
                </div>
                <div class="border-t sm:border-t-0 sm:border-l border-emerald-200 dark:border-emerald-800 pt-4 sm:pt-0 sm:pl-6">
                    <p class="text-sm text-zinc-600 dark:text-zinc-400">Tahmini karayolu mesafe</p>
                    <p class="text-2xl sm:text-3xl font-bold text-emerald-600 dark:text-emerald-400 mt-1"><span id="result-road">0</span> km</p>
                    <p class="text-xs text-zinc-500 dark:text-zinc-400 mt-1">Karayolu mesafesi rota hesaplama ile alınır</p>
                </div>
            </div>
        </div>
    </div>

    <section class="mt-8 pt-8 border-t border-zinc-200 dark:border-zinc-800 max-w-3xl mx-auto" aria-labelledby="embed-baslik-road">
        <h2 id="embed-baslik-road" class="text-lg font-semibold text-zinc-900 dark:text-white mb-2">Bu aracı sitenize ekleyin</h2>
        <p class="text-sm text-zinc-600 dark:text-zinc-400 mb-3">Aşağıdaki iframe kodunu kendi sitenize yapıştırarak karayolu mesafe hesaplama aracını gösterebilirsiniz.</p>
        <div class="rounded-xl bg-zinc-900 dark:bg-zinc-950 p-4 overflow-x-auto">
            <code class="text-sm text-emerald-300 font-mono whitespace-pre break-all">&lt;iframe src="{{ $embedUrl ?? url(route('tools.road-distance.embed')) }}" width="100%" height="520" frameborder="0" scrolling="no" title="Karayolu Mesafe Hesaplama - NakliyePark"&gt;&lt;/iframe&gt;</code>
        </div>
        <p class="text-xs text-zinc-500 dark:text-zinc-500 mt-2">İsterseniz <code class="px-1.5 py-0.5 rounded bg-zinc-200 dark:bg-zinc-700 text-xs">width</code> ve <code class="px-1.5 py-0.5 rounded bg-zinc-200 dark:bg-zinc-700 text-xs">height</code> değerlerini ihtiyacınıza göre değiştirin.</p>
    </section>

    @if(!empty($toolContent))
    <section class="mt-6 pt-4 border-t border-slate-200 dark:border-slate-600" aria-labelledby="nasil-calisir-road">
        <h2 id="nasil-calisir-road" class="text-base font-semibold text-slate-800 dark:text-slate-100 mb-3">Karayolu mesafe nasıl hesaplanır?</h2>
        <div class="prose prose-sm prose-slate dark:prose-invert max-w-none text-slate-600 dark:text-slate-400">
            {!! $toolContent !!}
        </div>
    </section>
    @endif
</div>

@push('scripts')
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
<script>
(function() {
    const ROAD_FACTOR = 1.25;
    const OSRM_BASE = 'https://router.project-osrm.org/route/v1/driving';
    const fromSelect = document.getElementById('from-province');
    const toSelect = document.getElementById('to-province');
    const mapWrapper = document.getElementById('map-wrapper');
    const resultBox = document.getElementById('result');
    const resultAir = document.getElementById('result-air');
    const resultRoad = document.getElementById('result-road');

    let map = null;
    let fromMarker = null;
    let toMarker = null;
    let line = null;
    let routeRequest = null;
    let provinces = [];

    function haversine(lat1, lon1, lat2, lon2) {
        const R = 6371;
        const dLat = (lat2 - lat1) * Math.PI / 180;
        const dLon = (lon2 - lon1) * Math.PI / 180;
        const a = Math.sin(dLat/2)**2 + Math.cos(lat1 * Math.PI/180) * Math.cos(lat2 * Math.PI/180) * Math.sin(dLon/2)**2;
        return 2 * R * Math.asin(Math.sqrt(a));
    }

    function fetchRoadRoute(from, to, onSuccess, onFallback) {
        const url = OSRM_BASE + '/' + from.lng + ',' + from.lat + ';' + to.lng + ',' + to.lat + '?overview=full&geometries=geojson';
        if (routeRequest) routeRequest.abort();
        routeRequest = new AbortController();
        fetch(url, { signal: routeRequest.signal })
            .then(r => r.json())
            .then(data => {
                if (data.code === 'Ok' && data.routes && data.routes[0]) {
                    const route = data.routes[0];
                    const roadKm = route.distance != null ? Math.round(route.distance / 1000) : null;
                    const coords = (route.geometry && route.geometry.coordinates)
                        ? route.geometry.coordinates.map(c => [c[1], c[0]])
                        : null;
                    onSuccess(coords, roadKm);
                } else {
                    if (onFallback) onFallback();
                }
            })
            .catch(() => { if (onFallback) onFallback(); });
    }

    function fillSelect(select, excludeId) {
        const current = select.value;
        select.innerHTML = '<option value="">İl seçin</option>';
        provinces.forEach(p => {
            if (p.id == excludeId) return;
            const opt = document.createElement('option');
            opt.value = p.id;
            opt.dataset.lat = p.latitude;
            opt.dataset.lng = p.longitude;
            opt.textContent = p.name;
            if (String(p.id) === String(current)) opt.selected = true;
            select.appendChild(opt);
        });
    }

    function getSelectedCoords(select) {
        const opt = select.options[select.selectedIndex];
        if (!opt || !opt.value) return null;
        const lat = parseFloat(opt.dataset.lat);
        const lng = parseFloat(opt.dataset.lng);
        if (isNaN(lat) || isNaN(lng)) return null;
        return { lat, lng };
    }

    function updateMap() {
        const from = getSelectedCoords(fromSelect);
        const to = getSelectedCoords(toSelect);

        if (!from && !to) {
            mapWrapper.classList.add('hidden');
            resultBox.classList.add('hidden');
            return;
        }

        if (!map) {
            mapWrapper.classList.remove('hidden');
            const center = from || to;
            map = L.map('map').setView([center.lat, center.lng], 6);
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>'
            }).addTo(map);
        }

        if (fromMarker) map.removeLayer(fromMarker);
        if (toMarker) map.removeLayer(toMarker);
        if (line) map.removeLayer(line);
        fromMarker = null;
        toMarker = null;
        line = null;

        const bounds = [];
        if (from) {
            fromMarker = L.marker([from.lat, from.lng], { className: 'distance-marker-start' }).addTo(map);
            bounds.push([from.lat, from.lng]);
        }
        if (to) {
            toMarker = L.marker([to.lat, to.lng], { className: 'distance-marker-end' }).addTo(map);
            bounds.push([to.lat, to.lng]);
        }
        if (from && to) {
            const airKm = Math.round(haversine(from.lat, from.lng, to.lat, to.lng));
            resultAir.textContent = airKm;
            resultRoad.textContent = '…';
            resultBox.classList.remove('hidden');
            fetchRoadRoute(from, to,
                function(coords, roadKm) {
                    if (line) map.removeLayer(line);
                    if (coords && coords.length) {
                        line = L.polyline(coords, { color: '#0b719e', weight: 4, opacity: 0.9 }).addTo(map);
                        map.fitBounds(L.latLngBounds(coords), { padding: [40, 40], maxZoom: 12 });
                    } else {
                        line = L.polyline([[from.lat, from.lng], [to.lat, to.lng]], { color: '#0b719e', weight: 4, opacity: 0.9 }).addTo(map);
                    }
                    resultRoad.textContent = roadKm != null ? roadKm : Math.round(airKm * ROAD_FACTOR);
                },
                function() {
                    if (line) map.removeLayer(line);
                    line = L.polyline([[from.lat, from.lng], [to.lat, to.lng]], { color: '#0b719e', weight: 4, opacity: 0.9 }).addTo(map);
                    resultRoad.textContent = Math.round(airKm * ROAD_FACTOR);
                }
            );
        } else {
            resultBox.classList.add('hidden');
        }

        if (bounds.length) {
            map.fitBounds(bounds, { padding: [40, 40], maxZoom: 12 });
        }
    }

    fromSelect.addEventListener('change', () => {
        fillSelect(toSelect, fromSelect.value);
        updateMap();
    });
    toSelect.addEventListener('change', () => {
        fillSelect(fromSelect, toSelect.value);
        updateMap();
    });

    fetch('{{ route("api.turkey.provinces") }}')
        .then(r => r.json())
        .then(data => {
            if (data.data && data.data.length) {
                provinces = data.data.filter(p => p.latitude != null && p.longitude != null);
                fillSelect(fromSelect);
                fillSelect(toSelect);
            }
        })
        .catch(() => {});
})();
</script>
@endpush
@endsection
