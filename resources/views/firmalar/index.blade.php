@extends('layouts.app')

@php $sehir = \App\Services\TurkiyeKonum::ilAdi($filters['city'] ?? null); $sadeceSehir = $sehir && empty($filters['q']) && empty($filters['service']) && $firmalar->total() > 0; @endphp
@section('title', ($sadeceSehir ? $sehir.' Evden Eve Nakliyat Firmaları' : 'Evden Eve Nakliyat Firmaları: Yorumlar ve Teklif').' - NakliyePark')
@section('meta_description', $sadeceSehir ? $sehir.' ilindeki '.$firmalar->total().' onaylı nakliye firması. Yorumlarını okuyun, hizmetlerini karşılaştırın ve beğendiğiniz firmadan doğrudan teklif isteyin.' : 'Onaylı nakliye firmaları listesi. Evden eve nakliyat, şehirler arası ve ofis taşıma firmalarını şehre göre bulun, yorumları okuyun, doğrudan teklif isteyin.')
@if($sadeceSehir)@section('canonical_url', route('firmalar.index', ['city' => $sehir]))@elseif(collect($filters)->filter()->isNotEmpty())@section('meta_robots', 'noindex, follow')@endif
@push('structured_data')
<script type="application/ld+json">{!! json_encode(['@context' => 'https://schema.org', '@type' => 'ItemList', 'name' => 'Nakliye firmaları', 'numberOfItems' => $firmalar->count(), 'itemListElement' => $firmalar->values()->map(fn ($f, $i) => ['@type' => 'ListItem', 'position' => $firmalar->firstItem() + $i, 'name' => $f->name, 'url' => route('firmalar.show', $f)])->all()], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
@endpush

@section('content')
@php
    [$goldlar, $digerleri] = $firmalar->partition(fn ($f) => $f->hasPackage());
    $filtreli = collect($filters)->filter()->isNotEmpty();
@endphp
<section class="bg-emerald-950 text-white overflow-hidden">
    <div class="np-wide pt-12 sm:pt-16 pb-24 sm:pb-28 relative">
        <h1 class="np-display max-w-4xl np-rise">{{ $sadeceSehir ? $sehir.' nakliye firmaları' : 'Nakliye firmanızı seçin' }}</h1>
        <p class="mt-4 max-w-xl text-lg text-emerald-100 np-rise" style="--n:1">Listedeki her firma tarafımızca onaylandı. Yorumlarını okuyun, beğendiğinizden doğrudan teklif isteyin.</p>
        <a href="{{ route('firmalar.map') }}" class="btn-touch mt-6 bg-white/10 hover:bg-white/20 text-white min-h-[48px] np-rise" style="--n:2">Haritada göster</a>
        <div class="hidden xl:block absolute right-12 bottom-12 np-floaty">@include('partials.art', ['name' => 'kamyon', 'class' => 'w-[34rem]'])</div>
    </div>
</section>
<div class="np-wide -mt-14 relative pb-20">
    <form method="get" action="{{ route('firmalar.index') }}" class="np-heroform np-filter !mt-0 !max-w-none" role="search" aria-label="Firma ara">
        <div class="np-field"><label for="q">Firma</label><input type="search" name="q" id="q" value="{{ $filters['q'] ?? '' }}" placeholder="Adıyla arayın"></div>
        <div class="np-field"><label for="city">Şehir</label><select name="city" id="city"><option value="">Tüm şehirler</option>@foreach($cities as $city)<option value="{{ $city }}" @selected(($filters['city'] ?? '') === $city)>{{ $city }}</option>@endforeach</select></div>
        <div class="np-field"><label for="service">Hizmet</label><select name="service" id="service"><option value="">Hepsi</option>@foreach($serviceLabels as $key => $label)<option value="{{ $key }}" @selected(($filters['service'] ?? '') === $key)>{{ $label }}</option>@endforeach</select></div>
        <button type="submit" class="np-herobtn">Firma bul</button>
    </form>
    @if($filtreli)<p class="mt-4 flex items-center gap-4"><span><b class="tabular-nums">{{ $firmalar->total() }}</b> firma bulundu</span><a href="{{ route('firmalar.index') }}" class="np-link">Filtreleri temizle</a></p>@endif

    @if($firmalar->isEmpty())
        <div class="mt-12 rounded-3xl bg-kraft-50 dark:bg-zinc-900 px-6 py-12 sm:p-14 grid sm:grid-cols-[1fr_auto] gap-8 items-center">
            <div>
                <h2 class="np-h2">Bu aramaya uyan firma yok</h2>
                <p class="np-lead mt-3">Şehri ya da hizmeti değiştirin. İsterseniz ihale açın, uygun firmalar size yazsın.</p>
                <div class="mt-7 flex flex-wrap gap-3"><a href="{{ route('ihale.create') }}" class="btn-primary min-h-[52px] px-7">İhale başlat</a><a href="{{ route('firmalar.index') }}" class="btn-secondary min-h-[52px] px-7">Tüm firmalar</a></div>
            </div>
            @include('partials.art', ['name' => 'office', 'class' => 'w-32'])
        </div>
    @endif

    @if($goldlar->isNotEmpty())
        <section class="mt-14" aria-labelledby="gold-baslik">
            <h2 id="gold-baslik" class="np-h1">Öne çıkan firmalar</h2>
            <p class="np-lead mt-3">Ücretli üyeliği olan firmalar. Sıra, üyelik paketine göredir.</p>
            @foreach(['kurumsal', 'profesyonel', 'baslangic'] as $duzey)
                @php $grup = $goldlar->filter(fn ($f) => $f->paketDuzeyi() === $duzey); @endphp
                @if($grup->isNotEmpty())<div class="np-golds np-golds--{{ $duzey }} mt-6" data-stagger>@foreach($grup as $firma)@include('firmalar.partials.gold-card')@endforeach</div>@endif
            @endforeach
        </section>
    @endif

    @if($digerleri->isNotEmpty())
        <section class="mt-16" aria-labelledby="diger-baslik">
            <h2 id="diger-baslik" class="np-h2">{{ $goldlar->isNotEmpty() ? 'Diğer onaylı firmalar' : 'Onaylı firmalar' }}</h2>
            <div class="mt-6 grid sm:grid-cols-2 xl:grid-cols-3 gap-4" data-stagger>
                @foreach($digerleri as $firma)
                    <a href="{{ route('firmalar.show', $firma) }}" class="np-firm np-lift">
                        @include('firmalar.partials.logo', ['firma' => $firma])
                        <span class="min-w-0">
                            <span class="block text-lg font-semibold tracking-tight truncate">{{ $firma->name }}</span>
                            <span class="block text-zinc-600 dark:text-zinc-400">{{ $firma->city ?: 'Türkiye geneli' }}</span>
                            @if($firma->reviews_count > 0)<span class="block text-sm mt-0.5">{{ number_format((float) $firma->reviews_avg_rating, 1, ',', '.') }} puan, {{ $firma->reviews_count }} yorum</span>@endif
                        </span>
                    </a>
                @endforeach
            </div>
        </section>
    @endif
    @if($firmalar->hasPages())<div class="mt-10">{{ $firmalar->links() }}</div>@endif

    <section class="mt-16 np-goldband">
        <div>
            <h2 class="np-h1 !text-inherit">Firmanız burada, en üstte olsun</h2>
            <p class="mt-3 text-lg max-w-xl">Üye paketi olan firmalar listede üstte çıkar, rozet taşır ve kartlarından doğrudan teklif alır.</p>
        </div>
        <a href="{{ auth()->user()?->isNakliyeci() ? route('nakliyeci.paketler.index') : route('register', ['role' => 'nakliyeci']) }}" class="btn-touch bg-zinc-900 text-white hover:bg-black min-h-[56px] px-8 text-lg">{{ auth()->user()?->isNakliyeci() ? 'Paketleri gör' : 'Firmamı kaydet' }}</a>
    </section>
</div>
@endsection
