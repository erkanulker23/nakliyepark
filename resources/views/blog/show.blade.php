@extends('layouts.app')

@php
    $metaTitle = $post->meta_title ?: ($post->title . ' - NakliyePark');
    $metaDesc = $post->meta_description && ! str_contains($post->meta_description, 'NakliyePark blogda:') ? $post->meta_description : ($post->teaser ?: $post->title.': NakliyePark taşınma rehberi.');
    $canonicalUrl = route('blog.show', $post->slug);
    $imageUrl = $post->image
        ? (Str::startsWith($post->image, 'http') ? $post->image : asset('storage/'.$post->image))
        : asset('icons/icon-192.png');
@endphp

@section('title', $metaTitle)
@section('meta_description', $metaDesc)
@section('canonical_url', $canonicalUrl)
@section('og_image', $imageUrl)

@push('meta')
<meta property="og:type" content="article">
@if($post->published_at)
<meta property="article:published_time" content="{{ $post->published_at->toIso8601String() }}">
@endif
@endpush

@php
    $breadcrumbItems = [
        ['name' => 'Anasayfa', 'url' => route('home')],
        ['name' => 'Blog', 'url' => route('blog.index')],
        ['name' => $post->title, 'url' => null],
    ];
@endphp
@include('partials.structured-data-breadcrumb')

@push('structured_data')
@php
    $articleSchema = [
        '@context' => 'https://schema.org',
        '@type' => 'Article',
        'headline' => $post->title,
        'description' => $metaDesc,
        'image' => $imageUrl,
        'datePublished' => $post->published_at?->toIso8601String(),
        'dateModified' => $post->updated_at->toIso8601String(),
        'author' => ['@type' => 'Organization', 'name' => 'NakliyePark'],
        'publisher' => [
            '@type' => 'Organization',
            'name' => 'NakliyePark',
            'logo' => ['@type' => 'ImageObject', 'url' => asset('icons/icon-192.png')],
        ],
        'mainEntityOfPage' => ['@type' => 'WebPage', '@id' => $canonicalUrl],
    ];
