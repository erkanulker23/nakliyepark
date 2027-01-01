@extends('layouts.app')

@section('title', $company->seo_meta_title ?: ($company->name . ($company->city ? ' - ' . $company->city . ' Evden Eve Nakliyat' : ' - Nakliye Firması') . ' | NakliyePark'))
@section('meta_description', $company->seo_meta_description ?: ($company->name . ' - ' . ($company->city ? $company->city . ' ' : '') . 'nakliye firması. Hizmetler, iletişim ve değerlendirmeler. NakliyePark üzerinden teklif alın.'))
@section('canonical_url', route('firmalar.show', $company))
@section('og_image', ($company->logo && $company->logo_approved_at) ? asset('storage/'.$company->logo) : '')

@php
    $breadcrumbItems = [
        ['name' => 'Anasayfa', 'url' => route('home')],
        ['name' => 'Nakliye firmaları', 'url' => route('firmalar.index')],
        ['name' => $company->name, 'url' => null],
    ];
@endphp
@include('partials.structured-data-breadcrumb')

@if($company->map_visible && $company->live_latitude && $company->live_longitude)
@push('styles')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="">
@endpush
@endif

@push('structured_data')
@php
    $localBusiness = [
        '@context' => 'https://schema.org',
        '@type' => 'MovingCompany',
        'name' => $company->name,
        'url' => route('firmalar.show', $company),
        'description' => strip_tags(Str::limit($company->seo_meta_description ?: $company->description, 300)),
        'image' => ($company->logo && $company->logo_approved_at) ? asset('storage/'.$company->logo) : null,
        'address' => [
            '@type' => 'PostalAddress',
            'addressCountry' => 'TR',
            'addressRegion' => $company->city,
            'addressLocality' => $company->district ?: $company->city,
            'streetAddress' => $company->address,
        ],
        'telephone' => $company->phone ? \App\Models\Company::formatPhoneForDisplay($company->phone) : null,
        'email' => $company->email,
    ];
    if (!$company->address && !$company->city && !$company->district) unset($localBusiness['address']);
    if (!$company->phone) unset($localBusiness['telephone']);
    if (!$company->email) unset($localBusiness['email']);
    if (!$localBusiness['image']) unset($localBusiness['image']);
    // Yalnızca bu sayfada görünen, NakliyePark üzerinden yazılmış yorumlar; dış puanları işaretlemek Google kurallarına aykırı
    if ($reviewCount > 0) {
        $localBusiness['aggregateRating'] = ['@type' => 'AggregateRating', 'ratingValue' => $reviewAvg, 'reviewCount' => $reviewCount, 'bestRating' => 5, 'worstRating' => 1];
        $localBusiness['review'] = $company->reviews->sortByDesc('created_at')->filter(fn ($r) => $r->comment)->take(5)->map(fn ($r) => [
            '@type' => 'Review',
            'author' => ['@type' => 'Person', 'name' => Str::before((string) ($r->user->name ?? ''), ' ') ?: 'Müşteri'],
            'datePublished' => $r->created_at->toDateString(),
            'reviewBody' => $r->comment,
            'reviewRating' => ['@type' => 'Rating', 'ratingValue' => (int) $r->rating, 'bestRating' => 5],
        ])->values()->all();
    }
    if (isset($localBusiness['address'])) {
        $localBusiness['address'] = array_filter($localBusiness['address']);
    }
    $localBusiness = array_filter($localBusiness);
