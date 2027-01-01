@extends('layouts.app')

@php $buKategori = $selectedCategory ? $categories->firstWhere('slug', $selectedCategory) : null; @endphp
@section('title', ($buKategori ? $buKategori->name.' Yazıları - Taşınma Rehberi' : 'Taşınma Rehberi ve Nakliyat Blogu').' - NakliyePark')
@section('meta_description', $buKategori ? $buKategori->name.' konusundaki taşınma ve nakliyat yazıları. Hazırlık, fiyat ve firma seçimi için pratik bilgiler.' : 'Taşınma hazırlığı, nakliyat fiyatları ve doğru firma seçimi üzerine rehber yazılar. Taşınmadan önce bilmeniz gerekenler.')
@if($buKategori)@section('canonical_url', route('blog.index', ['category' => $buKategori->slug]))@elseif($selectedCategory)@section('meta_robots', 'noindex, follow')@endif
@if(($searchQuery ?? '') !== '')@section('meta_robots', 'noindex, follow')@endif

@section('content')
@php $one = $posts->currentPage() === 1 && ! $selectedCategory && ($searchQuery ?? '') === '' ? $posts->first() : null; @endphp
<section class="bg-kraft-100 dark:bg-zinc-900 overflow-hidden">
    <div class="np-wide pt-12 sm:pt-16 grid lg:grid-cols-[minmax(0,1fr)_auto] gap-8 items-end">
        <div class="pb-12 sm:pb-16">
            <h1 class="np-display">{{ $buKategori->name ?? 'Taşınma rehberi' }}</h1>
            <p class="np-lead mt-4 max-w-xl !text-zinc-700 dark:!text-zinc-300">Fiyatlar, paketleme, firma seçimi. Her hafta yeni bir yazı.</p>
            <form action="{{ route('blog.index') }}" method="get" role="search" class="mt-7 flex gap-2 max-w-lg">
                <label for="blog-q" class="sr-only">Yazılarda ara</label>
                <input type="search" id="blog-q" name="q" value="{{ $searchQuery ?? '' }}" placeholder="Ne öğrenmek istiyorsunuz?" class="input-touch min-h-[56px] text-lg !border-transparent">
                <button type="submit" class="btn-primary min-h-[56px] px-7 text-base">Ara</button>
            </form>
        </div>
        <div class="hidden lg:flex items-end -mb-3">@include('partials.art', ['name' => 'kamyon', 'class' => 'w-[36rem]'])</div>
    </div>
</section>
<div class="np-wide pt-6 pb-20">
    @if($categories->isNotEmpty())
        <nav class="flex gap-2 overflow-x-auto scrollbar-hide py-2 -mx-4 px-4 sm:mx-0 sm:px-0" aria-label="Kategoriler">
            @foreach($categories->prepend((object) ['slug' => null, 'name' => 'Tümü']) as $cat)
                @php $aktif = ($selectedCategory ?: null) === $cat->slug; @endphp
                <a href="{{ $cat->slug ? route('blog.index', ['category' => $cat->slug]) : route('blog.index') }}" @if($aktif) aria-current="page" @endif class="np-pick"><span class="{{ $aktif ? 'is-on' : '' }}">{{ $cat->name }}</span></a>
            @endforeach
        </nav>
    @endif

    @include('partials.ad-zone', ['sayfa' => 'blog', 'konum' => 'ust', 'limit' => 2])

    @if($posts->isEmpty())
        <div class="mt-14">
            <h2 class="text-2xl font-semibold tracking-tight">Yazı bulunamadı</h2>
            <p class="mt-2 text-zinc-600 dark:text-zinc-400">Başka bir kelime deneyin ya da tüm yazılara dönün.</p>
            <a href="{{ route('blog.index') }}" class="btn-secondary mt-6">Tüm yazılar</a>
        </div>
    @else
        @if($one)
            <article class="group relative mt-8 rounded-[2rem] overflow-hidden bg-emerald-950 text-white grid lg:grid-cols-[1.25fr_1fr]">
                <div class="overflow-hidden aspect-[16/10] lg:aspect-auto lg:min-h-[26rem]">@include('blog.partials.cover', ['post' => $one, 'eager' => true])</div>
                <div class="p-7 sm:p-12 flex flex-col justify-center">
                    <p class="text-emerald-200">{{ implode(', ', array_filter(['Yeni yazı', $one->category?->name, $one->published_at?->locale('tr')->translatedFormat('j F Y')])) }}</p>
                    <h2 class="mt-4 text-3xl sm:text-[2.75rem] leading-[1.12] font-semibold tracking-[-0.03em] text-balance"><a href="{{ route('blog.show', $one->slug) }}" class="np-underline after:absolute after:inset-0">{{ $one->title }}</a></h2>
                    @if($one->teaser)<p class="mt-5 text-lg leading-relaxed text-emerald-100">{{ $one->teaser }}</p>@endif
                </div>
            </article>
        @endif
        <div class="mt-12 grid sm:grid-cols-2 lg:grid-cols-3 gap-x-6 gap-y-14" data-stagger>
            @foreach($one ? $posts->skip(1) : $posts as $post)@include('blog.partials.card', ['post' => $post, 'level' => 2])@endforeach
        </div>
        @if($posts->hasPages())<div class="mt-14">{{ $posts->links() }}</div>@endif
    @endif

    @include('partials.ad-zone', ['sayfa' => 'blog', 'konum' => 'alt', 'limit' => 2])
</div>
@endsection
