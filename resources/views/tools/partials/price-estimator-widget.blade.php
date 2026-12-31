@php
    $config = $config ?? config('price_estimator');
    $showEmbedLink = $showEmbedLink ?? false;
    $ihaleCreateUrl = $ihaleCreateUrl ?? route('ihale.create');
    $priceHistoryLast10 = $priceHistoryLast10 ?? collect();
@endphp
@push('styles')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="">
<style>
#price-estimator-map-container { border-radius: 1rem; overflow: hidden; }
#price-estimator-map-container .leaflet-control-zoom a { border-radius: 8px; }
</style>
@endpush
@push('scripts')
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
@endpush
<div class="np-calc" id="price-estimator">
    <div class="np-calc__form">
        <section>
            <h2>Ne taşınacak?</h2>
            <select id="service_type" class="sr-only" tabindex="-1" aria-hidden="true">@foreach(\App\Models\Ihale::serviceTypeLabels() as $key => $label)<option value="{{ $key }}">{{ $label }}</option>@endforeach</select>
            <div class="grid grid-cols-2 sm:grid-cols-3 gap-3" data-bind="service_type">
                @foreach(['evden_eve_nakliyat' => 'home', 'sehirlerarasi_nakliyat' => 'truck', 'parca_esya_tasimaciligi' => 'sofa', 'ofis_tasima' => 'office', 'esya_depolama' => 'storage', 'uluslararasi_nakliyat' => 'globe'] as $key => $art)
                    <label class="np-choice !min-h-[7rem] !flex-col !items-start !text-base"><input type="radio" name="_hizmet" value="{{ $key }}" @checked($loop->first)>@include('partials.art', ['name' => $art, 'class' => 'w-10'])<span>{{ \App\Models\Ihale::serviceTypeLabels()[$key] ?? $key }}</span></label>
                @endforeach
            </div>
        </section>
        <section id="room-type-wrap">
            <h2>Eviniz ne büyüklükte?</h2>
            <select id="room_type" class="sr-only" tabindex="-1" aria-hidden="true">@foreach($config['room_type_factors'] ?? [] as $room => $factor)<option value="{{ $room }}" data-factor="{{ $factor }}">{{ $room }}</option>@endforeach</select>
            <div class="flex flex-wrap gap-2" data-bind="room_type">
                @foreach(array_keys($config['room_type_factors'] ?? []) as $room)<label class="np-pick is-big"><input type="radio" name="_oda" value="{{ $room }}" class="sr-only" @checked($loop->first)><span>{{ $room }}</span></label>@endforeach
            </div>
        </section>
        <section id="volume-wrap" class="hidden">
            <h2><label for="volume_m3">Yaklaşık kaç m³?</label></h2>
            <input type="number" id="volume_m3" min="1" max="500" step="1" value="30" class="input-touch max-w-48 min-h-[56px] text-lg">
            <p class="mt-2 text-zinc-600 dark:text-zinc-400">Bilmiyorsanız <a class="underline underline-offset-4" href="{{ route('tools.volume') }}">hacim aracıyla</a> hesaplayın.</p>
        </section>
        <section>
            <h2>Nereden nereye?</h2>
            <div id="turkey-location-wrap" class="grid sm:grid-cols-2 gap-4">
                @foreach(['from' => 'Nereden', 'to' => 'Nereye'] as $d => $ad)
                    <div class="np-stopbox">
                        <label for="{{ $d }}_province" class="text-lg font-semibold">{{ $ad }}</label>
                        <select id="{{ $d }}_province" class="input-touch mt-3"><option value="">İl seçin</option></select>
                        <label for="{{ $d }}_district" class="sr-only">{{ $ad }} ilçe</label>
                        <select id="{{ $d }}_district" class="input-touch mt-3" disabled><option value="">Önce il seçin</option></select>
                    </div>
                @endforeach
                <p id="distance-display" class="sm:col-span-2 text-zinc-600 dark:text-zinc-400"><span id="distance-label">İlleri seçin, mesafeyi biz hesaplayalım.</span></p>
            </div>
            <div id="international-location-wrap" class="hidden grid sm:grid-cols-2 gap-4">
                @foreach(['from' => 'Çıkış', 'to' => 'Varış'] as $d => $ad)
                    <div class="np-stopbox">
                        <label for="{{ $d }}_country" class="text-lg font-semibold">{{ $ad }} ülkesi</label>
                        <select id="{{ $d }}_country" class="input-touch mt-3"><option value="">Ülke seçin</option>@foreach($config['countries'] ?? ['Türkiye', 'Almanya', 'Diğer'] as $c)<option value="{{ $c }}">{{ $c }}</option>@endforeach</select>
                        <label for="{{ $d }}_city_int" class="sr-only">{{ $ad }} şehri</label>
                        <input type="text" id="{{ $d }}_city_int" class="input-touch mt-3" placeholder="Şehir (isteğe bağlı)" maxlength="80">
                    </div>
                @endforeach
                <div class="sm:col-span-2"><label for="distance_km_manual" class="block font-medium mb-1.5">Yaklaşık mesafe (km)</label><input type="number" id="distance_km_manual" min="0" max="10000" step="1" value="0" class="input-touch max-w-48"></div>
            </div>
            <input type="hidden" id="distance_km" value="0">
            <div id="price-estimator-map-wrapper" class="relative mt-4 rounded-3xl overflow-hidden bg-zinc-100 dark:bg-zinc-800 hidden"><div id="price-estimator-map-container" class="w-full h-72"><div id="price-estimator-map" class="w-full h-full"></div></div></div>
        </section>
        <section>
            <h2>Kaçıncı kat?</h2>
            <div class="grid sm:grid-cols-2 gap-4">
                <div class="np-stopbox">
                    <p class="text-lg font-semibold">Çıkış</p>
                    <label for="from_floor" class="sr-only">Çıkış katı</label>
                    <select id="from_floor" class="input-touch mt-3"><option value="0">Zemin kat</option>@for($i = 1; $i <= 10; $i++)<option value="{{ $i }}">{{ $i }}. kat</option>@endfor<option value="15">11. kat ve üstü</option></select>
                    <div class="np-seg mt-3" role="group" aria-label="Çıkış asansör"><label><input type="radio" name="from_elevator" value="1"><span>Asansör var</span></label><label><input type="radio" name="from_elevator" value="0" checked><span>Yok</span></label></div>
                </div>
                <div class="np-stopbox">
                    <p class="text-lg font-semibold">Varış</p>
                    <label for="to_floor" class="sr-only">Varış katı</label>
                    <select id="to_floor" class="input-touch mt-3"><option value="0">Zemin kat</option>@for($i = 1; $i <= 10; $i++)<option value="{{ $i }}">{{ $i }}. kat</option>@endfor<option value="15">11. kat ve üstü</option></select>
                    <div class="np-seg mt-3" role="group" aria-label="Varış asansör"><label><input type="radio" name="to_elevator" value="1"><span>Asansör var</span></label><label><input type="radio" name="to_elevator" value="0" checked><span>Yok</span></label></div>
                </div>
            </div>
        </section>
    </div>
    <aside class="np-calc__out" aria-live="polite">
        <div id="local-message">
            <p class="text-emerald-200">Tahmini fiyat</p>
            <p class="mt-3 text-3xl font-semibold tracking-[-0.03em] leading-tight" id="price-wait">İlleri seçin, fiyat burada çıksın</p>
        </div>
        <div id="result-box" class="hidden">
            <p class="text-emerald-200">Yaklaşık</p>
            <p class="np-price"><span id="price-display">0</span> ₺</p>
            <div id="price-details" class="np-sum mt-6 pt-6 border-t border-emerald-800"></div>
        </div>
        <div class="np-calc__road" aria-hidden="true">@include('partials.art', ['name' => 'kamyon-yan', 'class' => 'w-52'])</div>
        <a href="{{ $ihaleCreateUrl }}" id="price-cta" @if($showEmbedLink && request()->routeIs('*.embed')) target="_blank" rel="noopener" @endif class="btn-touch mt-6 w-full bg-white text-zinc-900 hover:bg-emerald-50 min-h-[56px] text-base">Gerçek teklifleri al</a>
        <p class="mt-4 text-emerald-100 leading-relaxed">Bu rakam bir tahmindir. Kesin fiyatı ihale açınca firmalar verir.</p>
    </aside>
