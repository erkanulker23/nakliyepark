@if($faqsHomeMusteri->isNotEmpty() || $faqsHomeNakliyeci->isNotEmpty())
<section class="bg-kraft-50 dark:bg-zinc-900/60">
    <div class="np-wide np-section grid lg:grid-cols-[minmax(0,24rem)_minmax(0,1fr)] gap-10 lg:gap-20">
        <div class="lg:sticky lg:top-28 self-start">
            <h2 class="np-h1">Aklınıza takılanlar</h2>
            @include('partials.art', ['name' => 'faq', 'class' => 'w-24 mt-8 hidden lg:block'])
            <div class="mt-8"><a href="{{ route('faq.index') }}" class="btn-secondary min-h-[48px]">Tüm sorular</a></div>
        </div>
        <div class="space-y-12">
            @foreach(['Taşınanlar için' => $faqsHomeMusteri, 'Nakliyeciler için' => $faqsHomeNakliyeci] as $grup => $faqs)
                @if($faqs->isNotEmpty())
                    <div>
                        <h3 class="mb-3 text-zinc-600 dark:text-zinc-400">{{ $grup }}</h3>
                        <div class="np-rows [&>*]:!border-kraft-200 !border-kraft-200 dark:[&>*]:!border-zinc-800 dark:!border-zinc-800">
                            @foreach($faqs as $faq)
                                <details class="np-faq"><summary class="text-lg">{{ $faq->question }}</summary><div class="pb-6 pr-8 text-lg leading-relaxed text-zinc-700 dark:text-zinc-300">{!! nl2br(e($faq->answer)) !!}</div></details>
                            @endforeach
                        </div>
                    </div>
                @endif
            @endforeach
        </div>
    </div>
</section>
@endif
