@extends('layouts.app')

@php
    $metaTitle = $post->meta_title ?: ($post->title . ' - NakliyePark');
    $metaDesc = $post->meta_description && ! str_contains($post->meta_description, 'NakliyePark blogda:') ? $post->meta_description : ($post->teaser ?: $post->title.': NakliyePark taşınma rehberi.');
    $canonicalUrl = route('blog.show', $post->slug);
    $imageUrl = $post->image
        ? (Str::startsWith($post->image, 'http') ? $post->image : asset('storage/'.$post->image))
        : asset('img/paylasim.jpg');
@endphp

@section('title', $metaTitle)
@section('meta_description', $metaDesc)
@section('canonical_url', $canonicalUrl)
@section('og_image', $imageUrl)
@section('og_type', 'article')

@push('meta')
<meta property="article:modified_time" content="{{ $post->updated_at->toIso8601String() }}">
@if($post->category)<meta property="article:section" content="{{ $post->category->name }}">@endif
@if($post->published_at)
<meta property="article:published_time" content="{{ $post->published_at->toIso8601String() }}">
@endif
@endpush

@php
    $breadcrumbItems = [
        ['name' => 'Anasayfa', 'url' => route('home')],
        ['name' => 'Blog', 'url' => route('blog.index')],
        ...($post->category ? [['name' => $post->category->name, 'url' => route('blog.index', ['category' => $post->category->slug])]] : []),
        ['name' => $post->title, 'url' => null],
    ];
@endphp
@include('partials.structured-data-breadcrumb')

@push('structured_data')
@php
    $articleSchema = [
        '@context' => 'https://schema.org',
        '@type' => 'BlogPosting',
        'headline' => $post->title,
        'description' => $metaDesc,
        'image' => $imageUrl,
        'datePublished' => $post->published_at?->toIso8601String(),
        'dateModified' => $post->updated_at->toIso8601String(),
        'author' => ['@type' => 'Organization', 'name' => 'NakliyePark'],
        'publisher' => [
            '@type' => 'Organization',
            'name' => 'NakliyePark',
            'logo' => ['@type' => 'ImageObject', 'url' => asset('icons/icon-512.png')],
        ],
        'inLanguage' => 'tr',
        'articleSection' => $post->category?->name,
        'mainEntityOfPage' => ['@type' => 'WebPage', '@id' => $canonicalUrl],
    ];
