@php
    $cols = [
        'Taşınanlar' => [['İhale başlat', 'ihale.create', true], ['Firmalar', 'firmalar.index', $show_firmalar_page ?? true], ['Tahmini fiyat', 'tools.price-estimator', true], ['Hacim hesaplama', 'tools.volume', true], ['Mesafe hesaplama', 'tools.distance', true], ['Kontrol listesi', 'tools.checklist', true], ['Taşınma takvimi', 'tools.moving-calendar', true]],
        'Nakliyeciler' => [['Açık ihaleler', 'ihaleler.index', true], ['Nakliyeci defteri', 'defter.index', $show_defter_page ?? true], ['Pazaryeri', 'pazaryeri.index', $show_pazaryeri_page ?? true], ['Firma olarak kaydol', 'register', true], ['Firma sorgula', 'tools.company-lookup', $show_firmalar_page ?? true]],
        'NakliyePark' => [['Blog', 'blog.index', $show_blog_page ?? true], ['Sık sorulan sorular', 'faq.index', true], ['İletişim', 'contact.index', true]],
        'Yasal' => [['KVKK aydınlatma metni', 'kvkk.aydinlatma', true], ['Mesafeli satış sözleşmesi', 'legal.mesafeli-satis', true], ['Ön bilgilendirme formu', 'legal.on-bilgilendirme', true], ['İade ve cayma koşulları', 'legal.iade-kosullari', true]],
    ];
@endphp
<footer class="border-t border-zinc-200 dark:border-zinc-800 pb-24 lg:pb-0">
    <div class="np-wide py-14">
        <div class="grid grid-cols-2 md:grid-cols-4 gap-x-6 gap-y-10">
            @foreach($cols as $baslik => $links)
                <nav aria-label="{{ $baslik }}">
                    <h2 class="font-semibold text-zinc-900 dark:text-white">{{ $baslik }}</h2>
                    <ul class="mt-3">
                        @foreach($links as [$label, $route, $goster])
                            @if($goster)<li><a href="{{ route($route) }}" class="inline-block py-1.5 text-[0.9375rem] text-zinc-600 dark:text-zinc-400 hover:text-zinc-900 dark:hover:text-white hover:underline underline-offset-4">{{ $label }}</a></li>@endif
                        @endforeach
                    </ul>
                </nav>
            @endforeach
        </div>
        <div class="mt-12 pt-6 border-t border-zinc-200 dark:border-zinc-800 flex flex-wrap justify-between gap-x-8 gap-y-3 text-sm text-zinc-500 dark:text-zinc-400">
            <p>© {{ date('Y') }} NakliyePark</p>
            <p class="flex flex-wrap gap-x-6 gap-y-1">
                @if($contact_phone ?? null)<a class="hover:underline" href="tel:{{ preg_replace('/[^0-9+]/', '', $contact_phone) }}">{{ $contact_phone }}</a>@endif
                @if($contact_email ?? null)<a class="hover:underline" href="mailto:{{ $contact_email }}">{{ $contact_email }}</a>@endif
            </p>
        </div>
    </div>
</footer>