</div>

<section class="mt-14" aria-labelledby="son-fiyat-baslik">
    <h2 id="son-fiyat-baslik" class="np-h2">Son hesaplamalar</h2>
    <p id="price-last-at" class="hidden"></p>
    <div id="price-history-list" class="mt-6 grid sm:grid-cols-2 xl:grid-cols-5 gap-3">
        <p class="col-span-full text-zinc-600 dark:text-zinc-400 {{ $priceHistoryLast10->isNotEmpty() ? 'hidden' : '' }}" id="price-history-empty">Henüz hesaplama yok. İlkini siz yapın.</p>
        @foreach($priceHistoryLast10 as $item)
            <div class="price-history-item np-hist"><b>{{ number_format($item->price, 0, ',', '.') }} ₺</b><span>{{ $item->route_label ?: 'Rota belirtilmedi' }}</span><small>{{ implode(', ', array_filter([$item->km ? $item->km.' km' : null, $item->room_label])) }}</small></div>
        @endforeach
    </div>
</section>

@push('scripts')
<script>
(function() {
    const config = @json($config);
    const csrfToken = '{{ csrf_token() }}';
    const OSRM_BASE = 'https://router.project-osrm.org/route/v1/driving';
    const provincesApiUrl = '{{ route("api.turkey.provinces") }}';
    const districtsApiUrl = '{{ route("api.turkey.districts") }}';
    const geocodeApiUrl = '{{ route("api.geocode") }}';
    const ihaleCreateUrl = '{{ $ihaleCreateUrl }}';
    const priceHistoryApiUrl = '{{ route("api.tools.price-history") }}';
    const priceHistoryStoreUrl = '{{ route("api.tools.price-history.store") }}';

    const serviceTypeEl = document.getElementById('service_type');
    const roomTypeWrap = document.getElementById('room-type-wrap');
    const volumeWrap = document.getElementById('volume-wrap');
    const roomTypeEl = document.getElementById('room_type');
    const volumeEl = document.getElementById('volume_m3');
    const turkeyLocationWrap = document.getElementById('turkey-location-wrap');
    const internationalLocationWrap = document.getElementById('international-location-wrap');
    const fromProvince = document.getElementById('from_province');
    const toProvince = document.getElementById('to_province');
    const fromDistrict = document.getElementById('from_district');
    const toDistrict = document.getElementById('to_district');
    const fromCountry = document.getElementById('from_country');
    const toCountry = document.getElementById('to_country');
    const distanceKmManual = document.getElementById('distance_km_manual');
    const distanceEl = document.getElementById('distance_km');
    const distanceLabel = document.getElementById('distance-label');
    const fromFloorEl = document.getElementById('from_floor');
    const toFloorEl = document.getElementById('to_floor');
    const priceDisplayEl = document.getElementById('price-display');
    const priceDetailsEl = document.getElementById('price-details');
    const resultBox = document.getElementById('result-box');
    const localMessage = document.getElementById('local-message');
    const mapWrapper = document.getElementById('price-estimator-map-wrapper');

    // Görsel seçenekleri alttaki listelere bağlar
    document.querySelectorAll('[data-bind]').forEach((box) => box.addEventListener('change', (e) => {
        const target = document.getElementById(box.dataset.bind);
        target.value = e.target.value;
        target.dispatchEvent(new Event('change'));
    }));
    const calm = matchMedia('(prefers-reduced-motion: reduce)').matches;
    let shown = 0;
    let saveTimer = null;
    let countRun = 0;
    function countTo(value) {
        const run = ++countRun;
        const from = shown;
        shown = value;
        if (calm) { priceDisplayEl.textContent = value.toLocaleString('tr-TR'); return; }
        const start = performance.now();
        const tick = (now) => {
            if (run !== countRun) return;
            const t = Math.min(1, (now - start) / 700);
            priceDisplayEl.textContent = Math.round(from + (value - from) * (1 - (1 - t) ** 3)).toLocaleString('tr-TR');
            if (t < 1) requestAnimationFrame(tick);
        };
        requestAnimationFrame(tick);
    }
    function straightKm(a, b) {
        const r = Math.PI / 180;
        const h = Math.sin((b.lat - a.lat) * r / 2) ** 2 + Math.cos(a.lat * r) * Math.cos(b.lat * r) * Math.sin((b.lng - a.lng) * r / 2) ** 2;
        return Math.round(12742 * Math.asin(Math.sqrt(h)) * 1.3);
    }
    function useKm(km, from, to, approx) {
        distanceEl.value = km;
        distanceLabel.textContent = (from.name || '') + ' → ' + (to.name || '') + ': ' + (approx ? 'yaklaşık ' : '') + km.toLocaleString('tr-TR') + ' km';
        calculate();
    }

    let provinces = [];
    let priceEstimatorMap = null;
    let priceEstimatorFromMarker = null;
    let priceEstimatorToMarker = null;
    let priceEstimatorLine = null;
    let priceEstimatorRouteRequest = null;

    function isInternational() {
        return serviceTypeEl?.value === 'uluslararasi_nakliyat';
    }

    function getDistance() {
        if (isInternational() && distanceKmManual) {
            const v = parseInt(distanceKmManual.value, 10);
            return Math.max(0, isNaN(v) ? 0 : v);
        }
        return Math.max(0, Math.round(parseFloat(distanceEl?.value || 0) || 0));
    }

    function getRoomFactor() {
        if (isInternational()) {
            var vol = parseFloat(volumeEl?.value || 0) || 30;
            return Math.max(0.5, Math.min(3, vol / 40));
        }
        const opt = roomTypeEl?.options[roomTypeEl?.selectedIndex];
        return parseFloat(opt?.dataset?.factor || 1) || 1;
    }

    function getFloorSurcharge() {
        const fromFloor = parseInt(fromFloorEl?.value || 0, 10) || 0;
        const toFloor = parseInt(toFloorEl?.value || 0, 10) || 0;
        const fromElev = document.querySelector('input[name="from_elevator"]:checked')?.value === '1';
        const toElev = document.querySelector('input[name="to_elevator"]:checked')?.value === '1';
        const perNo = config.per_floor_no_elevator || 280;
        const perYes = config.per_floor_with_elevator || 40;
        let total = 0;
        total += fromFloor > 0 ? (fromElev ? fromFloor * perYes : fromFloor * perNo) : 0;
        total += toFloor > 0 ? (toElev ? toFloor * perYes : toFloor * perNo) : 0;
        return total;
    }

    function getPricePerKm(mesafe) {
        const tiers = config.distance_tiers || {};
        const sorted = Object.keys(tiers).filter(k => k !== 'default').map(Number).sort((a,b)=>a-b);
        for (let i = 0; i < sorted.length; i++) {
            if (mesafe <= sorted[i]) return tiers[sorted[i]];
        }
        return tiers.default ?? 20;
    }

    function calculate() {
        const km = getDistance();

        if (km === 0) {
            if (resultBox) resultBox.classList.add('hidden');
            if (localMessage) localMessage.classList.remove('hidden');
            const picked = isInternational() || (fromProvince.value && toProvince.value);
            document.getElementById('price-wait').textContent = isInternational() ? 'Mesafeyi yazın, fiyat burada çıksın' : picked ? 'İlçeleri de seçin, mesafe hesaplansın' : 'İlleri seçin, fiyat burada çıksın';
            return;
        }

        if (resultBox) resultBox.classList.remove('hidden');
        if (localMessage) localMessage.classList.add('hidden');

        const pricePerKm = getPricePerKm(km);
        let fiyat = km * pricePerKm;

        fiyat *= getRoomFactor();

        fiyat += getFloorSurcharge();
        fiyat = Math.round(fiyat);

        // Oda tipine göre minimum fiyat (sadece Türkiye evden eve)
        if (!isInternational() && roomTypeEl) {
            const roomType = roomTypeEl.options[roomTypeEl.selectedIndex]?.value;
            const minPrices = config.room_minimum_price || {};
            const minForRoom = minPrices[roomType];
            if (minForRoom != null) fiyat = Math.max(fiyat, minForRoom);
        }

        if (priceDisplayEl) countTo(fiyat);

        var fromName = '';
        var toName = '';
        if (isInternational()) {
            fromName = [document.getElementById('from_city_int').value.trim(), fromCountry.value].filter(Boolean).join(', ');
            toName = [document.getElementById('to_city_int').value.trim(), toCountry.value].filter(Boolean).join(', ');
        } else {
            fromName = [fromDistrict.value ? fromDistrict.selectedOptions[0].text : '', fromProvince.selectedOptions[0].text].filter(Boolean).join(', ');
            toName = [toDistrict.value ? toDistrict.selectedOptions[0].text : '', toProvince.selectedOptions[0].text].filter(Boolean).join(', ');
        }
        const roomLabel = isInternational() ? (volumeEl?.value ? volumeEl.value + ' m³' : '') : (roomTypeEl?.options[roomTypeEl?.selectedIndex]?.text ?? '');
        const rows = [['Mesafe', km.toLocaleString('tr-TR') + ' km'], [isInternational() ? 'Hacim' : 'Ev', roomLabel], ['Kat farkı', getFloorSurcharge().toLocaleString('tr-TR') + ' ₺']];
        priceDetailsEl.replaceChildren(...rows.filter((r) => r[1]).map(([k, v]) => {
            const row = document.createElement('div');
            const key = document.createElement('span');
            const val = document.createElement('b');
            key.textContent = k;
            val.textContent = v;
            row.append(key, val);
            return row;
        }));
        const ask = new URLSearchParams({ hizmet: serviceTypeEl.value });
        if (!isInternational()) { ask.set('nereden', fromProvince.selectedOptions[0].text); ask.set('nereye', toProvince.selectedOptions[0].text); }
        document.getElementById('price-cta').href = ihaleCreateUrl + '?' + ask;

        var routeLabel = (fromName && toName) ? fromName + ' → ' + toName : (isInternational() ? 'Uluslararası taşıma' : '');
        // Her tıklamada değil, seçim bitince bir kez kaydedilir
        clearTimeout(saveTimer);
        saveTimer = setTimeout(() => savePriceHistory(fromName, toName, km, fiyat, roomLabel, routeLabel), 2500);
    }

    function savePriceHistory(fromName, toName, km, price, roomLabel, routeLabel) {
        var payload = { from: fromName || '', to: toName || '', km: km, price: price, room: roomLabel || '', route: routeLabel || '', service_type: serviceTypeEl ? serviceTypeEl.value : '' };
        fetch(priceHistoryStoreUrl, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            body: JSON.stringify(payload)
        }).then(function() { loadPriceHistory(); }).catch(function() {});
    }

    function loadPriceHistory() {
        var url = priceHistoryApiUrl + (priceHistoryApiUrl.indexOf('?') >= 0 ? '&' : '?') + '_=' + Date.now();
        fetch(url, { headers: { 'Accept': 'application/json' }, cache: 'no-store' })
            .then(function(r) { return r.json(); })
            .then(function(res) { renderPriceHistory(res.data || []); })
            .catch(function() { renderPriceHistory([]); });
    }

    function renderPriceHistory(list) {
        var container = document.getElementById('price-history-list');
        var emptyEl = document.getElementById('price-history-empty');
        var lastAtEl = document.getElementById('price-last-at');
        if (!container) return;
        if (!list || list.length === 0) {
            var existingItems = container.querySelectorAll('.price-history-item').length;
            if (existingItems > 0) return;
            if (emptyEl) emptyEl.classList.remove('hidden');
            if (lastAtEl) { lastAtEl.textContent = ''; lastAtEl.classList.add('hidden'); }
            container.querySelectorAll('.price-history-item').forEach(function(el) { el.remove(); });
            return;
        }
        if (emptyEl) emptyEl.classList.add('hidden');
        if (lastAtEl && list[0] && list[0].created_at) {
        }
        container.querySelectorAll('.price-history-item').forEach(function(el) { el.remove(); });
        list.forEach(function(item) {
            // Metin olarak yazılır: kayıtlar dışarıdan geldiği için HTML çalıştırılmaz
            const div = document.createElement('div');
            div.className = 'price-history-item np-hist';
            const parts = [['b', Number(item.price || 0).toLocaleString('tr-TR') + ' ₺'], ['span', item.route || 'Rota belirtilmedi'], ['small', [item.km ? item.km + ' km' : '', item.room].filter(Boolean).join(', ')]];
            parts.forEach(([tag, text]) => { const el = document.createElement(tag); el.textContent = text; div.appendChild(el); });
            container.appendChild(div);
        });
    }

    function toggleInputs() {
        const international = isInternational();
        if (roomTypeWrap) roomTypeWrap.classList.toggle('hidden', international);
        if (volumeWrap) volumeWrap.classList.toggle('hidden', !international);
        if (turkeyLocationWrap) turkeyLocationWrap.classList.toggle('hidden', international);
        if (internationalLocationWrap) internationalLocationWrap.classList.toggle('hidden', !international);
        if (mapWrapper && international) mapWrapper.classList.add('hidden');
        if (international && distanceKmManual) {
            distanceEl.value = Math.max(0, parseInt(distanceKmManual.value, 10) || 0);
            if (distanceLabel) distanceLabel.textContent = 'Mesafe: ' + (distanceEl.value || '0') + ' km (elle girildi)';
        }
    }

    function fillProvinces() {
        const opts = '<option value="">İl seçin</option>' + provinces.map(p =>
            '<option value="' + p.id + '" data-lat="' + (p.latitude || '') + '" data-lng="' + (p.longitude || '') + '" data-name="' + (p.name || '').replace(/"/g, '&quot;') + '">' + p.name + '</option>'
        ).join('');
        if (fromProvince) fromProvince.innerHTML = opts;
        if (toProvince) toProvince.innerHTML = opts;
    }

    function loadDistricts(provinceSelect, districtSelect) {
        const pid = provinceSelect?.value;
        if (!pid) {
            if (districtSelect) {
                districtSelect.innerHTML = '<option value="">Önce il seçin</option>';
                districtSelect.disabled = true;
            }
            return;
        }
        districtSelect.innerHTML = '<option value="">Yükleniyor...</option>';
        districtSelect.disabled = false;
        fetch(districtsApiUrl + '?province_id=' + pid)
            .then(r => r.json())
            .then(data => {
                if (data.data && data.data.length) {
                    const opts = '<option value="">İlçe seçin</option>' + data.data.map(d =>
                        '<option value="' + d.id + '">' + (d.name || '').replace(/</g, '&lt;').replace(/>/g, '&gt;') + '</option>'
                    ).join('');
                    districtSelect.innerHTML = opts;
                } else {
                    districtSelect.innerHTML = '<option value="">İlçe yok</option>';
                }
            })
            .catch(function() {
                districtSelect.innerHTML = '<option value="">Hata</option>';
            });
    }

    function getCoordsFor(side) {
        const provinceSelect = side === 'from' ? fromProvince : toProvince;
        const districtSelect = side === 'from' ? fromDistrict : toDistrict;
        const pOpt = provinceSelect?.options[provinceSelect?.selectedIndex];
        if (!pOpt || !pOpt.value) return Promise.resolve(null);
        const pName = (pOpt.dataset.name || pOpt.text || '').trim();
        const pLat = parseFloat(pOpt.dataset.lat);
        const pLng = parseFloat(pOpt.dataset.lng);
        const dOpt = districtSelect?.options[districtSelect?.selectedIndex];
        const hasDistrict = dOpt && dOpt.value;
        const dName = hasDistrict ? (dOpt.text || '').trim() : '';
        if (hasDistrict && dName) {
            const q = encodeURIComponent(dName + ', ' + pName);
            return fetch(geocodeApiUrl + '?q=' + q).then(r => r.json()).then(data => {
                if (data.lat != null && data.lng != null) return { lat: data.lat, lng: data.lng, name: dName + '/' + pName };
                return { lat: pLat, lng: pLng, name: pName };
            }).catch(function() { return { lat: pLat, lng: pLng, name: pName }; });
        }
        if (!isNaN(pLat) && !isNaN(pLng)) return Promise.resolve({ lat: pLat, lng: pLng, name: pName });
        return Promise.resolve(null);
    }

    function updatePriceEstimatorMap() {
        if (isInternational() || !fromProvince?.value || !toProvince?.value) {
            if (mapWrapper) mapWrapper.classList.add('hidden');
            return;
        }
        Promise.all([getCoordsFor('from'), getCoordsFor('to')]).then(function([from, to]) {
            if (!from || !to || !mapWrapper) {
                if (mapWrapper) mapWrapper.classList.add('hidden');
                return;
            }
            mapWrapper.classList.remove('hidden');
            if (typeof L === 'undefined') { mapWrapper.classList.add('hidden'); useKm(straightKm(from, to), from, to, true); return; }
            if (!priceEstimatorMap) {
                priceEstimatorMap = L.map('price-estimator-map').setView([from.lat, from.lng], 6);
                L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                    attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>'
                }).addTo(priceEstimatorMap);
            }
            if (priceEstimatorFromMarker) priceEstimatorMap.removeLayer(priceEstimatorFromMarker);
            if (priceEstimatorToMarker) priceEstimatorMap.removeLayer(priceEstimatorToMarker);
            if (priceEstimatorLine) priceEstimatorMap.removeLayer(priceEstimatorLine);
            priceEstimatorFromMarker = L.marker([from.lat, from.lng]).addTo(priceEstimatorMap).bindPopup('<b>Nereden</b><br>' + (from.name || ''));
            priceEstimatorToMarker = L.marker([to.lat, to.lng]).addTo(priceEstimatorMap).bindPopup('<b>Nereye</b><br>' + (to.name || ''));
            const bounds = [[from.lat, from.lng], [to.lat, to.lng]];
            if (priceEstimatorRouteRequest) priceEstimatorRouteRequest.abort();
            priceEstimatorRouteRequest = new AbortController();
            const url = OSRM_BASE + '/' + from.lng + ',' + from.lat + ';' + to.lng + ',' + to.lat + '?overview=full&geometries=geojson';
            fetch(url, { signal: priceEstimatorRouteRequest.signal })
                .then(r => r.json())
                .then(data => {
                    if (data.code === 'Ok' && data.routes && data.routes[0]) {
                        const route = data.routes[0];
                        const roadKm = route.distance != null ? Math.round(route.distance / 1000) : null;
                        if (roadKm != null) useKm(roadKm, from, to, false);
                        if (route.geometry && route.geometry.coordinates && route.geometry.coordinates.length) {
                            const lineCoords = route.geometry.coordinates.map(c => [c[1], c[0]]);
                            priceEstimatorLine = L.polyline(lineCoords, { color: '#0b719e', weight: 4, opacity: 0.9 }).addTo(priceEstimatorMap);
                            priceEstimatorMap.fitBounds(L.latLngBounds(lineCoords), { padding: [30, 30], maxZoom: 12 });
                            return;
                        }
                    }
                    priceEstimatorLine = L.polyline([[from.lat, from.lng], [to.lat, to.lng]], { color: '#0b719e', weight: 4, opacity: 0.9 }).addTo(priceEstimatorMap);
                    priceEstimatorMap.fitBounds(bounds, { padding: [30, 30], maxZoom: 12 });
                })
                .catch(function(e) {
                    if (e.name === 'AbortError') return;
                    useKm(straightKm(from, to), from, to, true);
                    priceEstimatorLine = L.polyline([[from.lat, from.lng], [to.lat, to.lng]], { color: '#0b719e', weight: 4, opacity: 0.9 }).addTo(priceEstimatorMap);
                    priceEstimatorMap.fitBounds(bounds, { padding: [30, 30], maxZoom: 12 });
                });
        });
    }

    function calcDistanceAuto() {
        if (isInternational()) {
            if (distanceKmManual) distanceEl.value = Math.max(0, parseInt(distanceKmManual.value, 10) || 0);
            toggleInputs();
            calculate();
            return;
        }
        if (!fromProvince?.value || !toProvince?.value) {
            if (distanceEl) distanceEl.value = '0';
            if (distanceLabel) distanceLabel.textContent = 'İlleri seçin, mesafeyi biz hesaplayalım.';
            if (mapWrapper) mapWrapper.classList.add('hidden');
            calculate();
            return;
        }
        updatePriceEstimatorMap();
    }

    function onFromProvinceChange() {
        loadDistricts(fromProvince, fromDistrict);
        calcDistanceAuto();
    }

    function onToProvinceChange() {
        loadDistricts(toProvince, toDistrict);
        calcDistanceAuto();
    }

    serviceTypeEl?.addEventListener('change', function() {
        toggleInputs();
        calcDistanceAuto();
        calculate();
    });

    roomTypeEl?.addEventListener('change', calculate);
    volumeEl?.addEventListener('input', function() { toggleInputs(); calculate(); });
    volumeEl?.addEventListener('change', calculate);
    fromFloorEl?.addEventListener('change', calculate);
    toFloorEl?.addEventListener('change', calculate);

    document.querySelectorAll('input[name="from_elevator"]').forEach(function(r) {
        r.addEventListener('change', calculate);
    });
    document.querySelectorAll('input[name="to_elevator"]').forEach(function(r) {
        r.addEventListener('change', calculate);
    });

    fromProvince?.addEventListener('change', onFromProvinceChange);
    toProvince?.addEventListener('change', onToProvinceChange);
    fromDistrict?.addEventListener('change', calcDistanceAuto);
    toDistrict?.addEventListener('change', calcDistanceAuto);

    fromCountry?.addEventListener('change', function() { calcDistanceAuto(); calculate(); });
    toCountry?.addEventListener('change', function() { calcDistanceAuto(); calculate(); });
    if (distanceKmManual) {
        distanceKmManual.addEventListener('input', function() {
            if (distanceEl) distanceEl.value = Math.max(0, parseInt(this.value, 10) || 0);
            if (distanceLabel) distanceLabel.textContent = 'Mesafe: ' + (distanceEl?.value || '0') + ' km (elle girildi)';
            calculate();
        });
        distanceKmManual.addEventListener('change', calcDistanceAuto);
    }

    fetch(provincesApiUrl)
        .then(r => r.json())
        .then(data => {
            if (data.data && data.data.length) {
                provinces = data.data.filter(p => p.latitude != null && p.longitude != null);
                fillProvinces();
            }
        })
        .catch(() => {});

    toggleInputs();
    calculate();
    // Son 10 liste sunucuda zaten render edildi; ilk yüklemede API çağrısı yapmıyoruz (cache yüzünden boş görünme sorununu önler). Sadece yeni hesaplama sonrası loadPriceHistory() çağrılıyor.
})();
</script>
@endpush
