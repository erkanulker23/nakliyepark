@php
    $me = auth()->user();
    $nav = array_filter([
        ['İhaleler', 'ihaleler.index', 'ihaleler.*', true],
        ['Firmalar', 'firmalar.index', 'firmalar.*', $show_firmalar_page ?? true],
        ['Defter', 'defter.index', 'defter.*', $show_defter_page ?? true],
        ['Pazaryeri', 'pazaryeri.index', 'pazaryeri.*', $show_pazaryeri_page ?? true],
    ], fn ($n) => $n[3]);
    $tools = array_filter([
        ['Tahmini fiyat', 'tools.price-estimator', true],
        ['Hacim hesaplama', 'tools.volume', true],
        ['Mesafe hesaplama', 'tools.distance', true],
        ['Taşınma kontrol listesi', 'tools.checklist', true],
        ['Taşınma takvimi', 'tools.moving-calendar', true],
        ['Firma sorgula', 'tools.company-lookup', $show_firmalar_page ?? true],
        ['Haritada nakliyeci bul', 'firmalar.map', $show_firmalar_page ?? true],
    ], fn ($t) => $t[2]);
    $canCreate = ! $me || ! $me->isNakliyeci();
@endphp
<a href="#icerik" class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-[200] btn-primary">İçeriğe geç</a>
<header class="sticky top-0 z-50 bg-white dark:bg-zinc-950 border-b border-zinc-200 dark:border-zinc-800 safe-top">
    <div class="np-wide flex items-center justify-between gap-4 h-16 sm:h-[72px]">
        <a href="{{ url('/') }}" class="site-brand flex items-center shrink-0" aria-label="NakliyePark ana sayfa">
            @if(!empty($site_logo_url) || !empty($site_logo_dark_url ?? null))
                @if(!empty($site_logo_url))<img src="{{ $site_logo_url }}" alt="NakliyePark" class="h-11 sm:h-14 w-auto max-w-[230px] object-contain dark:hidden" fetchpriority="high" width="180" height="44">@endif
                <img src="{{ ($site_logo_dark_url ?? null) ?: $site_logo_url }}" alt="NakliyePark" class="h-11 sm:h-14 w-auto max-w-[230px] object-contain hidden dark:block" width="180" height="44">
            @else
                <span class="text-xl tracking-tight text-zinc-800 dark:text-white">nakliye<strong class="font-bold text-emerald-600 dark:text-emerald-400">park</strong></span>
            @endif
        </a>

        <nav class="hidden lg:flex items-center gap-1" aria-label="Ana menü">
            @foreach($nav as [$label, $route, $match])
                <a href="{{ route($route) }}" class="np-nav" @if(request()->routeIs($match)) aria-current="page" @endif>{{ $label }}</a>
            @endforeach
            <div class="relative" id="tools-dropdown-wrap">
                <button type="button" class="np-nav tools-dropdown-btn cursor-pointer" aria-expanded="false" aria-controls="tools-dropdown-menu">
                    Hesaplama araçları
                    <svg class="w-4 h-4 transition-transform tools-dropdown-chevron" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                </button>
                <div id="tools-dropdown-menu" class="np-menu absolute left-0 top-full mt-1 w-60 rounded-xl border border-zinc-200 dark:border-zinc-700 bg-white dark:bg-zinc-900 shadow-lg py-2 z-50" hidden>
                    @foreach($tools as [$label, $route])<a href="{{ route($route) }}">{{ $label }}</a>@endforeach
                </div>
            </div>
        </nav>

        <div class="flex items-center gap-1 sm:gap-2">
            @if($show_blog_page ?? true)<a href="{{ route('blog.index') }}" class="hidden lg:inline-flex np-nav np-nav--ince" @if(request()->routeIs('blog.*')) aria-current="page" @endif>Blog</a>@endif
            <button type="button" id="theme-toggle" class="hidden lg:inline-flex np-nav cursor-pointer" aria-label="Açık veya koyu görünüm">
                <svg id="theme-icon-light" class="w-5 h-5 hidden" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-width="2" d="M12 3v2m0 14v2m9-9h-2M5 12H3m15.4-6.4L17 7M7 17l-1.4 1.4m12.8 0L17 17M7 7L5.6 5.6M16 12a4 4 0 11-8 0 4 4 0 018 0z"/></svg>
                <svg id="theme-icon-dark" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z"/></svg>
            </button>
            @auth
                @if($me->isAdmin())
                    <a href="{{ route('admin.dashboard') }}" class="hidden sm:inline-flex np-nav">Yönetim</a>
                @elseif($me->isNakliyeci())
                    <div class="relative hidden sm:block" id="firmam-dropdown-wrap">
                        <button type="button" class="np-nav firmam-dropdown-btn cursor-pointer" aria-expanded="false" aria-controls="firmam-dropdown-menu">
                            Firmam
                            <svg class="w-4 h-4 transition-transform firmam-dropdown-chevron" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                        </button>
                        <div id="firmam-dropdown-menu" class="np-menu absolute right-0 top-full mt-1 w-52 rounded-xl border border-zinc-200 dark:border-zinc-700 bg-white dark:bg-zinc-900 shadow-lg py-2 z-50" hidden>
                            <a href="{{ route('nakliyeci.dashboard') }}">Panel</a>
                            <a href="{{ route('nakliyeci.company.edit') }}">Firma bilgileri</a>
                            @if($show_pazaryeri_page ?? true)<a href="{{ route('nakliyeci.pazaryeri.index') }}">Pazaryeri ilanlarım</a>@endif
                            <form method="POST" action="{{ route('logout') }}">@csrf<button type="submit" class="w-full text-left px-4 py-2.5 text-sm text-zinc-700 dark:text-zinc-300 hover:bg-zinc-100 dark:hover:bg-zinc-800 cursor-pointer">Çıkış yap</button></form>
                        </div>
                    </div>
                @else
                    <a href="{{ route('musteri.dashboard') }}" class="hidden sm:inline-flex np-nav">İhalelerim</a>
                @endif
                @unless($me->isAdmin())@include('layouts.partials.notifications-dropdown')@endunless
            @else
                <a href="{{ route('login') }}" class="hidden sm:inline-flex np-nav">Giriş yap</a>
            @endauth
            @if($canCreate)<a href="{{ route('ihale.create') }}" class="btn-primary hidden sm:inline-flex">İhale başlat</a>@endif

            <details class="lg:hidden" id="mobile-menu">
                <summary class="np-nav cursor-pointer list-none [&::-webkit-details-marker]:hidden">Menü
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-width="2" d="M4 8h16M4 16h16"/></svg>
                </summary>
                <nav class="absolute inset-x-0 top-full max-h-[calc(100dvh-4rem)] overflow-y-auto bg-white dark:bg-zinc-950 border-b border-zinc-200 dark:border-zinc-800 shadow-lg" aria-label="Mobil menü">
                    <div class="np-wide pt-2 pb-28">
                        <div class="np-rows border-t-0">
                            @foreach($nav as [$label, $route])<a href="{{ route($route) }}" class="flex items-center min-h-[56px] text-lg font-medium">{{ $label }}</a>@endforeach
                            <details class="np-faq"><summary class="text-lg">Hesaplama araçları</summary><div class="np-menu pb-3">@foreach($tools as [$label, $route])<a href="{{ route($route) }}" class="!px-0 !text-base">{{ $label }}</a>@endforeach</div></details>
                            @if($show_blog_page ?? true)<a href="{{ route('blog.index') }}" class="flex items-center min-h-[56px] text-lg font-medium">Blog</a>@endif
                        </div>
                        <div class="mt-6 grid gap-3">
                            @guest
                                <a href="{{ route('login') }}" class="btn-secondary min-h-[52px] text-base">Giriş yap</a>
                                <a href="{{ route('register') }}" class="btn-secondary min-h-[52px] text-base">Üye ol</a>
                            @else
                                <a href="{{ $me->isAdmin() ? route('admin.dashboard') : ($me->isNakliyeci() ? route('nakliyeci.dashboard') : route('musteri.dashboard')) }}" class="btn-secondary min-h-[52px] text-base">Panelim</a>
                                <form method="POST" action="{{ route('logout') }}">@csrf<button type="submit" class="btn-secondary w-full min-h-[52px] text-base cursor-pointer">Çıkış yap</button></form>
                            @endguest
                        </div>
                    </div>
                </nav>
            </details>
        </div>
    </div>
</header>
