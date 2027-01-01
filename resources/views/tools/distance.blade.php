@extends('layouts.app')

@section('title', $metaTitle ?? 'Mesafe Hesaplama - NakliyePark')
@section('meta_description', $metaDescription ?? 'İl, ilçe ve mahalle seçerek nakliye karayolu mesafesini ve yol süresini hesaplayın.')

@push('styles')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="">
@endpush

@section('content')
<section class="bg-emerald-950 text-white overflow-hidden">
    <div class="np-wide pt-6 pb-28 sm:pb-32">
        <div class="np-onblue">@include('tools.partials.nav')</div>
        <div class="mt-8 grid lg:grid-cols-[minmax(0,1fr)_minmax(0,52%)] gap-8 items-center">
            <div>
                <h1 class="np-display np-rise">İki yer arası kaç kilometre?</h1>
                <p class="mt-4 text-lg text-emerald-100 max-w-lg np-rise" style="--n:1">İlleri seçin, karayolu mesafesi hemen çıksın. İlçe ve mahalle ekledikçe sonuç netleşir.</p>
            </div>
            @include('partials.turkey-map', ['mode' => 'wizard', 'routes' => []])
        </div>
    </div>
</section>
<div class="np-wide -mt-20 relative pb-20" id="mesafe">
    <div class="np-filter p-4 sm:p-6 grid lg:grid-cols-[minmax(0,1fr)_auto_minmax(0,1fr)] gap-4 items-center">
        @foreach(['from' => 'Nereden', 'to' => 'Nereye'] as $d => $ad)
            <div class="np-stopbox">
                <label for="{{ $d }}-province" class="text-lg font-semibold">{{ $ad }}</label>
                <div class="grid sm:grid-cols-3 lg:grid-cols-2 xl:grid-cols-3 gap-3 mt-3">
                    <select id="{{ $d }}-province" class="input-touch min-h-[52px] lg:col-span-2 xl:col-span-1"><option value="">İl seçin</option></select>
                    <label for="{{ $d }}-district" class="sr-only">{{ $ad }} ilçe</label>
                    <select id="{{ $d }}-district" class="input-touch min-h-[52px]" disabled><option value="">İlçe</option></select>
                    <label for="{{ $d }}-neighborhood" class="sr-only">{{ $ad }} mahalle</label>
                    <select id="{{ $d }}-neighborhood" class="input-touch min-h-[52px]" disabled><option value="">Mahalle</option></select>
                </div>
            </div>
            @if($loop->first)
                <button type="button" id="yer-degistir" class="np-swap" aria-label="Çıkış ve varışı değiştir" title="Yer değiştir"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 8h15m0 0-4-4m4 4-4 4M20 16H5m0 0 4 4m-4-4 4-4"/></svg></button>
            @endif
        @endforeach
    </div>

    <div id="sonuc" class="np-dist mt-6" aria-live="polite" hidden>
        <div class="np-dist__out">
            <p class="text-emerald-200" id="sonuc-rota"></p>
            <p class="np-price !text-[4rem] sm:!text-[5.5rem]"><span id="sonuc-km">0</span> <small class="text-3xl tracking-normal">km</small></p>
            <p class="mt-2 text-lg text-emerald-100" id="sonuc-sure"></p>
            <div class="np-calc__road" aria-hidden="true">@include('partials.art', ['name' => 'kamyon-yan', 'class' => 'w-52'])</div>
            <a href="{{ route('ihale.create') }}" id="sonuc-ihale" class="btn-touch mt-6 w-full bg-white text-zinc-900 hover:bg-emerald-50 min-h-[56px] text-base">Bu yol için teklif al</a>
            <a href="{{ route('tools.price-estimator') }}" class="btn-touch mt-3 w-full bg-white/10 text-white hover:bg-white/20 min-h-[56px] text-base">Tahmini fiyatı gör</a>
        </div>
        <div class="np-dist__map"><div id="map" class="w-full h-full"></div></div>
    </div>

    <section class="mt-14" aria-labelledby="son-mesafe-baslik">
        <h2 id="son-mesafe-baslik" class="np-h2">Son hesaplananlar</h2>
        <div id="gecmis" class="mt-6 grid sm:grid-cols-2 xl:grid-cols-5 gap-3"><p class="col-span-full text-zinc-600 dark:text-zinc-400">Henüz hesaplama yok. İlkini siz yapın.</p></div>
    </section>
    @include('tools.partials.extras', ['baslik' => 'Mesafe nasıl hesaplanıyor?', 'embedH' => 520, 'varsayilan' => '<p>Seçtiğiniz iki nokta arasındaki en uygun karayolu bulunur ve uzunluğu yazılır. Aynı il içinde iki ilçe seçerseniz şehir içi mesafeyi de görürsünüz.</p><p>Süre normal araç hızına göredir. Yüklü bir nakliye kamyonu daha yavaş gider, mola da verir; taşınma gününüzü buna göre planlayın.</p>'])
