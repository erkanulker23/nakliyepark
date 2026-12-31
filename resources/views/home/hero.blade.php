@php
    $iller = array_keys(config('turkey_city_coordinates', []));
    $mapRoutes = $sonIhaleler->map(fn ($i) => [$i->from_city, $i->to_city])->filter(fn ($r) => in_array($r[0], $iller, true) && in_array($r[1], $iller, true) && $r[0] !== $r[1])->values()->all();
    if (count($mapRoutes) < 3) {
        $mapRoutes = [['İstanbul', 'Ankara'], ['İzmir', 'Antalya'], ['Ankara', 'Trabzon'], ['Bursa', 'Gaziantep'], ['Antalya', 'İstanbul'], ['Adana', 'Diyarbakır'], ['Samsun', 'İzmir'], ['Erzurum', 'Konya']];
    }
@endphp
<section class="np-hero bg-emerald-950 text-white" id="np-stage">
    <div class="np-wide relative pt-12 sm:pt-16 lg:pt-20">
        <div class="np-hero-map">@include('partials.turkey-map', ['mode' => 'demo', 'routes' => $mapRoutes])</div>
        <div class="relative max-w-2xl">
            <h1 class="np-display np-rise">Taşınmanızı ihaleye açın, nakliyeciler fiyat versin</h1>
            <p class="mt-6 max-w-xl text-lg sm:text-xl leading-relaxed text-emerald-100 np-rise" style="--n:1">Nereden nereye taşınacağınızı yazın. Onaylı firmalar teklif göndersin, siz karşılaştırıp seçin.</p>
        </div>
        <form action="{{ route('ihale.create') }}" method="get" class="np-heroform np-rise" style="--n:2">
            <div class="np-field np-field--from">
                <label for="hero-nereden">Nereden</label>
                <select id="hero-nereden" name="nereden"><option value="">İl seçin</option>@foreach($iller as $il)<option>{{ $il }}</option>@endforeach</select>
            </div>
            <div class="np-field np-field--to">
                <label for="hero-nereye">Nereye</label>
                <select id="hero-nereye" name="nereye"><option value="">İl seçin</option>@foreach($iller as $il)<option>{{ $il }}</option>@endforeach</select>
            </div>
            <div class="np-field">
                <label for="hero-hizmet">Ne taşınacak</label>
                <select id="hero-hizmet" name="hizmet">@foreach(\App\Models\Ihale::serviceTypeLabels() as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach</select>
            </div>
            <button type="submit" class="np-herobtn">Ücretsiz teklif al</button>
        </form>
        <p class="np-map-label relative mt-4 min-h-7 text-emerald-200" aria-live="polite" data-default="Üyelik gerekmez. Rotanızı seçin, haritada görün.">Üyelik gerekmez. Rotanızı seçin, haritada görün.</p>
    </div>
    @include('partials.road', ['class' => 'text-emerald-900 mt-10 lg:mt-20'])
</section>