@endphp
<script type="application/ld+json">{!! json_encode($articleSchema, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}</script>
@endpush

@section('content')
@php
    $dakika = max(1, (int) ceil(count(preg_split('/\s+/u', trim(strip_tags($post->content)), -1, PREG_SPLIT_NO_EMPTY)) / 200));
    $icerikReklam = \App\Models\AdZone::getForPagePosition('blog_show', 'icerik', 1)->first();
    $blogContent = str_replace('[reklam]', $icerikReklam ? view('partials.blog-ad-incontent', ['reklam' => $icerikReklam])->render() : '', $post->content);
@endphp
<div class="np-readbar" aria-hidden="true"></div>
<article>
    <header class="bg-emerald-950 text-white overflow-hidden">
        <div class="np-wide grid lg:grid-cols-[minmax(0,1.15fr)_minmax(0,1fr)] gap-10 lg:gap-16 items-center py-12 sm:py-16">
            <div>
                <nav class="text-emerald-200" aria-label="Sayfa yolu"><a href="{{ route('blog.index') }}" class="hover:underline underline-offset-4">Taşınma rehberi</a>@if($post->category)<span aria-hidden="true"> / </span><a href="{{ route('blog.index', ['category' => $post->category->slug]) }}" class="hover:underline underline-offset-4">{{ $post->category->name }}</a>@endif</nav>
                <h1 class="mt-5 text-[2.5rem] sm:text-[3.5rem] leading-[1.06] font-semibold tracking-[-0.035em] text-balance np-rise">{{ $post->title }}</h1>
                @if($post->excerpt && $post->excerpt === $post->teaser)<p class="mt-5 text-lg sm:text-xl leading-relaxed text-emerald-100 np-rise" style="--n:1">{{ $post->excerpt }}</p>@endif
                <p class="mt-6 text-emerald-200"><time datetime="{{ $post->published_at?->toIso8601String() }}">{{ $post->published_at?->locale('tr')->translatedFormat('j F Y') }}</time>, {{ $dakika }} dakikada okunur</p>
            </div>
            <div class="overflow-hidden rounded-[2rem] aspect-[16/11] np-rise" style="--n:2">@include('blog.partials.cover', ['post' => $post, 'eager' => true])</div>
        </div>
    </header>
    <div class="np-readgrid np-wide py-12 sm:py-16 grid lg:grid-cols-[15rem_minmax(0,44rem)_minmax(0,1fr)] gap-10 xl:gap-16 items-start">
        <nav class="np-toc hidden lg:block sticky top-28" aria-label="Bu yazıda" hidden><p class="font-semibold mb-3">Bu yazıda</p><ol></ol></nav>
        <div class="min-w-0 lg:col-start-2">
            <div class="blog-article-content" id="yazi">{!! $blogContent !!}</div>
            <div class="mt-12 pt-6 border-t border-zinc-200 dark:border-zinc-800 flex flex-wrap items-center gap-x-6">
                <span class="font-medium">Paylaş</span>
                <a class="np-link" href="https://wa.me/?text={{ urlencode($post->title.' '.$canonicalUrl) }}" target="_blank" rel="noopener noreferrer">WhatsApp</a>
                <a class="np-link" href="https://twitter.com/intent/tweet?url={{ urlencode($canonicalUrl) }}&text={{ urlencode($post->title) }}" target="_blank" rel="noopener noreferrer">X</a>
                <a class="np-link" href="https://www.linkedin.com/sharing/share-offsite/?url={{ urlencode($canonicalUrl) }}" target="_blank" rel="noopener noreferrer">LinkedIn</a>
            </div>
        </div>
        <aside class="lg:col-start-2 xl:col-start-3 xl:row-start-1 xl:sticky xl:top-28 space-y-6 xl:max-w-sm">
            <div class="rounded-[2rem] bg-kraft-100 dark:bg-zinc-900 p-7">
                @include('partials.art', ['name' => 'price', 'class' => 'np-plate w-18'])
                <h2 class="mt-4 text-2xl font-semibold tracking-[-0.025em]">Taşınacak mısınız?</h2>
                <p class="mt-2 text-zinc-700 dark:text-zinc-300">İhale başlatın, onaylı firmalar size fiyat versin.</p>
                <a href="{{ route('ihale.create') }}" class="btn-primary w-full min-h-[52px] mt-6 text-base">İhale başlat</a>
                <a href="{{ route('tools.price-estimator') }}" class="np-link mt-2">Önce tahmini fiyata bak</a>
            </div>
            @include('partials.ad-zone', ['sayfa' => 'blog_show', 'konum' => 'sidebar', 'limit' => 3])
        </aside>
    </div>
</article>
@push('scripts')
<script>
(function() {
    const heads = [...document.querySelectorAll('#yazi h2, #yazi h1')];
    const toc = document.querySelector('.np-toc');
    if (heads.length < 2) return;
    toc.hidden = false;
    const links = heads.map((h, i) => {
        h.id = h.id || 'bolum-' + (i + 1);
        const li = document.createElement('li');
        const a = document.createElement('a');
        a.href = '#' + h.id;
        a.textContent = h.textContent;
        li.appendChild(a);
        toc.querySelector('ol').appendChild(li);
        return a;
    });
    const mark = () => { let on = 0; heads.forEach((h, i) => { if (h.getBoundingClientRect().top < 160) on = i; }); links.forEach((a, i) => a.classList.toggle('is-on', i === on)); };
    addEventListener('scroll', mark, { passive: true });
    mark();
})();
</script>
@endpush

@if($otherPosts->isNotEmpty())
<section class="bg-emerald-50 dark:bg-zinc-900/60">
    <div class="np-wide np-section">
        <h2 class="np-h1">Sıradaki yazılar</h2>
        <div class="mt-10 grid md:grid-cols-3 gap-x-6 gap-y-12" data-stagger>@foreach($otherPosts->take(3) as $other)@include('blog.partials.card', ['post' => $other, 'level' => 3])@endforeach</div>
    </div>
</section>
@endif
@endsection
