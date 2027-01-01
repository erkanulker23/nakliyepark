@extends('layouts.app')

@section('title', 'Nakliyat Defteri: Yük ve Boş Dönüş İlanları - NakliyePark')
@section('meta_description', 'Nakliyat defteri: Yük ilanları ve boş dönüş ilanları. Nakliye firmaları yük ve dönüş ilanlarını burada paylaşır. Ücretsiz ilan verin.')

@section('content')
@php
    $filtreli = request()->hasAny(['nereden', 'nereye', 'tarih', 'ara']);
    $reklamlar = \App\Models\AdZone::getForPagePosition('defter', 'sidebar', 5);
@endphp
<section class="bg-emerald-950 text-white overflow-hidden">
    <div class="np-wide pt-12 sm:pt-16 pb-24 flex flex-wrap items-end justify-between gap-8">
        <div class="max-w-2xl">
            <h1 class="np-display np-rise">Nakliyat defteri</h1>
            <p class="mt-4 text-lg text-emerald-100 np-rise" style="--n:1">Yükü olan da boş dönen de buraya yazar. İlanı görün, firmaya hemen yanıt verin.</p>
            <a href="#yaz" class="btn-touch mt-7 bg-white text-zinc-900 hover:bg-emerald-50 min-h-[56px] px-8 text-lg np-rise" style="--n:2">Deftere yaz</a>
        </div>
        <dl class="flex gap-8 sm:gap-12 np-rise" style="--n:2">
            @foreach(['Bugün' => $todayCount, 'Bu hafta' => $weekCount, 'Toplam ilan' => $totalCount] as $ad => $sayi)
                <div class="flex flex-col-reverse"><dt class="text-emerald-200">{{ $ad }}</dt><dd class="text-4xl sm:text-5xl font-semibold tracking-[-0.03em] tabular-nums" data-count="{{ $sayi }}">{{ number_format($sayi, 0, ',', '.') }}</dd></div>
            @endforeach
        </dl>
    </div>