@endphp
<script type="application/ld+json">{!! json_encode($localBusiness, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
@endpush

@section('content')
@php
    $duzey = $company->paketDuzeyi();
    $gold = in_array($duzey, ['kurumsal', 'profesyonel'], true); // Koyu zeminli iletişim kartı
    $kutu = ['kurumsal' => 'np-gold is-static', 'profesyonel' => 'np-gold np-gold--pro is-static', 'baslangic' => 'np-co__card np-co__card--bas'][$duzey] ?? 'np-co__card';
    $hizmetler = collect($company->services ?? [])->map(fn ($k) => \App\Models\Company::serviceLabels()[$k] ?? null)->filter()->values();
    $hizmetIkon = ['Evden eve nakliyat' => 'home', 'Şehirlerarası nakliyat' => 'truck', 'Ofis taşımacılığı' => 'office', 'Eşya depolama' => 'storage', 'Uluslararası nakliyat' => 'globe'];
    $gorseller = $company->approvedVehicleImages ?? collect();
    $yorumlar = $company->reviews->sortByDesc('created_at')->values();
    $belgeler = $company->documents ?? collect();
    $sozlesmeler = $company->contracts ?? collect();
    $haritaVar = $company->map_visible && $company->live_latitude && $company->live_longitude;
    $yer = implode(', ', array_filter([$company->district, $company->city]));
    $tel = fn ($n) => 'tel:'.preg_replace('/\D/', '', $n);
    $wa = null;
    if ($company->whatsapp) {
        $n = ltrim(preg_replace('/\D/', '', $company->whatsapp), '0');
        $wa = 'https://wa.me/'.(str_starts_with($n, '90') ? $n : '90'.$n).'?text='.urlencode('Merhaba, size nakliyepark.com üzerinden ulaşıyorum. Taşınma için fiyat almak istiyorum.');
    }
    $teklifUrl = route('ihale.create', ['for_company' => $company->id]);
    $dogrulama = array_filter(['Telefon doğrulandı' => $company->isPhoneVerified(), 'E-posta doğrulandı' => $company->isEmailVerified(), 'Resmi bilgiler doğrulandı' => $company->isOfficialCompanyVerified()]);
    $disPuan = array_filter([
        ($company->google_rating > 0 || $company->google_reviews_url) ? ['Google', $company->google_rating, $company->google_review_count, $company->google_reviews_url ?: $company->google_maps_url] : null,
        ($company->yandex_rating > 0 || $company->yandex_reviews_url) ? ['Yandex', $company->yandex_rating, $company->yandex_review_count, $company->yandex_reviews_url] : null,
    ]);
    // Sayılar yalnızca anlamlıysa gösterilir
    $rakamlar = array_filter([
        'Tamamlanan iş' => $completedJobsCount,
        'Verdiği teklif' => $totalTeklifCount,
        'Sayfa ziyareti' => (int) $company->view_count >= 20 ? (int) $company->view_count : 0,
    ]);
    $bolumler = array_filter(['hakkinda' => 'Hakkında', 'galeri' => $gorseller->isNotEmpty() ? 'Fotoğraflar' : null, 'yorumlar' => 'Yorumlar', 'belgeler' => 'Belgeler', 'konum' => $haritaVar || $company->google_maps_url ? 'Konum' : null]);
@endphp
<div class="np-co {{ $duzey ? 'is-'.$duzey : '' }}">
    <section class="np-co__hero">
        <div class="np-wide pt-6 pb-28 sm:pb-32 relative">
            <a href="{{ route('firmalar.index') }}" class="inline-flex items-center min-h-[44px] text-emerald-200 hover:text-white hover:underline underline-offset-4">Nakliye firmaları</a>
            <div class="mt-5 flex flex-col sm:flex-row sm:items-center gap-6 sm:gap-9 lg:max-w-[62%]">
                <div class="np-co__logo np-rise">@include('firmalar.partials.logo', ['firma' => $company, 'boy' => 'w-32 h-32 sm:w-40 sm:h-40 text-6xl', 'renk' => $duzey ? 'np-dolgu--'.$duzey : 'bg-emerald-600 text-white'])</div>
                <div class="min-w-0">
                    @if($duzey)<div class="mb-4 np-rise">@include('firmalar.partials.gold-seal', ['firma' => $company])</div>@endif
                    <h1 class="np-display !text-[2.5rem] sm:!text-[3.5rem] xl:!text-[4.25rem] np-rise" style="--n:1">{{ $company->name }}</h1>
                    <p class="mt-3 text-lg text-emerald-100 np-rise" style="--n:2">{{ $yer ?: 'Türkiye geneli' }}, {{ $company->approved_at->locale('tr')->translatedFormat('F Y') }} tarihinden beri onaylı</p>
                    @if($reviewCount > 0)
                        <a href="#yorumlar" class="mt-4 inline-flex flex-wrap items-center gap-2.5 text-lg hover:underline underline-offset-4 np-rise" style="--n:2"><span class="np-stars text-2xl" style="--p:{{ round($reviewAvg * 20) }}%" aria-hidden="true">★★★★★</span><b class="tabular-nums">{{ number_format($reviewAvg, 1, ',', '.') }}</b><span class="text-emerald-200">{{ $reviewCount }} yorum</span></a>
                    @endif
                    @if($dogrulama)<p class="mt-5 flex flex-wrap gap-2 np-rise" style="--n:3">@foreach($dogrulama as $ad => $x)<span class="inline-flex items-center gap-1.5 rounded-lg bg-white/10 pl-2 pr-3 py-1.5 text-sm">@include('partials.art', ['name' => 'seal-check', 'class' => 'w-5']){{ $ad }}</span>@endforeach</p>@endif
                </div>
            </div>
        </div>
        @if($gorseller->isNotEmpty())<a href="#galeri" class="np-co__foto"><img src="{{ asset('storage/'.$gorseller->first()->path) }}" alt="{{ $company->name }} aracı" decoding="async"></a>@endif
    </section>

    <div class="np-wide relative -mt-16 pb-24 grid lg:grid-cols-[minmax(0,1fr)_24rem] xl:grid-cols-[minmax(0,1fr)_27rem] gap-8 xl:gap-14 items-start">
        <aside class="lg:order-2 lg:sticky lg:top-24 space-y-5" id="iletisim">
            <div class="{{ $kutu }}">
                <div class="{{ $gold ? 'np-gold__in' : 'p-6 sm:p-8' }}">
                    <h2 class="text-[1.75rem] font-semibold tracking-[-0.03em] leading-tight">Bu firmadan fiyat alın</h2>
                    <p class="mt-2 {{ $gold ? 'text-emerald-100' : 'text-zinc-600 dark:text-zinc-400' }}">Taşınmanızı anlatın, teklifini buradan göndersin. Ücretsiz.</p>
                    <a href="{{ $teklifUrl }}" class="{{ $gold ? 'np-goldbtn' : 'np-herobtn flex items-center justify-center' }} !min-h-[60px] !mt-6 text-lg">Teklif iste</a>
                    <div class="np-co__ways mt-3">
                        @if($company->phone)<a href="{{ $tel($company->phone) }}">@include('partials.art', ['name' => 'phone', 'class' => 'w-7'])<span><small>Telefon</small>{{ \App\Models\Company::formatPhoneForDisplay($company->phone) ?: $company->phone }}</span></a>@endif
                        @if($company->phone_2)<a href="{{ $tel($company->phone_2) }}">@include('partials.art', ['name' => 'phone', 'class' => 'w-7'])<span><small>İkinci telefon</small>{{ \App\Models\Company::formatPhoneForDisplay($company->phone_2) ?: $company->phone_2 }}</span></a>@endif
                        @if($wa)<a href="{{ $wa }}" target="_blank" rel="noopener">@include('partials.art', ['name' => 'whatsapp-logo', 'class' => 'w-7'])<span><small>WhatsApp</small>{{ \App\Models\Company::formatPhoneForDisplay($company->whatsapp) ?: $company->whatsapp }}</span></a>@endif
                        @if($company->email)<a href="mailto:{{ $company->email }}">@include('partials.art', ['name' => 'envelope-simple', 'class' => 'w-7'])<span class="break-all"><small>E-posta</small>{{ $company->email }}</span></a>@endif
                    </div>
                </div>
            </div>
        </aside>

        <div class="min-w-0 lg:order-1">
            <nav class="np-co__tabs" aria-label="Sayfa bölümleri">@foreach($bolumler as $id => $ad)<a href="#{{ $id }}" class="{{ $loop->first ? 'is-on' : '' }}">{{ $ad }}</a>@endforeach</nav>

            <section id="hakkinda" class="np-co__sec">
                @if($rakamlar)
                    <dl class="np-facts mb-10">@foreach($rakamlar as $ad => $sayi)<div><dt>{{ $ad }}</dt><dd class="!text-[2.25rem] tabular-nums" data-count="{{ $sayi }}">{{ number_format($sayi, 0, ',', '.') }}</dd></div>@endforeach @if($totalTeklifCount >= 5)<div><dt>Kabul edilen teklif</dt><dd class="!text-[2.25rem]">%{{ $acceptanceRate }}</dd></div>@endif</dl>
                @endif
                <h2 class="np-h2">{{ $company->name }} hakkında</h2>
                @if($company->description)<p class="mt-4 text-lg leading-relaxed whitespace-pre-line max-w-[68ch] text-zinc-700 dark:text-zinc-300">{{ $company->description }}</p>@else<p class="np-lead mt-4">Firma henüz kendini tanıtan bir yazı eklemedi.</p>@endif
                @if($hizmetler->isNotEmpty())
                    <h3 class="mt-10 text-xl font-semibold tracking-tight">Verdiği hizmetler</h3>
                    <ul class="mt-4 grid grid-cols-2 xl:grid-cols-3 gap-3" data-stagger>@foreach($hizmetler as $h)<li class="np-co__svc">@include('partials.art', ['name' => $hizmetIkon[$h] ?? 'truck', 'class' => 'w-10'])<span>{{ $h }}</span></li>@endforeach</ul>
                @endif
            </section>

            @if($gorseller->isNotEmpty())
                <section id="galeri" class="np-co__sec">
                    <h2 class="np-h2">Araçları ve işleri</h2>
                    <div class="np-co__gal mt-6" id="company-gallery">
                        @foreach($gorseller as $i => $img)
                            <button type="button" class="company-gallery-thumb group {{ $i >= 5 ? 'hidden' : '' }}" data-index="{{ $i }}" data-src="{{ asset('storage/'.$img->path) }}" data-caption="{{ $img->caption ?? '' }}" aria-label="Fotoğrafı büyüt, {{ $i + 1 }} / {{ $gorseller->count() }}">
                                <img src="{{ asset('storage/'.$img->path) }}" alt="{{ $img->caption ?? '' }}" class="np-zoom w-full h-full object-cover" loading="lazy">
                                @if($i === 4 && $gorseller->count() > 5)<span class="np-co__more">+{{ $gorseller->count() - 5 }}</span>@endif
                            </button>
                        @endforeach
                    </div>
                                <div id="gallery-lightbox" class="fixed inset-0 z-[200] flex-col bg-black" aria-hidden="true" role="dialog" aria-label="Galeri lightbox" style="display: none;">
                                    <div class="absolute inset-0 bg-black" id="lightbox-backdrop"></div>
                                    <button type="button" id="lightbox-close" class="absolute top-4 right-4 z-[210] w-11 h-11 rounded-full bg-white/10 hover:bg-white/20 text-white flex items-center justify-center transition-colors focus:outline-none focus:ring-2 focus:ring-white/50" aria-label="Kapat">
                                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                                    </button>
                                    <button type="button" id="lightbox-prev" class="absolute left-2 sm:left-4 top-1/2 -translate-y-1/2 z-[210] w-12 h-12 rounded-full bg-white/10 hover:bg-white/20 text-white flex items-center justify-center transition-colors focus:outline-none focus:ring-2 focus:ring-white/50" aria-label="Önceki">
                                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
                                    </button>
                                    <button type="button" id="lightbox-next" class="absolute right-2 sm:right-4 top-1/2 -translate-y-1/2 z-[210] w-12 h-12 rounded-full bg-white/10 hover:bg-white/20 text-white flex items-center justify-center transition-colors focus:outline-none focus:ring-2 focus:ring-white/50" aria-label="Sonraki">
                                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                                    </button>
                                    <div class="absolute inset-0 flex items-center justify-center p-4 pt-16 pb-24 box-border pointer-events-none">
                                        <img id="lightbox-img" src="" alt="" class="max-w-full max-h-full w-auto h-auto object-contain rounded-lg shadow-2xl pointer-events-auto" style="max-height: calc(100vh - 140px);">
                                    </div>
                                    <div class="absolute bottom-0 left-0 right-0 p-4 pb-safe z-[210] pointer-events-auto">
                                        <p id="lightbox-counter" class="text-center text-sm text-white/90 font-medium"></p>
                                        <p id="lightbox-caption" class="text-center text-sm text-white/80 mt-1 min-h-[1.25rem]"></p>
                                    </div>
                                </div>
                </section>
            @endif

            <section id="yorumlar" class="np-co__sec">
                <h2 class="np-h2">Müşteri yorumları</h2>
                @if($reviewCount > 0)
                    <div class="mt-6 rounded-[2rem] bg-emerald-50 dark:bg-zinc-900 p-6 sm:p-8 flex flex-wrap items-center gap-x-12 gap-y-6">
                        <div><p class="np-price !text-[4.5rem] !mt-0">{{ number_format($reviewAvg, 1, ',', '.') }}</p><p class="text-zinc-600 dark:text-zinc-400">{{ $reviewCount }} yorumun ortalaması</p></div>
                        <ul class="flex-1 min-w-56 max-w-md space-y-1.5">
                            @for($y = 5; $y >= 1; $y--)
                                @php $adet = $yorumlar->where('rating', $y)->count(); @endphp
                                <li class="flex items-center gap-3 tabular-nums"><span class="w-12 whitespace-nowrap">{{ $y }} <span class="text-[#c98f27]" aria-label="yıldız">★</span></span><span class="np-bar"><i style="--w:{{ round($adet / $reviewCount * 100) }}%"></i></span><span class="w-6 text-right text-zinc-600 dark:text-zinc-400">{{ $adet }}</span></li>
                            @endfor
                        </ul>
                    </div>
                    <ul class="mt-6 np-rows">
                        @foreach($yorumlar as $yorum)
                            <li class="py-6 {{ $loop->index >= 6 ? 'hidden np-more' : '' }}">
                                <div class="flex items-center gap-4">
                                    <span class="w-12 h-12 rounded-full bg-emerald-600 text-white grid place-items-center text-lg font-semibold shrink-0" aria-hidden="true">{{ mb_strtoupper(mb_substr($yorum->public_author, 0, 1)) }}</span>
                                    <div class="flex-1"><p class="font-semibold">{{ $yorum->public_author }}</p><p class="text-sm text-zinc-500 dark:text-zinc-400">{{ $yorum->created_at?->locale('tr')->translatedFormat('j F Y') }}</p></div>
                                    <span class="np-stars np-stars--light" style="--p:{{ $yorum->rating * 20 }}%" role="img" aria-label="5 üzerinden {{ $yorum->rating }}">★★★★★</span>
                                </div>
                                @if($yorum->comment)<p class="mt-4 text-lg leading-relaxed max-w-[68ch]">{{ $yorum->comment }}</p>@endif
                                @if($yorum->video_url)<video src="{{ $yorum->video_url }}" controls playsinline preload="metadata" class="mt-4 rounded-2xl max-h-80 max-w-full bg-zinc-900"></video>@endif
                            </li>
                        @endforeach
                    </ul>
                    @if($yorumlar->count() > 6)<button type="button" class="btn-secondary min-h-[52px] px-7 mt-6" onclick="document.querySelectorAll('.np-more').forEach((e) => e.classList.remove('hidden')); this.remove()">Bütün yorumları göster</button>@endif
                @else
                    <p class="np-lead mt-4">Henüz yorum yok. Bu firmayla NakliyePark üzerinden taşınanlar yorum yazabilir.</p>
                @endif
                @if($disPuan)
                    <h3 class="mt-10 text-xl font-semibold tracking-tight">Başka sitelerdeki puanı</h3>
                    <div class="mt-4 grid sm:grid-cols-2 gap-4">
                        @foreach($disPuan as [$ad, $puan, $sayi, $url])
                            <{{ $url ? 'a' : 'div' }} @if($url) href="{{ $url }}" target="_blank" rel="noopener noreferrer nofollow" @endif class="np-tool {{ $url ? 'np-lift' : '' }}"><b class="text-[2.25rem] tracking-[-0.04em] font-semibold tabular-nums">{{ $puan > 0 ? number_format((float) $puan, 1, ',', '.') : $ad[0] }}</b><span><span class="block text-lg font-semibold">{{ $ad }}</span><span class="block text-zinc-600 dark:text-zinc-400">{{ $sayi ? number_format($sayi, 0, ',', '.').' yorum' : 'Yorumları açın' }}</span></span></{{ $url ? 'a' : 'div' }}>
                        @endforeach
                    </div>
                    @unless($company->google_reviews_fetched_at)<p class="mt-3 text-sm text-zinc-500 dark:text-zinc-400">Bu puanları firma kendisi girdi, biz doğrulamadık.</p>@endunless
                @endif
            </section>

            <section id="belgeler" class="np-co__sec">
                <h2 class="np-h2">Resmi bilgiler ve belgeler</h2>
                @if($company->tax_number || $company->tax_office)
                    <dl class="np-facts mt-6">@if($company->tax_number)<div><dt>Vergi numarası</dt><dd class="tabular-nums">{{ $company->tax_number }}</dd></div>@endif @if($company->tax_office)<div><dt>Vergi dairesi</dt><dd>{{ $company->tax_office }}</dd></div>@endif</dl>
                @endif
                @if($belgeler->isNotEmpty() || $sozlesmeler->isNotEmpty())
                    <ul class="mt-4 grid sm:grid-cols-2 gap-3">
                        @foreach($belgeler as $doc)
                            @php $gecti = $doc->expires_at?->isPast(); @endphp
                            <li class="np-co__doc">@include('partials.art', ['name' => 'seal-check', 'class' => 'w-9'])<span><b>{{ $doc->type_label }}</b>@if($doc->expires_at)<small class="{{ $gecti ? '!text-[#b3261e] dark:!text-[#ffb4ab]' : '' }}">{{ $gecti ? 'Süresi doldu: ' : 'Geçerlilik: ' }}{{ $doc->expires_at->locale('tr')->translatedFormat('j F Y') }}</small>@elseif($doc->title && $doc->title !== $doc->type_label)<small>{{ $doc->title }}</small>@endif</span></li>
                        @endforeach
                        @foreach($sozlesmeler as $s)
                            <li><a href="{{ asset('storage/'.$s->file_path) }}" target="_blank" rel="noopener" class="np-co__doc np-lift">@include('partials.art', ['name' => 'sozlesme', 'class' => 'w-9'])<span><b>{{ $s->title }}</b><small>Sözleşmeyi aç (PDF)</small></span></a></li>
                        @endforeach
                    </ul>
                @elseif(! $company->tax_number && ! $company->tax_office)
                    <p class="np-lead mt-4">Firma henüz belge yüklemedi. Anlaşmadan önce vergi levhasını ve K1 belgesini isteyin.</p>
                @endif
            </section>

            @if($haritaVar || $company->google_maps_url)
                <section id="konum" class="np-co__sec">
                    <h2 class="np-h2">Konum</h2>
                    @if($company->address || $yer)<p class="np-lead mt-3">{{ implode(', ', array_filter([$company->address, $yer])) }}</p>@endif
                    @if($haritaVar)<div id="company-detail-map" class="mt-6 w-full h-96 rounded-[2rem] overflow-hidden relative z-0 bg-zinc-100 dark:bg-zinc-800"></div>@endif
                    @if($company->google_maps_url)<a href="{{ $company->google_maps_url }}" target="_blank" rel="noopener noreferrer" class="btn-secondary min-h-[52px] px-7 mt-5">Google Haritalar'da aç</a>@endif
                </section>
            @endif
        </div>
    </div>

    <div class="np-co__bar safe-bottom">
        @if($company->phone)<a href="{{ $tel($company->phone) }}" class="btn-secondary min-h-[52px] flex-1">Ara</a>@endif
        @if($wa)<a href="{{ $wa }}" target="_blank" rel="noopener" class="btn-secondary min-h-[52px] flex-1">WhatsApp</a>@endif
        <a href="{{ $teklifUrl }}" class="{{ $gold ? 'np-goldbtn' : 'btn-primary' }} min-h-[52px] flex-[1.4]">Teklif iste</a>
    </div>
</div>

@push('scripts')
<script>
(function() {
    const links = [...document.querySelectorAll('.np-co__tabs a')];
    const secs = links.map((a) => document.querySelector(a.hash));
    const mark = () => { let on = 0; secs.forEach((s, i) => { if (s.getBoundingClientRect().top < 220) on = i; }); links.forEach((a, i) => a.classList.toggle('is-on', i === on)); };
    addEventListener('scroll', mark, { passive: true });
})();
</script>
@endpush

@if(optional($company->approvedVehicleImages)->count() > 0)
@push('scripts')
<script>
(function(){
    var overlay = document.getElementById('gallery-lightbox');
    var img = document.getElementById('lightbox-img');
    var captionEl = document.getElementById('lightbox-caption');
    var counterEl = document.getElementById('lightbox-counter');
    var thumbs = document.querySelectorAll('.company-gallery-thumb');
    var total = thumbs ? thumbs.length : 0;
    var currentIndex = 0;
    var isOpen = false;

    if (!overlay || !img) return;

    function isOverlayOpen() {
        return overlay && overlay.style.display === 'flex';
    }

    function ensureClosed() {
        if (overlay) {
            overlay.style.display = 'none';
            overlay.setAttribute('aria-hidden', 'true');
        }
        if (img) img.removeAttribute('src');
        if (document.body) document.body.style.overflow = '';
        isOpen = false;
    }

    function items() {
        if (!thumbs || !thumbs.length) return [];
        return Array.prototype.map.call(thumbs, function(t){
            var thumbImg = t.querySelector('img');
            var src = t.dataset.src || (thumbImg ? thumbImg.src : '');
            return { src: src, caption: t.dataset.caption || '' };
        });
    }
    var data = items();

    function open(index) {
        if (total === 0 || !overlay || !img) return;
        currentIndex = (index + total) % total;
        var item = data[currentIndex];
        if (!item || !item.src) return;
        img.src = item.src;
        img.alt = item.caption || 'Galeri';
        if (captionEl) captionEl.textContent = item.caption || '';
        if (counterEl) counterEl.textContent = (currentIndex + 1) + ' / ' + total;
        overlay.style.display = 'flex';
        overlay.setAttribute('aria-hidden', 'false');
        document.body.style.overflow = 'hidden';
        isOpen = true;
    }

    function close() {
        ensureClosed();
    }

    ensureClosed();
    window.addEventListener('pageshow', function(e) { if (e.persisted) ensureClosed(); });

    if (thumbs) {
        for (var i = 0; i < thumbs.length; i++) {
            thumbs[i].addEventListener('click', (function(ix){ return function(){ open(ix); }; })(i));
        }
    }
    var backdrop = document.getElementById('lightbox-backdrop');
    if (backdrop) backdrop.addEventListener('click', close);
    var closeBtn = document.getElementById('lightbox-close');
    if (closeBtn) closeBtn.addEventListener('click', close);
    var prevBtn = document.getElementById('lightbox-prev');
    if (prevBtn) prevBtn.addEventListener('click', function(e){ e.stopPropagation(); open(currentIndex - 1); });
    var nextBtn = document.getElementById('lightbox-next');
    if (nextBtn) nextBtn.addEventListener('click', function(e){ e.stopPropagation(); open(currentIndex + 1); });

    document.addEventListener('keydown', function(e){
        if (!isOverlayOpen()) return;
        if (e.key === 'Escape') { close(); return; }
        if (e.key === 'ArrowLeft') open(currentIndex - 1);
        if (e.key === 'ArrowRight') open(currentIndex + 1);
    });
})();
</script>
@endpush
@endif

@if($company->map_visible && $company->live_latitude && $company->live_longitude)
@push('scripts')
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
<script>
(function() {
    var el = document.getElementById('company-detail-map');
    if (!el || typeof L === 'undefined') return;
    var lat = {{ (float) $company->live_latitude }};
    var lng = {{ (float) $company->live_longitude }};
    var name = {{ \Illuminate\Support\Js::from($company->name) }};
    var map = L.map('company-detail-map', { scrollWheelZoom: false }).setView([lat, lng], 13);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>' }).addTo(map);
    L.marker([lat, lng]).addTo(map).bindPopup(Object.assign(document.createElement('strong'), { textContent: name }));
})();
</script>
@endpush
@endif
@endsection