</div>

@push('scripts')
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
<script>
(function() {
    const api = { il: @json(route('api.turkey.provinces')), ilce: @json(route('api.turkey.districts')), konum: @json(route('api.geocode')), gecmis: @json(route('api.tools.distance-history')), kaydet: @json(route('api.tools.distance-history.store')) };
    const ihaleUrl = @json(route('ihale.create'));
    const calm = matchMedia('(prefers-reduced-motion: reduce)').matches;
    const $ = (id) => document.getElementById(id);
    const side = (d) => ({ il: $(d + '-province'), ilce: $(d + '-district'), mah: $(d + '-neighborhood'), data: [] });
    const S = { from: side('from'), to: side('to') };
    const text = (sel) => (sel.value ? sel.selectedOptions[0].text : '');
    const fill = (sel, first, list) => { sel.replaceChildren(new Option(first, ''), ...list.map((x) => { const o = new Option(x.name, x.id); if (x.latitude) { o.dataset.lat = x.latitude; o.dataset.lng = x.longitude; } return o; })); };
    let map, layer, run = 0, shown = 0;

    async function loadDistricts(s, want) {
        fill(s.ilce, s.il.value ? 'Yükleniyor' : 'İlçe', []); fill(s.mah, 'Mahalle', []);
        s.ilce.disabled = s.mah.disabled = true; s.data = [];
        if (!s.il.value) return;
        const il = s.il.value;
        try { const list = (await (await fetch(api.ilce + '?province_id=' + il)).json()).data || []; if (s.il.value !== il) return; s.data = list; fill(s.ilce, 'İlçe', list); s.ilce.disabled = !list.length; }
        catch (e) { fill(s.ilce, 'İlçeler yüklenemedi', []); }
        if (want) { s.ilce.value = want.ilce; loadHoods(s); s.mah.value = want.mah; }
    }
    function loadHoods(s) {
        const list = (s.data.find((d) => String(d.id) === s.ilce.value) || {}).neighborhoods || [];
        fill(s.mah, 'Mahalle', list); s.mah.disabled = !list.length;
    }
    async function point(s) {
        const o = s.il.selectedOptions[0];
        const p = { lat: Number(o.dataset.lat), lng: Number(o.dataset.lng), name: [text(s.mah), text(s.ilce), text(s.il)].filter(Boolean).join(', ') };
        if (!s.ilce.value) return p;
        try { const r = await (await fetch(api.konum + '?q=' + encodeURIComponent(p.name))).json(); if (r.lat != null && r.lng != null) return { ...p, lat: Number(r.lat), lng: Number(r.lng) }; } catch (e) {}
        return p;
    }
    // Yol servisi yanıt vermezse: kuş uçuşu mesafe x 1,3
    function straight(a, b) {
        const r = Math.PI / 180;
        const h = Math.sin((b.lat - a.lat) * r / 2) ** 2 + Math.cos(a.lat * r) * Math.cos(b.lat * r) * Math.sin((b.lng - a.lng) * r / 2) ** 2;
        return Math.round(12742 * Math.asin(Math.sqrt(h)) * 1.3);
    }
    function countTo(goal) {
        const from = shown; shown = goal;
        const el = $('sonuc-km');
        if (calm) { el.textContent = goal.toLocaleString('tr-TR'); return; }
        const t0 = performance.now();
        const tick = (now) => { if (shown !== goal) return; const t = Math.min(1, Math.max(0, (now - t0) / 900)); el.textContent = Math.round(from + (goal - from) * (1 - (1 - t) ** 3)).toLocaleString('tr-TR'); if (t < 1) requestAnimationFrame(tick); };
        requestAnimationFrame(tick);
    }
    function drawMap(a, b, coords) {
        const box = document.querySelector('.np-dist__map');
        if (typeof L === 'undefined') { box.hidden = true; return; }
        box.hidden = false;
        if (!map) { map = L.map('map', { scrollWheelZoom: false }); L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>' }).addTo(map); }
        if (layer) layer.remove();
        const line = coords || [[a.lat, a.lng], [b.lat, b.lng]];
        const dot = (p, color) => L.circleMarker([p.lat, p.lng], { radius: 9, color: '#fff', weight: 3, fillColor: color, fillOpacity: 1 });
        layer = L.layerGroup([L.polyline(line, { color: '#fff', weight: 9, opacity: 0.9 }), L.polyline(line, { color: '#0b719e', weight: 5, className: 'np-draw' }), dot(a, '#092a3b'), dot(b, '#0b719e')]).addTo(map);
        map.invalidateSize();
        map.fitBounds(L.latLngBounds(line), { padding: [40, 40], maxZoom: 13 });
    }
    async function calc() {
        document.dispatchEvent(new CustomEvent('np-route', { detail: { from: text(S.from.il), to: text(S.to.il) } }));
        const id = ++run;
        if (!S.from.il.value || !S.to.il.value) { $('sonuc').hidden = true; return; }
        const [a, b] = await Promise.all([point(S.from), point(S.to)]);
        if (id !== run) return;
        if (a.name === b.name) {
            $('sonuc').hidden = false; $('sonuc-rota').textContent = a.name + ' içinde'; $('sonuc-sure').textContent = 'Şehir içi mesafe için iki farklı ilçe seçin.'; countTo(0); drawMap(a, b);
            return;
        }
        let km = straight(a, b), minutes = null, coords = null;
        try {
            const r = await (await fetch(`https://router.project-osrm.org/route/v1/driving/${a.lng},${a.lat};${b.lng},${b.lat}?overview=full&geometries=geojson`, { signal: AbortSignal.timeout(9000) })).json();
            if (r.code === 'Ok') { km = Math.round(r.routes[0].distance / 1000); minutes = Math.round(r.routes[0].duration / 60); coords = r.routes[0].geometry.coordinates.map((c) => [c[1], c[0]]); }
        } catch (e) {}
        if (id !== run) return;
        $('sonuc').hidden = false;
        $('sonuc-rota').textContent = a.name + ' → ' + b.name;
        $('sonuc-sure').textContent = minutes === null ? 'Yaklaşık mesafe' : 'Araçla yaklaşık ' + (minutes >= 60 ? Math.floor(minutes / 60) + ' saat ' : '') + (minutes % 60 ? (minutes % 60) + ' dakika' : '');
        $('sonuc-ihale').href = ihaleUrl + '?' + new URLSearchParams({ nereden: text(S.from.il), nereye: text(S.to.il) });
        countTo(km);
        drawMap(a, b, coords);
        save(a.name, b.name, km);
    }
    let saveTimer;
    function save(from, to, km) {
        clearTimeout(saveTimer);
        saveTimer = setTimeout(() => fetch(api.kaydet, { method: 'POST', headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': @json(csrf_token()), Accept: 'application/json' }, body: JSON.stringify({ from, to, km, route: from + ' → ' + to }) }).then(history).catch(() => {}), 2500);
    }
    async function history() {
        try {
            const list = (await (await fetch(api.gecmis, { headers: { Accept: 'application/json' }, cache: 'no-store' })).json()).data || [];
            if (!list.length) return;
            $('gecmis').replaceChildren(...list.map((x) => { const d = document.createElement('div'); d.className = 'np-hist'; const b = document.createElement('b'); const s = document.createElement('span'); b.textContent = Number(x.km).toLocaleString('tr-TR') + ' km'; s.textContent = x.route; d.append(b, s); return d; }));
        } catch (e) {}
    }
    Object.values(S).forEach((s) => {
        s.il.addEventListener('change', () => { loadDistricts(s); calc(); });
        s.ilce.addEventListener('change', () => { loadHoods(s); calc(); });
        s.mah.addEventListener('change', calc);
    });
    $('yer-degistir').addEventListener('click', async (e) => {
        e.currentTarget.classList.toggle('is-turned');
        const keep = (s) => ({ il: s.il.value, ilce: s.ilce.value, mah: s.mah.value });
        const a = keep(S.from), b = keep(S.to);
        S.from.il.value = b.il; S.to.il.value = a.il;
        await Promise.all([loadDistricts(S.from, b), loadDistricts(S.to, a)]);
        calc();
    });
    fetch(api.il).then((r) => r.json()).then((r) => {
        const list = (r.data || []).filter((p) => p.latitude != null);
        [S.from, S.to].forEach((s) => fill(s.il, 'İl seçin', list));
        const q = new URLSearchParams(location.search);
        [['nereden', S.from], ['nereye', S.to]].forEach(([k, s]) => { const o = [...s.il.options].find((x) => x.value && x.text === q.get(k)); if (o) { s.il.value = o.value; loadDistricts(s); } });
        calc();
    }).catch(() => [S.from, S.to].forEach((s) => fill(s.il, 'İller yüklenemedi', [])));
    history();
})();
</script>
@endpush
@endsection
