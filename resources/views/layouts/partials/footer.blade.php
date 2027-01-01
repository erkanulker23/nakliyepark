@php
    $cols = [
        'Taşınanlar' => [['İhale başlat', 'ihale.create', true], ['Firmalar', 'firmalar.index', $show_firmalar_page ?? true], ['Tahmini fiyat', 'tools.price-estimator', true], ['Hacim hesaplama', 'tools.volume', true], ['Mesafe hesaplama', 'tools.distance', true], ['Kontrol listesi', 'tools.checklist', true], ['Taşınma takvimi', 'tools.moving-calendar', true]],
        'Nakliyeciler' => [['Açık ihaleler', 'ihaleler.index', true], ['Nakliyeci defteri', 'defter.index', $show_defter_page ?? true], ['Pazaryeri', 'pazaryeri.index', $show_pazaryeri_page ?? true], ['Firma olarak kaydol', 'register', true], ['Firma sorgula', 'tools.company-lookup', $show_firmalar_page ?? true]],
        'Kurumsal' => [['Blog', 'blog.index', $show_blog_page ?? true], ['Sık sorulan sorular', 'faq.index', true], ['İletişim', 'contact.index', true]],
    ];
    $yasal = [['KVKK aydınlatma metni', 'kvkk.aydinlatma', true], ['Mesafeli satış sözleşmesi', 'legal.mesafeli-satis', true], ['Ön bilgilendirme formu', 'legal.on-bilgilendirme', true], ['İade ve cayma koşulları', 'legal.iade-kosullari', true]];
    $waNo = ($contact_whatsapp ?? null) ? preg_replace('/^(?:00)?(?:90)?0?/', '90', preg_replace('/\D/', '', $contact_whatsapp)) : null;
@endphp
<footer class="np-foot">
    <div class="np-wide">
        <div class="np-foot__ust">
            <div class="np-foot__marka">
                <a href="{{ route('home') }}" class="inline-flex items-center gap-3" aria-label="NakliyePark ana sayfa">
                    @if($site_logo_dark_url ?? null)<img src="{{ $site_logo_dark_url }}" alt="NakliyePark" class="h-14 w-auto max-w-[240px] object-contain" loading="lazy">@else @include('partials.mark', ['class' => 'w-14 h-14'])<span class="text-[1.875rem] tracking-[-0.03em] text-white">nakliye<b class="font-bold text-kraft-400">park</b></span>@endif
                </a>
                <p class="mt-5 max-w-sm leading-relaxed">Taşınanlarla onaylı nakliye firmalarını buluşturan ihale sitesi. Talebinizi yazın, gelen fiyatları karşılaştırın, firmanızı siz seçin.</p>
                <a href="{{ route('ihale.create') }}" class="btn-touch mt-6 bg-white text-zinc-900 hover:bg-emerald-50 min-h-[52px] px-7">İhale başlat</a>
            </div>
            <div class="np-foot__linkler">
                @foreach($cols as $baslik => $links)
                    <nav aria-label="{{ $baslik }}">
                        <h2>{{ $baslik }}</h2>
                        <ul>@foreach($links as [$label, $route, $goster])@if($goster)<li><a href="{{ route($route) }}">{{ $label }}</a></li>@endif @endforeach</ul>
                    </nav>
                @endforeach
            </div>
        </div>
        @if(($contact_phone ?? null) || $waNo || ($contact_email ?? null) || ($contact_address ?? null))
            <address class="np-foot__iletisim">
                @if($contact_phone ?? null)<a href="tel:{{ preg_replace('/[^0-9+]/', '', $contact_phone) }}">@include('partials.art', ['name' => 'phone', 'class' => 'w-8'])<span><small>Telefon</small>{{ $contact_phone }}</span></a>@endif
                @if($waNo)<a href="https://wa.me/{{ $waNo }}" target="_blank" rel="noopener">@include('partials.art', ['name' => 'whatsapp-logo', 'class' => 'w-8'])<span><small>WhatsApp</small>{{ $contact_whatsapp }}</span></a>@endif
                @if($contact_email ?? null)<a href="mailto:{{ $contact_email }}">@include('partials.art', ['name' => 'envelope-simple', 'class' => 'w-8'])<span><small>E-posta</small>{{ $contact_email }}</span></a>@endif
                @if($contact_address ?? null)<div>@include('partials.art', ['name' => 'map-pin', 'class' => 'w-8'])<span><small>Adres</small>{{ $contact_address }}@if($contact_hours ?? null)<small class="mt-1">{{ $contact_hours }}</small>@endif</span></div>@endif
            </address>
        @endif
        <div class="np-foot__alt">
            <p>© {{ date('Y') }} NakliyePark. Tüm hakları saklıdır.</p>
            <ul>@foreach($yasal as [$label, $route])<li><a href="{{ route($route) }}">{{ $label }}</a></li>@endforeach</ul>
        </div>
    </div>
</footer>
