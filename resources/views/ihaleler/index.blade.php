@extends('layouts.app')

@section('title', 'Açık Nakliye İhaleleri - NakliyePark')
@section('meta_description', 'Açık nakliye ihaleleri: evden eve, şehirler arası, ofis taşıma ve parça eşya talepleri. Şehir, tarih ve hizmete göre filtreleyin, teklif verin.')
@if(collect($filters)->filter()->isNotEmpty())@section('meta_robots', 'noindex, follow')@endif

@section('content')
@php
    $filtreli = collect($filters)->except('sort')->filter()->isNotEmpty();
    $rotalar = $ihaleler->map(fn ($i) => [$i->from_city, $i->to_city])->values()->all();
@endphp
<section class="bg-emerald-950 text-white">
    <div class="np-wide pt-12 sm:pt-16 pb-24 sm:pb-28">
        <h1 class="np-display">Açık ihaleler</h1>
        <p class="mt-4 max-w-xl text-lg text-emerald-100">Taşınmak isteyenlerin yayındaki talepleri. Açın, inceleyin, teklifinizi verin.</p>
    </div>
</section>
<div class="np-wide -mt-14 sm:-mt-16 relative pb-20">
    <form method="get" action="{{ route('ihaleler.index') }}" class="np-filter" role="search" aria-label="İhale filtreleri">
        <div class="np-heroform !mt-0 !shadow-none !max-w-none">
            <div class="np-field np-field--from"><label for="from_city">Nereden</label><input type="text" name="from_city" id="from_city" value="{{ $filters['from_city'] ?? '' }}" placeholder="Şehir" list="from_city_list" autocomplete="off"><datalist id="from_city_list">@foreach($filterOptions['cities_from'] as $c)<option value="{{ $c }}">@endforeach</datalist></div>
            <div class="np-field np-field--to"><label for="to_city">Nereye</label><input type="text" name="to_city" id="to_city" value="{{ $filters['to_city'] ?? '' }}" placeholder="Şehir" list="to_city_list" autocomplete="off"><datalist id="to_city_list">@foreach($filterOptions['cities_to'] as $c)<option value="{{ $c }}">@endforeach</datalist></div>
            <div class="np-field"><label for="sort">Sırala</label><select name="sort" id="sort">@foreach(['newest' => 'En yeni', 'date_asc' => 'Tarihi en yakın', 'date_desc' => 'Tarihi en uzak', 'volume_desc' => 'Hacmi en büyük', 'teklif_desc' => 'En çok teklif alan'] as $key => $label)<option value="{{ $key }}" @selected(($filters['sort'] ?? 'newest') === $key)>{{ $label }}</option>@endforeach</select></div>
            <button type="submit" class="np-herobtn">İhale bul</button>
        </div>
        <div class="px-4 sm:px-6 pb-5 pt-1 flex flex-wrap items-center gap-2">
            @foreach(['' => 'Tümü'] + $filterOptions['service_types'] as $key => $label)
                <label class="np-pick"><input type="radio" name="service_type" value="{{ $key }}" class="sr-only" @checked(($filters['service_type'] ?? '') === (string) $key) onchange="this.form.requestSubmit()"><span>{{ $label }}</span></label>
            @endforeach
            <details class="basis-full" @if(!empty($filters['move_date_from']) || !empty($filters['move_date_to']) || !empty($filters['volume_min'])) open @endif>
                <summary class="np-link cursor-pointer">Tarih ve hacim</summary>
                <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 pt-2">
                    <div><label for="move_date_from" class="block text-sm mb-1.5">En erken</label><input type="date" name="move_date_from" id="move_date_from" value="{{ $filters['move_date_from'] ?? '' }}" class="input-touch"></div>
                    <div><label for="move_date_to" class="block text-sm mb-1.5">En geç</label><input type="date" name="move_date_to" id="move_date_to" value="{{ $filters['move_date_to'] ?? '' }}" class="input-touch"></div>
                    <div><label for="volume_min" class="block text-sm mb-1.5">En az hacim (m³)</label><input type="number" name="volume_min" id="volume_min" value="{{ $filters['volume_min'] ?? '' }}" min="0" step="1" class="input-touch"></div>
                </div>
            </details>
        </div>
    </form>

    @include('partials.ad-zone', ['sayfa' => 'ihale_list', 'konum' => 'ust', 'limit' => 2])

    <div class="mt-10 grid xl:grid-cols-[minmax(0,1fr)_27rem] gap-8 items-start">
        <div>
            @if($ihaleler->count() > 0)
                <div class="mb-5 flex items-center justify-between min-h-[44px]">
                    <p class="text-xl font-semibold tracking-tight"><span class="tabular-nums">{{ $ihaleler->total() }}</span> ihale teklif bekliyor</p>
                    @if($filtreli)<a href="{{ route('ihaleler.index') }}" class="np-link">Filtreleri temizle</a>@endif
                </div>
                <div class="grid md:grid-cols-2 gap-5" data-stagger>
                    @foreach($ihaleler as $ihale)@include('ihaleler.partials.card', ['ihale' => $ihale])@endforeach
                </div>
                @if($ihaleler->hasPages())<div class="mt-10">{{ $ihaleler->links() }}</div>@endif
                @include('partials.ad-zone', ['sayfa' => 'ihale_list', 'konum' => 'alt', 'limit' => 2])
            @else
                <div class="rounded-3xl bg-kraft-50 dark:bg-zinc-900 px-6 py-12 sm:p-14 grid sm:grid-cols-[1fr_auto] gap-8 items-center">
                    <div>
                        @if($filtreli)
                            <h2 class="np-h2">Bu filtrelere uyan ihale yok</h2>
                            <p class="np-lead mt-3">Şehri veya tarihi değiştirip yeniden deneyin.</p>
                            <a href="{{ route('ihaleler.index') }}" class="btn-primary min-h-[52px] px-7 mt-7">Filtreleri temizle</a>
                        @else
                            <h2 class="np-h2">İlk ihaleyi siz başlatın</h2>
                            <p class="np-lead mt-3">Şu an açık ihale yok. Taşınacaksanız birkaç dakikada ihale açın; nakliyeciyseniz kaydolun, yeni ihalelere teklif verin.</p>
                            <div class="mt-7 flex flex-wrap gap-3">
                                <a href="{{ route('ihale.create') }}" class="btn-primary min-h-[52px] px-7">İhale başlat</a>
                                @guest<a href="{{ route('register') }}" class="btn-secondary min-h-[52px] px-7">Firma olarak kaydol</a>@endguest
                            </div>
                        @endif
                    </div>
                    @include('partials.art', ['name' => 'boxes', 'class' => 'w-32'])
                </div>
            @endif
        </div>
        <aside class="hidden xl:block sticky top-24 rounded-3xl bg-emerald-950 text-white p-6">
            @include('partials.turkey-map', ['mode' => 'list', 'routes' => $rotalar])
            <p class="np-map-label mt-3 min-h-7 text-emerald-200" data-default="Bir ihalenin üstüne gelin, rotası çizilsin.">Bir ihalenin üstüne gelin, rotası çizilsin.</p>
            <div class="mt-5 pt-5 border-t border-emerald-800">
                <h2 class="text-xl font-semibold tracking-tight">Siz de mi taşınıyorsunuz?</h2>
                <p class="mt-1 text-emerald-100">Firmalar size de fiyat versin.</p>
                <a href="{{ route('ihale.create') }}" class="btn-touch mt-4 w-full bg-white text-zinc-900 hover:bg-emerald-50 min-h-[48px]">İhale başlat</a>
            </div>
        </aside>
    </div>
</div>
@endsection