@endphp
<script type="application/ld+json">{!! json_encode(array_filter($articleSchema), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}</script>
@endpush

@section('content')
@php
    $dakika = max(1, (int) ceil(count(preg_split('/\s+/u', trim(strip_tags($post->content)), -1, PREG_SPLIT_NO_EMPTY)) / 200));
    $yazi = \App\Support\YaziDuzeni::hazirla((string) $post->content);
    $basliklar = count($yazi['basliklar']) >= 2 ? $yazi['basliklar'] : [];
    $icerikReklam = \App\Models\AdZone::getForPagePosition('blog_show', 'icerik', 1)->first();
    $icerik = \App\Support\YaziDuzeni::ortayaEkle($yazi['html'], view('blog.partials.ara-cagri')->render());
    $icerik = str_replace('[reklam]', $icerikReklam ? view('partials.blog-ad-incontent', ['reklam' => $icerikReklam])->render() : '', $icerik);
    $paylas = [
        ['WhatsApp', 'https://wa.me/?text='.urlencode($post->title.' '.$canonicalUrl)],
        ['X', 'https://twitter.com/intent/tweet?url='.urlencode($canonicalUrl).'&text='.urlencode($post->title)],
        ['Facebook', 'https://www.facebook.com/sharer/sharer.php?u='.urlencode($canonicalUrl)],
        ['LinkedIn', 'https://www.linkedin.com/sharing/share-offsite/?url='.urlencode($canonicalUrl)],
    ];
@endphp
<div class="np-readbar" aria-hidden="true"></div>
<article class="np-yazi">
    <header class="np-yazi__bas">
        <div class="np-wide">
            <nav class="np-yazi__yol" aria-label="Sayfa yolu"><a href="{{ route('home') }}">Ana sayfa</a><span aria-hidden="true">/</span><a href="{{ route('blog.index') }}">Taşınma rehberi</a>@if($post->category)<span aria-hidden="true">/</span><a href="{{ route('blog.index', ['category' => $post->category->slug]) }}">{{ $post->category->name }}</a>@endif</nav>
            <h1 class="np-rise">{{ $post->title }}</h1>
            @if($post->excerpt && $post->excerpt === $post->teaser)<p class="np-yazi__ozet np-rise" style="--n:1">{{ $post->excerpt }}</p>@endif
            <div class="np-yazi__kunye np-rise" style="--n:2">
                @include('partials.mark', ['class' => 'w-12 h-12'])
                <p><b>NakliyePark</b><span><time datetime="{{ $post->published_at?->toIso8601String() }}">{{ $post->published_at?->locale('tr')->translatedFormat('j F Y') }}</time>, {{ $dakika }} dakikada okunur</span></p>
            </div>
        </div>
    </header>
    <div class="np-wide"><div class="np-yazi__kapak np-rise {{ $post->image ? '' : 'is-cizim' }}" style="--n:3">@include('blog.partials.cover', ['post' => $post, 'eager' => true])@unless($post->image)@include('partials.art', ['name' => 'kamyon'])@endunless</div></div>

    <div class="np-wide np-yazi__govde {{ $basliklar ? 'has-icindekiler' : '' }}">
        @if($basliklar)
            <nav class="np-toc" aria-label="Bu yazıda">
                <details open><summary>Bu yazıda</summary><ol>@foreach($basliklar as $b)<li><a href="#{{ $b['id'] }}">{{ $b['ad'] }}</a></li>@endforeach</ol></details>
            </nav>
        @endif
        <div class="min-w-0">
            <div class="blog-article-content" id="yazi">{!! $icerik !!}</div>
            <div class="np-yazi__paylas">
                <p>Bu yazı işe yarar mı? Taşınacak bir arkadaşınıza gönderin.</p>
                <div>@foreach($paylas as [$ad, $url])<a href="{{ $url }}" target="_blank" rel="noopener noreferrer">{{ $ad }}</a>@endforeach<button type="button" data-kopyala="{{ $canonicalUrl }}">Bağlantıyı kopyala</button></div>
            </div>
        </div>
        <aside class="np-yazi__yan">
            <div class="np-yazi__kutu">
                <h2>Taşınacak mısınız?</h2>
                <p>İhale başlatın, onaylı firmalar size fiyat versin. Ücretsiz, üye olmanız gerekmez.</p>
                <a href="{{ route('ihale.create') }}" class="btn-touch w-full bg-white text-zinc-900 hover:bg-emerald-50 min-h-[54px] mt-6">İhale başlat</a>
                @include('partials.art', ['name' => 'kamyon', 'class' => 'np-yazi__kamyon'])
            </div>
            <ul class="np-yazi__arac">
                @foreach([['price', 'Tahmini fiyat', 'tools.price-estimator'], ['volume', 'Hacim hesaplama', 'tools.volume'], ['list', 'Kontrol listesi', 'tools.checklist']] as [$ikon, $ad, $rota])
                    <li><a href="{{ route($rota) }}">@include('partials.art', ['name' => $ikon, 'class' => 'w-9'])<span>{{ $ad }}</span></a></li>
                @endforeach
            </ul>
            @include('partials.ad-zone', ['sayfa' => 'blog_show', 'konum' => 'sidebar', 'limit' => 3])
        </aside>
    </div>
</article>
@push('scripts')
<script>
(function() {
    const kop = document.querySelector('[data-kopyala]');
    kop?.addEventListener('click', async () => {
        try { await navigator.clipboard.writeText(kop.dataset.kopyala); kop.textContent = 'Kopyalandı'; } catch (e) { kop.textContent = 'Kopyalanamadı'; }
        setTimeout(() => { kop.textContent = 'Bağlantıyı kopyala'; }, 2000);
    });
    const toc = document.querySelector('.np-toc');
    if (!toc) return;
    if (innerWidth < 1100) toc.querySelector('details').open = false;
    const links = [...toc.querySelectorAll('a')];
    const heads = links.map((a) => document.getElementById(a.hash.slice(1)));
    const mark = () => { let on = 0; heads.forEach((h, i) => { if (h && h.getBoundingClientRect().top < 170) on = i; }); links.forEach((a, i) => a.classList.toggle('is-on', i === on)); };
    addEventListener('scroll', mark, { passive: true });
    mark();
})();
</script>
@endpush

@if($otherPosts->isNotEmpty())
<section class="border-t border-zinc-200 dark:border-zinc-800">
    <div class="np-wide np-section">
        <div class="flex flex-wrap items-end justify-between gap-4"><h2 class="np-h1">Bunları da okuyun</h2><a href="{{ route('blog.index') }}" class="btn-secondary min-h-[48px]">Tüm yazılar</a></div>
        <div class="mt-10 grid md:grid-cols-3 gap-x-6 gap-y-12" data-stagger>@foreach($otherPosts->take(3) as $other)@include('blog.partials.card', ['post' => $other, 'level' => 3])@endforeach</div>
    </div>
</section>
@endif
@endsection
