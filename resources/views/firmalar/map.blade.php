@extends('layouts.app')

@php $bolge = $il ? trim(($ilce !== '' && ! $ilceBos ? $ilce.', ' : '').$il) : null; @endphp
@section('title', ($bolge ? $bolge.' Nakliye Firmaları Haritası' : 'Nakliye Firmaları Haritası: Bölgenizdeki Nakliyeciler').' - NakliyePark')
@section('meta_description', $bolge ? $bolge.' bölgesinde adresi olan onaylı nakliye firmalarını haritada görün, yorumlarını okuyun ve doğrudan teklif isteyin.' : 'İl ve ilçe seçin, o bölgede adresi olan onaylı nakliye firmalarını haritada görün. Yorumlarını okuyun, doğrudan teklif isteyin.')
@section('meta_robots', $il ? 'noindex, follow' : 'index, follow')

@push('styles')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="">
<style>
#firmalar-map { background: #d9edf6; z-index: 0; } .dark #firmalar-map { background: #08293a; }
/* Zoom controls – pill style */
#firmalar-map .leaflet-control-zoom {
    border: none !important;
    box-shadow: 0 4px 14px rgba(0,0,0,.12) !important;
    border-radius: 12px !important;
    overflow: hidden;
}
#firmalar-map .leaflet-control-zoom a {
    width: 40px !important;
    height: 38px !important;
    line-height: 38px !important;
    background: #fff !important;
    color: #374151 !important;
    border: none !important;
    border-radius: 0 !important;
    margin: 0 !important;
    font-size: 18px !important;
    transition: background .2s, color .2s;
}
#firmalar-map .leaflet-control-zoom a:first-child { border-radius: 12px 12px 0 0 !important; }
#firmalar-map .leaflet-control-zoom a:last-child { border-radius: 0 0 12px 12px !important; }
#firmalar-map .leaflet-control-zoom a:hover {
    background: #0b719e !important;
    color: #fff !important;
}
.dark #firmalar-map .leaflet-control-zoom a {
    background: rgba(24,24,27,.95) !important;
    color: #e4e4e7 !important;
}
.dark #firmalar-map .leaflet-control-zoom a:hover {
    background: #0b719e !important;
    color: #fff !important;
}
#firmalar-map .leaflet-control-attribution {
    font-size: 10px;
    opacity: .75;
    background: rgba(255,255,255,.9) !important;
    padding: 4px 8px !important;
    border-radius: 6px 0 0 0 !important;
}
.dark #firmalar-map .leaflet-control-attribution { background: rgba(24,24,27,.9) !important; }
.np-pin { display: grid; place-items: center; width: 40px; height: 40px; border-radius: 50% 50% 50% 0; transform: rotate(-45deg); background: #0b719e; border: 3px solid #fff; box-shadow: 0 6px 14px -4px rgb(9 42 59 / 0.55); }
.np-pin b { transform: rotate(45deg); color: #fff; font: 700 15px/1 inherit; font-family: inherit; }
.np-pin--kurumsal { background: #e8b94a; } .np-pin--kurumsal b { color: #3b2503; }
.np-pin--yok { background: #5d7683; } .np-pin--canli { border-color: #6ee7a8; }
.np-pop { padding: 1rem 1.125rem 1.125rem; font-family: inherit; }
.np-pop strong { display: block; font-size: 1.0625rem; letter-spacing: -0.01em; color: #14212a; } .np-pop span { display: block; margin-top: 2px; font-size: 0.9375rem; color: #55666f; }
.np-pop a { display: flex; align-items: center; justify-content: center; min-height: 42px; margin-top: 0.5rem; border-radius: 0.75rem; font-size: 0.9375rem; font-weight: 600; text-decoration: none; background: #eef7fb; color: #0a5d83 !important; }
.np-pop a:first-of-type { margin-top: 0.875rem; background: #0b719e; color: #fff !important; }
.dark .np-pop strong { color: #fff; } .dark .np-pop span { color: #a1a1aa; }
/* Popup – clean card */
#firmalar-map .leaflet-popup-content-wrapper {
    border-radius: 16px;
    padding: 0;
    overflow: hidden;
    box-shadow: 0 20px 40px -12px rgba(0,0,0,.2), 0 0 0 1px rgba(0,0,0,.04);
}
.dark #firmalar-map .leaflet-popup-content-wrapper {
    box-shadow: 0 20px 40px -12px rgba(0,0,0,.4);
}
#firmalar-map .leaflet-popup-content { margin: 0; min-width: 240px; }
.leaflet-popup-content-wrapper { background: #fff; }
.dark .leaflet-popup-content-wrapper { background: #27272a; }
.dark .leaflet-popup-content p { color: #fafafa !important; }
.dark .leaflet-popup-content p + p { color: #a1a1aa !important; }
</style>
@endpush

@section('content')
<section class="relative bg-emerald-950 text-white overflow-hidden">
    @include('partials.imza', ['class' => 'np-imza--sag'])
    <div class="np-wide relative pt-12 sm:pt-14 pb-28">
        <h1 class="np-display np-rise">{{ $bolge ? $bolge.' nakliyecileri' : 'Bölgenizdeki nakliyeciler' }}</h1>
        <p class="mt-4 text-lg text-emerald-100 max-w-2xl np-rise" style="--n:1">İl ve ilçe seçin, adresi orada olan onaylı firmaları haritada görün.</p>
    </div>
</section>
<div class="np-wide -mt-16 relative pb-20">
    <form method="get" action="{{ route('firmalar.map') }}" class="np-filter np-harita__ara" aria-label="Bölge seçin">
        @include('partials.yer-alani', ['il' => $il, 'ilce' => $ilce, 'seviye' => 2, 'zorunlu' => false, 'sinif' => 'np-harita__yer'])
        <button type="submit" class="btn-primary min-h-[54px] px-8">Firmaları göster</button>
        <a href="{{ route('firmalar.index') }}" class="btn-secondary min-h-[54px] px-6">Liste görünümü</a>
    </form>
    @if($ilSayilari->isNotEmpty())
        <p class="np-harita__iller" aria-label="En çok firma olan iller">@if($il)<a href="{{ route('firmalar.map') }}">Tüm Türkiye</a>@endif @foreach($ilSayilari as $ad => $sayi)<a href="{{ route('firmalar.map', ['city' => $ad]) }}" @if($il === $ad) aria-current="true" @endif>{{ $ad }} <b class="tabular-nums">{{ $sayi }}</b></a>@endforeach</p>
    @endif
    @if($ilceBos)<p class="mt-5 rounded-2xl bg-kraft-100 dark:bg-zinc-900 px-5 py-4" role="status">{{ $ilce }} ilçesinde kayıtlı firma yok. {{ $il }} ilindeki firmaları gösteriyoruz.</p>@endif

    @if($firmalar->isEmpty())
        <div class="mt-6 rounded-[2rem] bg-kraft-100 dark:bg-zinc-900 px-6 py-12 sm:p-14">
            <h2 class="np-h2">{{ $il ? $il.' ilinde kayıtlı firma henüz yok' : 'Haritada gösterilecek firma henüz yok' }}</h2>
            <p class="np-lead mt-3 max-w-2xl">İhale açarsanız başka illerden gelen firmalar da size fiyat verebilir.</p>
            <div class="mt-7 flex flex-wrap gap-3"><a href="{{ route('ihale.create') }}" class="btn-primary min-h-[52px] px-7">İhale başlat</a>@if($il)<a href="{{ route('firmalar.map') }}" class="btn-secondary min-h-[52px] px-7">Tüm Türkiye</a>@endif</div>
        </div>
    @else
        <div class="np-harita">
            <div class="np-harita__liste">
                <h2 class="px-5 pt-5 pb-3 text-xl font-semibold tracking-tight">{{ $firmalar->count() }} firma</h2>
                <ul>
                    @foreach($firmalar as $i => $c)
                        <li>
                            @include('firmalar.partials.logo', ['firma' => $c, 'boy' => 'w-14 h-14 text-xl', 'enfazla' => 1.5])
                            <div class="min-w-0 flex-1">
                                <a href="{{ route('firmalar.show', $c) }}" class="block font-semibold truncate hover:underline underline-offset-4">{{ $c->name }}</a>
                                <p class="text-[0.9375rem] text-zinc-600 dark:text-zinc-400 truncate">{{ implode(', ', array_filter([$c->district, $c->city])) }}@if($c->reviews_count > 0), {{ number_format((float) $c->reviews_avg_rating, 1, ',', '.') }} puan @endif</p>
                                @if($c->harita['canli'])<p class="text-sm font-medium text-[#16805a]">Şu an yolda, canlı konum</p>@endif
                            </div>
                            <button type="button" class="np-harita__git" data-index="{{ $i }}" aria-label="{{ $c->name }} firmasını haritada göster">@include('partials.art', ['name' => 'map-pin', 'class' => 'w-7'])</button>
                        </li>
                    @endforeach
                </ul>
            </div>
            <div class="np-harita__alan">
                <div id="firmalar-map" data-noktalar="{{ $noktalar->toJson() }}" role="region" aria-label="Firma haritası"><p class="p-6">Harita yükleniyor. Açılmazsa listedeki firmalara doğrudan girebilirsiniz.</p></div>
                <p class="mt-3 text-sm text-zinc-600 dark:text-zinc-400">İğneler ilçe merkezini gösterir. Açık adres firmanın kendi sayfasındadır.</p>
            </div>
        </div>
    @endif
</div>
@endsection

@push('scripts')
@if($firmalar->isNotEmpty())
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
<script>
(function() {
    const el = document.getElementById('firmalar-map');
    if (!el || typeof L === 'undefined') return;
    const noktalar = JSON.parse(el.dataset.noktalar);
    el.replaceChildren();
    const map = L.map(el, { zoomControl: true, scrollWheelZoom: false });
    map.zoomControl.setPosition('topright');
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>', maxZoom: 19 }).addTo(map);
    const yap = (tur, metin, yol) => { const d = document.createElement(tur); d.textContent = metin; if (yol) d.href = yol; return d; };
    const igneler = noktalar.map((n) => {
        const b = document.createElement('b');
        b.textContent = (n.name || 'F').trim().charAt(0).toLocaleUpperCase('tr');
        const icon = L.divIcon({ className: '', html: '<div class="np-pin np-pin--' + (n.duzey || 'yok') + (n.canli ? ' np-pin--canli' : '') + '">' + b.outerHTML + '</div>', iconSize: [40, 40], iconAnchor: [20, 46], popupAnchor: [0, -42] });
        const kutu = document.createElement('div');
        kutu.className = 'np-pop';
        kutu.append(yap('strong', n.name), yap('span', n.yer), yap('a', 'Teklif iste', n.teklif), yap('a', 'Firma sayfası', n.url));
        return L.marker([n.lat, n.lng], { icon, title: n.name }).addTo(map).bindPopup(kutu, { maxWidth: 280, minWidth: 220 });
    });
    map.fitBounds(noktalar.map((n) => [n.lat, n.lng]), { padding: [50, 50], maxZoom: 11 });
    document.querySelectorAll('.np-harita__git').forEach((d) => d.addEventListener('click', () => {
        const m = igneler[+d.dataset.index];
        map.setView(m.getLatLng(), 13);
        m.openPopup();
        if (innerWidth < 1024) el.scrollIntoView({ block: 'center', behavior: 'smooth' });
    }));
})();
</script>
@endif
@endpush