</section>
<div class="np-wide -mt-12 relative pb-20">
    <form method="GET" action="{{ route('defter.index') }}" class="np-filter p-3 sm:p-4" role="search">
        <div class="flex gap-2">
            <label for="defter-ara" class="sr-only">Defterde ara</label>
            <input id="defter-ara" type="search" name="ara" value="{{ request('ara') }}" class="input-touch min-h-[56px] text-lg !border-transparent" placeholder="Şehir ya da yük arayın">
            @foreach(['nereden', 'nereye', 'tarih'] as $k)@if(request($k))<input type="hidden" name="{{ $k }}" value="{{ request($k) }}">@endif @endforeach
            <button type="submit" class="btn-primary min-h-[56px] px-8 text-base">Ara</button>
        </div>
        <div class="flex gap-2 overflow-x-auto scrollbar-hide pt-3">
            @foreach($popularCities as $city)
                @php $aktif = request('nereden') === $city; @endphp
                <a href="{{ route('defter.index', array_merge(request()->only(['nereye', 'tarih', 'ara']), $aktif ? [] : ['nereden' => $city])) }}" @if($aktif) aria-current="true" @endif class="np-pick"><span class="{{ $aktif ? 'is-on' : '' }}">{{ $city }}</span></a>
            @endforeach
            @if($filtreli)<a href="{{ route('defter.index') }}" class="np-link px-3 whitespace-nowrap">Temizle</a>@endif
        </div>
    </form>
    <div class="mt-6">@include('partials.ad-zone', ['sayfa' => 'defter', 'konum' => 'ust', 'limit' => 2])</div>

    <div class="mt-8 grid lg:grid-cols-[minmax(0,1fr)_21rem] xl:grid-cols-[minmax(0,1fr)_24rem] gap-8 xl:gap-12 items-start">
        <div class="min-w-0 space-y-4">
            @include('defter.partials.yaz')
            @forelse($ilanlar as $ilan)
                @php $gold = $ilan->company->hasPackage(); @endphp
                <article class="np-ledger {{ $gold ? 'np-hat--'.$ilan->company->paketDuzeyi() : '' }}">
                    <div class="flex items-center gap-3">
                        @include('firmalar.partials.logo', ['firma' => $ilan->company, 'boy' => 'w-12 h-12 text-lg', 'renk' => $gold ? 'np-dolgu--'.$ilan->company->paketDuzeyi() : 'bg-emerald-600 text-white'])
                        <div class="min-w-0 flex-1">
                            @if($show_firmalar_page ?? true)<a href="{{ route('firmalar.show', $ilan->company) }}" class="font-semibold hover:underline underline-offset-4">{{ $ilan->company->name }}</a>@else<span class="font-semibold">{{ $ilan->company->name }}</span>@endif
                            <p class="text-sm text-zinc-500 dark:text-zinc-400">{{ $ilan->created_at->locale('tr')->diffForHumans() }}</p>
                        </div>
                        @if($gold)@include('firmalar.partials.gold-seal', ['firma' => $ilan->company, 'class' => 'np-seal--k'])@endif
                    </div>
                    <p class="np-ledger__route"><a href="{{ route('defter.show', $ilan) }}">{{ $ilan->from_city }}</a><span class="np-ledger__line" aria-hidden="true"></span><span class="sr-only">varış</span><a href="{{ route('defter.show', $ilan) }}">{{ $ilan->to_city }}</a></p>
                    @if($ilan->description)<p class="leading-relaxed whitespace-pre-line text-zinc-700 dark:text-zinc-300">{{ $ilan->description }}</p>@endif
                    <div class="mt-3">@include('partials.defter-share-buttons', ['url' => route('defter.show', $ilan), 'title' => 'Nakliyat Defteri - Yük İlanı: '.$ilan->company->name.' - '.$ilan->from_city.' → '.$ilan->to_city, 'label' => 'Paylaş', 'buttonClass' => 'inline-flex items-center justify-center w-11 h-11 rounded-lg text-zinc-500 hover:text-emerald-600 hover:bg-emerald-50 dark:hover:bg-zinc-800 transition-colors'])</div>
                    @if($ilan->yanitlar->isNotEmpty())
                        <div class="mt-4 space-y-2">
                            @foreach($ilan->yanitlar as $yanit)
                                <div class="rounded-2xl rounded-tl-md bg-zinc-100 dark:bg-zinc-800 px-4 py-3">
                                    <p class="text-sm"><b>{{ $yanit->company->name }}</b> <span class="text-zinc-500 dark:text-zinc-400">{{ $yanit->created_at->locale('tr')->diffForHumans() }}</span></p>
                                    <p class="mt-0.5 whitespace-pre-line">{{ $yanit->body }}</p>
                                </div>
                            @endforeach
                        </div>
                    @endif
                            {{-- Yanıtla (sadece nakliyeci, kendi ilanı değilse) — tıklanınca açılır --}}
                            @auth
                                @if(auth()->user()->isNakliyeci() && auth()->user()->company?->isApproved() && $ilan->company_id !== auth()->user()->company?->id)
                                    <div class="mt-4 pt-4 border-t border-zinc-200 dark:border-zinc-700">
                                        <details class="yanit-details group">
                                            <summary class="inline-flex items-center gap-2 cursor-pointer list-none py-2 px-4 rounded-lg border border-emerald-400 dark:border-emerald-500 bg-emerald-50 dark:bg-emerald-900/20 text-sm font-medium text-emerald-700 dark:text-emerald-300 hover:bg-emerald-100 dark:hover:bg-emerald-900/30 transition-colors w-fit">
                                                <span class="inline-block transition-transform group-open:rotate-90" aria-hidden="true">▶</span>
                                                Yanıt yaz
                                            </summary>
                                            <div class="mt-3 pl-5">
                                                <form method="POST" action="{{ route('nakliyeci.ledger.reply.store', $ilan) }}" class="flex flex-col sm:flex-row gap-2">
                                                    @csrf
                                                    <label class="sr-only" for="yanit-{{ $ilan->id }}">Yanıtınız</label>
                                                    <textarea id="yanit-{{ $ilan->id }}" name="body" rows="2" class="input-touch text-sm flex-1 resize-none" placeholder="Bu ilana yanıt yazın (örn. bu güzergahta boşum, yük birleştirebiliriz...)" maxlength="2000" required>{{ old('body') }}</textarea>
                                                    <button type="submit" class="btn-primary shrink-0 self-end sm:self-auto py-2.5 px-4 text-sm">Gönder</button>
                                                </form>
                                            </div>
                                        </details>
                                    </div>
                                @endif
                            @else
                                <p class="mt-4 pt-4 border-t border-zinc-200 dark:border-zinc-700 text-xs text-zinc-500 dark:text-zinc-400">
                                    Bu ilana yanıt yazmak için <a href="{{ route('login') }}" class="text-emerald-600 dark:text-emerald-400 hover:underline">nakliyeci girişi</a> yapın.
                                </p>
                            @endauth
                </article>
            @empty
                <div class="rounded-3xl bg-kraft-50 dark:bg-zinc-900 p-10 flex flex-wrap items-center gap-8">
                    @include('partials.art', ['name' => 'boxes', 'class' => 'w-24'])
                    <div><h2 class="np-h2">{{ $filtreli ? 'Bu aramaya uyan ilan yok' : 'Defter şu an boş' }}</h2><p class="np-lead mt-2">{{ $filtreli ? 'Başka bir şehir deneyin.' : 'İlk ilanı siz yazın.' }}</p>@if($filtreli)<a href="{{ route('defter.index') }}" class="btn-primary mt-5">Tüm ilanlar</a>@endif</div>
                </div>
            @endforelse
            @if($ilanlar->hasPages())<div class="pt-6">{{ $ilanlar->links() }}</div>@endif
            <div class="pt-4">@include('partials.ad-zone', ['sayfa' => 'defter', 'konum' => 'alt', 'limit' => 2])</div>
        </div>

        <aside class="lg:sticky lg:top-24 space-y-6" aria-label="Reklam ve öne çıkanlar">
            @foreach($reklamlar as $reklam)
                <div class="np-ad">
                    <span class="np-ad__tag">Reklam</span>
                    @if($reklam->isCode()){!! $reklam->kod !!}@else
                        @if($reklam->link)<a href="{{ $reklam->link }}" target="_blank" rel="noopener noreferrer nofollow sponsored" class="block group">@endif
                        @if($reklam->resim)<span class="block overflow-hidden rounded-2xl"><img src="{{ $reklam->resim }}" alt="{{ $reklam->baslik ?? 'Reklam' }}" class="np-zoom w-full aspect-[16/10] object-cover" loading="lazy"></span>@endif
                        @if($reklam->baslik)<span class="block mt-3 text-lg font-semibold tracking-tight">{{ $reklam->baslik }}</span>@endif
                        @if($reklam->link)</a>@endif
                    @endif
                </div>
            @endforeach
            @if(($show_firmalar_page ?? true) && $goldFirmalar->isNotEmpty())
                <section aria-labelledby="gold-defter">
                    <h2 id="gold-defter" class="text-2xl font-semibold tracking-[-0.025em]">Öne çıkan firmalar</h2>
                    <div class="mt-4 grid sm:grid-cols-2 lg:grid-cols-1 gap-4" data-stagger>
                        @foreach($goldFirmalar as $firma)
                            @include('firmalar.partials.gold-card', ['mini' => true])
                        @endforeach
                    </div>
                </section>
            @endif
            <a href="{{ route('contact.index', ['konu' => 'Reklam']) }}" class="np-adslot group">
                @include('partials.art', ['name' => 'office', 'class' => 'w-16'])
                <span class="block text-xl font-semibold tracking-tight mt-3">Reklamınız burada olsun</span>
                <span class="block mt-1 text-zinc-700 dark:text-zinc-300">Defteri açan nakliyecilere görünün. Bize yazın.</span>
            </a>
            @if($sonIhaleler->isNotEmpty())
                <section class="rounded-3xl bg-emerald-50 dark:bg-zinc-900 p-6">
                    <h2 class="text-xl font-semibold tracking-tight">Yeni müşteri ihaleleri</h2>
                    <ul class="mt-3">@foreach($sonIhaleler as $ihale)<li><a href="{{ route('ihaleler.show', $ihale) }}" class="np-link w-full">{{ $ihale->from_city }}@if($ihale->to_city) → {{ $ihale->to_city }}@endif</a></li>@endforeach</ul>
                    <a href="{{ route('ihaleler.index') }}" class="btn-primary w-full mt-4">Teklif ver</a>
                </section>
            @endif
        </aside>
    </div>
</div>

@endsection
