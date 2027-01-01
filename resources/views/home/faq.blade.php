@php $gruplar = array_filter(['musteri' => ['Taşınıyorum', $faqsHomeMusteri], 'nakliyeci' => ['Nakliyeciyim', $faqsHomeNakliyeci]], fn ($g) => $g[1]->isNotEmpty()); @endphp
@if($gruplar)
<section class="bg-kraft-50 dark:bg-zinc-900/60" aria-labelledby="ana-sss">
    <div class="np-wide np-section np-sss">
        <div class="np-sss__sol">
            <h2 id="ana-sss" class="text-[2.5rem] sm:text-[3.25rem] font-semibold tracking-[-0.035em] leading-[1.05]">Aklınıza takılanlar</h2>
            <p class="mt-4 text-lg text-emerald-100 max-w-sm">Sorunuz burada yoksa yazın, size dönelim.</p>
            <div class="mt-8 grid gap-3">
                @if($contact_whatsapp ?? null)<a class="np-sss__yol" target="_blank" rel="noopener" href="https://wa.me/{{ preg_replace('/^(?:00)?(?:90)?0?/', '90', preg_replace('/\D/', '', $contact_whatsapp)) }}">@include('partials.art', ['name' => 'whatsapp-logo', 'class' => 'w-8'])<span>WhatsApp'tan yazın</span></a>@endif
                @if($contact_phone ?? null)<a class="np-sss__yol" href="tel:{{ preg_replace('/[^0-9+]/', '', $contact_phone) }}">@include('partials.art', ['name' => 'phone', 'class' => 'w-8'])<span>{{ $contact_phone }}</span></a>@endif
                <a class="np-sss__yol" href="{{ route('contact.index') }}">@include('partials.art', ['name' => 'envelope-simple', 'class' => 'w-8'])<span>Mesaj gönderin</span></a>
            </div>
            @include('partials.art', ['name' => 'faq', 'class' => 'np-sss__art'])
        </div>
        <div class="min-w-0">
            <div class="flex flex-wrap items-center justify-between gap-4">
                @if(count($gruplar) > 1)<div class="np-seg w-full sm:w-96" role="group" aria-label="Kimin için">@foreach($gruplar as $k => [$ad])<label><input type="radio" name="ana-sss" value="{{ $k }}" @checked($loop->first)><span>{{ $ad }}</span></label>@endforeach</div>@endif
                <a href="{{ route('faq.index') }}" class="np-link">Tüm sorular</a>
            </div>
            @foreach($gruplar as $k => [$ad, $faqs])
                <div class="np-sss__liste" data-grup="{{ $k }}">
                    @foreach($faqs as $faq)
                        <details class="np-faq np-soru" name="ana-{{ $k }}" @if($loop->first) open @endif><summary>{{ $faq->question }}</summary><div class="np-soru__cevap">{!! nl2br(e($faq->answer)) !!}</div></details>
                    @endforeach
                </div>
            @endforeach
        </div>
    </div>
</section>
@endif
