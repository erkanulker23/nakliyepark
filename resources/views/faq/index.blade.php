@extends('layouts.app')

@section('title', 'Sıkça Sorulan Sorular - NakliyePark')
@section('meta_description', 'Nakliye ve NakliyePark platformu hakkında sık sorulan sorular: müşteri ve nakliyeci için ayrı SSS.')

@php
    $breadcrumbItems = [
        ['name' => 'Anasayfa', 'url' => route('home')],
        ['name' => 'Sıkça Sorulan Sorular', 'url' => null],
    ];
    $allFaqsForSchema = $faqsMusteri->merge($faqsNakliyeci)->unique('id')->sortBy('sort_order')->values();
@endphp
@include('partials.structured-data-breadcrumb')

@if($allFaqsForSchema->isNotEmpty())
@push('structured_data')
@php
    $faqSchema = [
        '@context' => 'https://schema.org',
        '@type' => 'FAQPage',
        'mainEntity' => $allFaqsForSchema->map(fn($f) => [
            '@type' => 'Question',
            'name' => $f->question,
            'acceptedAnswer' => ['@type' => 'Answer', 'text' => strip_tags($f->answer)],
        ])->values()->all(),
    ];
@endphp
<script type="application/ld+json">{!! json_encode($faqSchema, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
@endpush
@endif

@section('content')
@php $gruplar = array_filter(['musteri' => $faqsMusteri, 'nakliyeci' => $faqsNakliyeci], fn ($g) => $g->isNotEmpty()); @endphp
<section class="bg-emerald-950 text-white">
    <div class="np-wide pt-14 sm:pt-20 pb-24">
        <h1 class="np-display np-rise">Neyi merak ediyorsunuz?</h1>
        <div class="mt-8 max-w-2xl rounded-3xl bg-white p-2 np-rise" style="--n:1"><label for="sss-search" class="sr-only">Sorularda ara</label><input type="search" id="sss-search" autocomplete="off" placeholder="Örneğin: teklif, ücret, sigorta" class="w-full min-h-[60px] px-5 rounded-2xl bg-transparent text-zinc-900 placeholder-zinc-500 text-lg focus:outline-none focus:bg-emerald-50"></div>
    </div>
</section>
<div class="np-wide -mt-10 relative pb-20 grid lg:grid-cols-[minmax(0,1fr)_22rem] gap-8 xl:gap-14 items-start">
    <div class="rounded-[2rem] bg-white dark:bg-zinc-950 lg:p-8 lg:-ml-8 pt-14 sm:pt-16">
        @if(count($gruplar) > 1)
            <div class="np-seg max-w-md" role="group" aria-label="Kimin için">@foreach(['musteri' => 'Taşınıyorum', 'nakliyeci' => 'Nakliyeciyim'] as $k => $ad)<label><input type="radio" name="sss-grup" value="{{ $k }}" @checked($loop->first)><span>{{ $ad }}</span></label>@endforeach</div>
        @endif
        @forelse($gruplar as $k => $faqs)
            <div class="np-rows mt-6" data-sss="{{ $k }}" @if(! $loop->first) hidden @endif>
                @foreach($faqs as $faq)<details class="np-faq sss-item" name="sss-{{ $k }}"><summary class="text-xl !min-h-[76px]">{{ $faq->question }}</summary><div class="pb-7 pr-8 max-w-3xl text-lg leading-relaxed text-zinc-700 dark:text-zinc-300">{!! nl2br(e($faq->answer)) !!}</div></details>@endforeach
            </div>
        @empty
            <p class="np-lead">Sorular yakında eklenecek. O zamana kadar bize yazabilirsiniz.</p>
        @endforelse
        <p id="sss-empty-msg" class="np-lead py-10" hidden>Bununla ilgili bir soru bulamadık. Bize yazın, yanıtlayalım.</p>
    </div>
    <aside class="lg:sticky lg:top-24 lg:mt-24 rounded-[2rem] bg-kraft-100 dark:bg-zinc-900 p-7">
        @include('partials.art', ['name' => 'mesaj', 'class' => 'np-plate w-18'])
        <h2 class="np-h2 mt-4">Cevabı bulamadınız mı?</h2>
        <p class="mt-2 text-zinc-700 dark:text-zinc-300">Bize yazın, e-postayla yanıtlayalım.</p>
        <a href="{{ route('contact.index') }}" class="btn-primary w-full min-h-[52px] mt-6 text-base">Bize yazın</a>
    </aside>
</div>
@push('scripts')
<script>
(function() {
    const search = document.getElementById('sss-search');
    const groups = [...document.querySelectorAll('[data-sss]')];
    const empty = document.getElementById('sss-empty-msg');
    const run = () => {
        const q = search.value.trim().toLocaleLowerCase('tr');
        const picked = document.querySelector('input[name="sss-grup"]:checked');
        let seen = 0;
        groups.forEach((g) => {
            // Arama iki gruba birden bakar
            g.hidden = !q && picked && g.dataset.sss !== picked.value;
            g.querySelectorAll('.sss-item').forEach((d) => { d.hidden = !!q && !d.textContent.toLocaleLowerCase('tr').includes(q); if (!d.hidden && !g.hidden) seen++; });
        });
        empty.hidden = seen > 0 || !groups.length;
    };
    search.addEventListener('input', run);
    document.querySelectorAll('input[name="sss-grup"]').forEach((r) => r.addEventListener('change', () => { search.value = ''; run(); }));
})();
</script>
@endpush
@endsection
