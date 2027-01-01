@extends('layouts.app')

@section('title', 'Satılık ve Kiralık Nakliye Araçları - NakliyePark')
@section('meta_description', 'Satılık ve kiralık nakliye araçları. Kamyon, kamyonet, panelvan ve tır ilanlarını şehre göre arayın, kendi aracınızı ilana koyun.')

@section('content')
@php $filtreli = request()->hasAny(['listing_type', 'vehicle_type', 'city']) && collect(request()->only(['listing_type', 'vehicle_type', 'city']))->filter()->isNotEmpty(); @endphp
<section class="bg-kraft-200 text-zinc-900 overflow-hidden dark:bg-zinc-900 dark:text-white">
    <div class="np-wide pt-12 sm:pt-16 grid lg:grid-cols-[minmax(0,1fr)_auto] items-end gap-8">
        <div class="pb-24 sm:pb-28">
            <h1 class="np-display np-rise">Nakliye araçları pazarı</h1>
            <p class="mt-4 max-w-xl text-lg np-rise" style="--n:1">Kamyonunuzu satın, kiraya verin ya da yenisini bulun. İlanları nakliyeciler verir.</p>
            @if(auth()->user()?->isNakliyeci() && Route::has('nakliyeci.pazaryeri.create'))<a href="{{ route('nakliyeci.pazaryeri.create') }}" class="btn-primary min-h-[52px] px-7 mt-6">İlan ver</a>@elseif(auth()->guest())<a href="{{ route('register', ['role' => 'nakliyeci']) }}" class="btn-touch bg-zinc-900 text-white hover:bg-black min-h-[52px] px-7 mt-6">Aracımı ilana koy</a>@endif
        </div>
        <div class="hidden lg:block np-park" aria-hidden="true">@include('partials.art', ['name' => 'kamyon', 'class' => 'w-[38rem]'])</div>
    </div>
</section>
<div class="np-wide -mt-14 relative pb-20">
    <form method="get" action="{{ route('pazaryeri.index') }}" class="np-filter" role="search">
        <div class="p-4 sm:p-5 flex flex-wrap items-center gap-3">
            <div class="np-seg !w-auto" role="group" aria-label="İlan tipi">@foreach(['' => 'Hepsi'] + $listingTypes as $key => $label)<label><input type="radio" name="listing_type" value="{{ $key }}" @checked((string) request('listing_type') === (string) $key) onchange="this.form.requestSubmit()"><span>{{ $label }}</span></label>@endforeach</div>
            <label for="city" class="sr-only">Şehir</label>
            <select name="city" id="city" aria-label="Şehir" class="input-touch flex-1 min-w-40"><option value="">Tüm iller</option>@foreach(array_keys(config('turkey_city_coordinates', [])) as $s)<option value="{{ $s }}" @selected(request('city') === $s)>{{ $s }}</option>@endforeach</select>
            <button type="submit" class="btn-primary min-h-[48px] px-7">Ara</button>
        </div>
        <div class="px-4 sm:px-5 pb-5 flex gap-2 overflow-x-auto scrollbar-hide">@foreach(['' => 'Tüm araçlar'] + $vehicleTypes as $key => $label)<label class="np-pick"><input type="radio" name="vehicle_type" value="{{ $key }}" class="sr-only" @checked((string) request('vehicle_type') === (string) $key) onchange="this.form.requestSubmit()"><span>{{ $label }}</span></label>@endforeach</div>
    </form>
    <div class="mt-8 mb-5 flex items-center justify-between min-h-[44px]"><p class="text-xl font-semibold tracking-tight">{{ $listings->total() }} araç ilanı</p>@if($filtreli)<a href="{{ route('pazaryeri.index') }}" class="np-link">Filtreleri temizle</a>@endif</div>
    @if($listings->isEmpty())
        <div class="rounded-3xl bg-kraft-50 dark:bg-zinc-900 p-8 sm:p-14 flex flex-wrap items-center gap-10">@include('partials.art', ['name' => 'kamyon', 'class' => 'w-80'])<div><h2 class="np-h2">{{ $filtreli ? 'Bu aramaya uyan araç yok' : 'İlk araç ilanını siz verin' }}</h2><p class="np-lead mt-2">{{ $filtreli ? 'Başka bir araç tipi ya da şehir deneyin.' : 'Nakliyeci hesabıyla ilan vermek birkaç dakika sürer.' }}</p></div></div>
    @else
        <div class="grid sm:grid-cols-2 xl:grid-cols-3 gap-5" data-stagger>
            @foreach($listings as $item)
                <article class="np-lift group relative rounded-3xl overflow-hidden border border-zinc-200 dark:border-zinc-800 bg-white dark:bg-zinc-900 flex flex-col">
                    <div class="aspect-[16/10] overflow-hidden relative">
                        @if($item->image_path)<img src="{{ asset('storage/'.$item->image_path) }}" alt="" loading="lazy" class="np-zoom w-full h-full object-cover">@else<span class="np-zoom w-full h-full flex items-center justify-center {{ $item->id % 2 ? 'bg-emerald-100 dark:bg-emerald-950' : 'bg-kraft-100 dark:bg-zinc-800' }}">@include('partials.art', ['name' => in_array($item->vehicle_type, ['tir', 'lowbed'], true) ? 'tir' : 'truck', 'class' => 'w-24'])</span>@endif
                        <span class="absolute left-4 top-4 rounded-full px-3.5 py-1.5 text-sm font-medium {{ $item->listing_type === 'rent' ? 'bg-kraft-300 text-kraft-900' : 'bg-emerald-600 text-white' }}">{{ $listingTypes[$item->listing_type] ?? $item->listing_type }}</span>
                    </div>
                    <div class="p-6 flex flex-col flex-1">
                        <h2 class="text-xl font-semibold tracking-[-0.02em] leading-snug"><a href="{{ route('pazaryeri.show', [$item, Str::slug($item->title)]) }}" class="after:absolute after:inset-0">{{ $item->title }}</a></h2>
                        <p class="mt-1.5 text-zinc-600 dark:text-zinc-400">{{ implode(', ', array_filter([$vehicleTypes[$item->vehicle_type] ?? null, $item->year ? $item->year.' model' : null, $item->city])) }}</p>
                        <p class="mt-auto pt-5 text-[1.75rem] font-semibold tracking-[-0.03em] tabular-nums">@if($item->price){{ number_format($item->price, 0, ',', '.') }} ₺@if($item->listing_type === 'rent')<span class="text-base font-normal tracking-normal text-zinc-500"> / gün</span>@endif @else<span class="text-lg tracking-normal">Fiyat için arayın</span>@endif</p>
                    </div>
                </article>
            @endforeach
        </div>
        @if($listings->hasPages())<div class="mt-10">{{ $listings->links() }}</div>@endif
    @endif
</div>
@endsection
