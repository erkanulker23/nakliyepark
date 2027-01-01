{{-- Varsayılan: Organization + WebSite (Google, Yandex, Bing schema.org) — Türkçe karakter uyumlu --}}
@php
    $baseUrl = rtrim(config('app.url'), '/');
    $siteName = config('seo.site_name');
    $logoUrl = asset('icons/icon-512.png');
    $structuredGraph = [
        '@context' => 'https://schema.org',
        '@graph' => [
            array_filter([
                '@type' => 'Organization',
                '@id' => $baseUrl . '/#organization',
                'name' => $siteName,
                'url' => $baseUrl,
                'logo' => ['@type' => 'ImageObject', 'url' => $logoUrl, 'width' => 512, 'height' => 512],
                'email' => $contact_email ?? null,
                'telephone' => $contact_phone ?? null,
                'areaServed' => 'TR',
                'contactPoint' => ($contact_phone ?? null) ? ['@type' => 'ContactPoint', 'telephone' => $contact_phone, 'contactType' => 'customer service', 'areaServed' => 'TR', 'availableLanguage' => 'Turkish'] : null,
            ]),
            [
                '@type' => 'WebSite',
                '@id' => $baseUrl . '/#website',
                'url' => $baseUrl,
                'name' => $siteName,
                'publisher' => ['@id' => $baseUrl . '/#organization'],
                'inLanguage' => 'tr',
            ],
        ],
    ];
    // Araç ve liste sayfaları: yol bilgisi; hesaplama araçları için uygulama kaydı
    $rotaAdi = request()->route()?->getName();
    $sabit = collect(\App\Services\SiteHaritasi::sayfalar())->keyBy(0);
    if ($rotaAdi && ! in_array($rotaAdi, ['home', 'faq.index'], true) && $sabit->has($rotaAdi)) {
        $structuredGraph['@graph'][] = ['@type' => 'BreadcrumbList', 'itemListElement' => [
            ['@type' => 'ListItem', 'position' => 1, 'name' => 'Ana sayfa', 'item' => route('home')],
            ['@type' => 'ListItem', 'position' => 2, 'name' => $sabit[$rotaAdi][1], 'item' => route($rotaAdi)],
        ]];
        if (str_starts_with($rotaAdi, 'tools.')) {
            $structuredGraph['@graph'][] = ['@type' => 'WebApplication', 'name' => $sabit[$rotaAdi][1], 'description' => $sabit[$rotaAdi][2], 'url' => route($rotaAdi), 'applicationCategory' => 'UtilitiesApplication', 'operatingSystem' => 'Web', 'inLanguage' => 'tr', 'offers' => ['@type' => 'Offer', 'price' => 0, 'priceCurrency' => 'TRY'], 'publisher' => ['@id' => $baseUrl.'/#organization']];
        }
    }
@endphp
<script type="application/ld+json">{!! json_encode($structuredGraph, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}</script>
@stack('structured_data')
