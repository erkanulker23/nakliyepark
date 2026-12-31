@extends('layouts.app')

@php
    $ihaleServiceLabel = ($ihale->service_type === 'evden_eve_nakliyat') ? 'Evden Eve Nakliyat' : 'Yük Taşıma';
    $ihaleMetaDesc = $ihale->from_location_text . ' - ' . $ihale->to_location_text . ' arası ' . $ihaleServiceLabel . ' ihalesi. NakliyePark üzerinden teklif verin veya talebinizi oluşturun.';
@endphp
@section('title', $ihale->from_location_text . ' - ' . $ihale->to_location_text . ' Arası ' . $ihaleServiceLabel)
@section('meta_description', $ihaleMetaDesc)
@section('canonical_url', route('ihaleler.show', $ihale))

@php
    $breadcrumbItems = [
        ['name' => 'Anasayfa', 'url' => route('home')],
        ['name' => 'Açık ihaleler', 'url' => route('ihaleler.index')],
        ['name' => $ihale->from_location_text . ' - ' . $ihale->to_location_text, 'url' => null],
    ];
@endphp
@include('partials.structured-data-breadcrumb')

@push('structured_data')
@php
    $serviceSchema = [
        '@context' => 'https://schema.org',
        '@type' => 'Service',
        'name' => $ihale->from_location_text . ' - ' . $ihale->to_location_text . ' Nakliye Talebi',
        'description' => strip_tags(Str::limit($ihaleMetaDesc ?? '', 300)),
        'url' => route('ihaleler.show', $ihale),
        'areaServed' => array_filter([
            ['@type' => 'Place', 'name' => $ihale->from_city],
            ['@type' => 'Place', 'name' => $ihale->to_city],
        ]),
        'serviceType' => $ihaleServiceLabel ?? 'Nakliyat',
    ];
@endphp
<script type="application/ld+json">{!! json_encode($serviceSchema, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
@endpush

@section('content')
@php
    $photos = $ihale->photos ?? collect();
    $photoUrl = fn ($path) => str_starts_with($path, 'http') ? $path : asset('storage/'.$path);
    $serviceLabel = \App\Models\Ihale::serviceTypeLabels()[$ihale->service_type] ?? 'Nakliye';
    $firma = auth()->user()?->isNakliyeci() ? auth()->user()->company : null;
    $teklifVerebilir = $firma?->isApproved() && ! $nakliyeciVerdiMi;
    $ozel = $ihale->canShowPrivateDetailsTo(auth()->user());
    $sehirler = config('turkey_city_coordinates', []);
    $bas = $ihale->move_date; $son = $ihale->move_date_end;
    $tarih = $bas && $son && ! $bas->equalTo($son)
        ? $bas->locale('tr')->translatedFormat('j F').' – '.$son->locale('tr')->translatedFormat('j F Y')
        : (($bas ?? $son)?->locale('tr')->translatedFormat('j F Y') ?? 'Tarih esnek');
    $hacim = (float) $ihale->volume_m3 > 0 ? rtrim(rtrim(number_format((float) $ihale->volume_m3, 1, ',', '.'), '0'), ',').' m³' : null;
    $adet = $ihale->teklifler_count;
    $duraklar = array_filter([
        ['Çıkış', $ihale->from_location_text, $ihale->from_address, $ihale->from_floor, $ihale->from_elevator],
        $ihale->to_city ? ['Varış', $ihale->to_location_text, $ihale->to_address, $ihale->to_floor, $ihale->to_elevator] : null,
    ]);
@endphp
<div class="ihale-detail-page">
    <section class="bg-emerald-950 text-white overflow-hidden">
        <div class="np-wide pt-6 pb-24 grid lg:grid-cols-[minmax(0,1fr)_minmax(0,46%)] gap-x-10 gap-y-8 items-center">
            <div>
                <a href="{{ route('ihaleler.index') }}" class="inline-flex items-center min-h-[44px] text-emerald-200 hover:text-white underline-offset-4 hover:underline">Açık ihaleler</a>
                <h1 class="np-display mt-5 np-rise">
                    <span class="block">{{ $ihale->from_city }}</span>
                    @if($ihale->to_city)<span class="block text-emerald-300"><span class="sr-only">varış </span>{{ $ihale->to_city }}</span>@endif
                </h1>
                <p class="mt-5 text-lg text-emerald-100 np-rise" style="--n:1">{{ $serviceLabel }}@if($ihale->room_type), {{ $ihale->room_type }}@endif. {{ $adet ? $adet.' firma teklif verdi.' : 'Henüz teklif yok, ilk teklifi siz verin.' }}</p>
            </div>
            @if(isset($sehirler[$ihale->from_city]))
                @include('partials.turkey-map', ['mode' => 'fixed', 'routes' => [[$ihale->from_city, $ihale->to_city]], 'alt' => $ihale->from_city.' '.$ihale->to_city.' rotası'])
            @else
                @include('partials.art', ['name' => 'globe', 'class' => 'w-48 mx-auto'])
            @endif
        </div>
    </section>

    <div class="np-wide -mt-14 relative pb-20 grid lg:grid-cols-[minmax(0,1fr)_25rem] xl:grid-cols-[minmax(0,1fr)_28rem] gap-8 xl:gap-12 items-start">
        <div class="min-w-0 rounded-[2rem] bg-white dark:bg-zinc-950 lg:pt-8 lg:pr-4 order-2 lg:order-1 lg:pl-8 lg:-ml-8">
            <dl class="np-facts">
                <div><dt>Taşınma tarihi</dt><dd>{{ $tarih }}</dd></div>
                @if($ihale->room_type)<div><dt>Büyüklük</dt><dd>{{ $ihale->room_type }}</dd></div>@endif
                @if($hacim)<div><dt>Hacim</dt><dd>{{ $hacim }}</dd></div>@endif
                @if($ihale->distance_km)<div><dt>Mesafe</dt><dd>{{ number_format((float) $ihale->distance_km, 0, ',', '.') }} km</dd></div>@endif
                <div><dt>Talep sahibi</dt><dd>{{ $ihale->public_owner_name }}</dd></div>
            </dl>

            <section class="mt-12">
                <h2 class="np-h2">Nereden nereye</h2>
                <div class="np-stops mt-6 !gap-7">
                    @foreach($duraklar as [$ad, $yer, $adres, $kat, $asansor])
                        <span class="{{ $loop->index ? 'np-stops__b' : 'np-stops__a' }}">
                            <small>{{ $ad }}</small>
                            <b>{{ $yer ?: '-' }}</b>
                            @if($adres && $ozel)<span class="block mt-1">{{ $adres }}</span>@endif
                            @if($kat || $asansor)<span class="mt-2 flex flex-wrap gap-2 text-sm">@if($kat)<span class="np-chip">Kat: {{ \App\Models\Ihale::floorLabel($kat) }}</span>@endif @if($asansor)<span class="np-chip">Asansör: {{ \App\Models\Ihale::elevatorLabel($asansor) }}</span>@endif</span>@endif
                        </span>
                    @endforeach
                </div>
                @unless($ozel)<p class="mt-5 text-zinc-600 dark:text-zinc-400">Açık adres ve telefon, teklifi kabul edilen firmayla paylaşılır.</p>@endunless
            </section>

            @if($ihale->description)
                <section class="mt-12">
                    <h2 class="np-h2">Taşınacaklar ve notlar</h2>
                    <p class="mt-4 text-lg leading-relaxed whitespace-pre-line max-w-[68ch] text-zinc-700 dark:text-zinc-300">{{ $ihale->description }}</p>
                </section>
            @endif

            @if($photos->count() > 0)
                <section class="mt-12">
                    <h2 class="np-h2">Fotoğraflar</h2>
                    <div class="mt-5 grid grid-cols-2 sm:grid-cols-3 gap-3">
                        @foreach($photos as $index => $photo)
                            <button type="button" class="ihale-gallery-thumb group overflow-hidden rounded-2xl aspect-[4/3] bg-zinc-100 dark:bg-zinc-800 cursor-pointer {{ $loop->first && $photos->count() > 2 ? 'col-span-2 row-span-2' : '' }}" data-index="{{ $index }}" data-src="{{ $photoUrl($photo->path) }}" aria-label="Fotoğraf {{ $index + 1 }} / {{ $photos->count() }}">
                                <img src="{{ $photoUrl($photo->path) }}" alt="" loading="lazy" class="np-zoom w-full h-full object-cover">
                            </button>
                        @endforeach
                    </div>
                </section>
        {{-- Galeri lightbox modal --}}
        <div id="ihale-gallery-modal" class="fixed inset-0 z-50 hidden" aria-modal="true" role="dialog" aria-label="İhale fotoğrafları galerisi">
            <div class="absolute inset-0 bg-black/90" id="ihale-gallery-backdrop"></div>
            <button type="button" class="absolute top-4 right-4 z-10 w-10 h-10 rounded-full bg-white/10 hover:bg-white/20 text-white flex items-center justify-center transition-colors" id="ihale-gallery-close" aria-label="Kapat">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
            @if($photos->count() > 1)
                <button type="button" class="absolute left-2 top-1/2 -translate-y-1/2 z-10 w-12 h-12 rounded-full bg-white/10 hover:bg-white/20 text-white flex items-center justify-center transition-colors" id="ihale-gallery-prev" aria-label="Önceki">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
                </button>
                <button type="button" class="absolute right-2 top-1/2 -translate-y-1/2 z-10 w-12 h-12 rounded-full bg-white/10 hover:bg-white/20 text-white flex items-center justify-center transition-colors" id="ihale-gallery-next" aria-label="Sonraki">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                </button>
            @endif
            <div class="absolute inset-0 flex items-center justify-center p-4 pt-16 pb-16">
                <img id="ihale-gallery-image" src="" alt="İhale fotoğrafı" class="max-w-full max-h-full object-contain rounded-lg shadow-2xl">
            </div>
            <p class="absolute bottom-4 left-0 right-0 text-center text-white/80 text-sm" id="ihale-gallery-counter"></p>
        </div>
            @endif

            <section class="mt-12">
                <h2 class="np-h2">Verilen teklifler <span class="text-zinc-500 dark:text-zinc-400 tabular-nums">{{ $adet }}</span></h2>
                @if($ihale->teklifler->count() > 0)
                    <ul class="mt-5 np-rows">
                        @foreach($ihale->teklifler as $teklif)
                            @php $canSeeAmount = $teklif->canShowAmountTo(auth()->user(), $ihale); $canEdit = $teklif->canRequestUpdateBy(auth()->user()); @endphp
                            <li class="py-5 flex flex-wrap sm:flex-nowrap items-center gap-4">
                                @if($teklif->company->logo && $teklif->company->logo_approved_at)
                                    <img src="{{ asset('storage/'.$teklif->company->logo) }}" alt="" width="56" height="56" class="w-14 h-14 rounded-2xl object-contain bg-white border border-zinc-200 p-1 shrink-0">
                                @else
                                    <span class="w-14 h-14 rounded-2xl bg-emerald-600 text-white flex items-center justify-center text-xl font-semibold shrink-0" aria-hidden="true">{{ mb_strtoupper(mb_substr($teklif->company->name, 0, 1)) }}</span>
                                @endif
                                <div class="min-w-0 flex-1">
                                    @if($show_firmalar_page ?? true)<a href="{{ route('firmalar.show', $teklif->company) }}" class="block text-lg font-semibold tracking-tight hover:underline underline-offset-4 truncate">{{ $teklif->company->name }}</a>@else<span class="block text-lg font-semibold tracking-tight truncate">{{ $teklif->company->name }}</span>@endif
                                    <span class="text-sm text-zinc-500 dark:text-zinc-400">{{ $teklif->created_at->locale('tr')->translatedFormat('j F, H:i') }}{{ $teklif->hasPendingUpdate() ? ', güncelleme onay bekliyor' : '' }}</span>
                                    @if($canSeeAmount && $teklif->message)<p class="mt-1 text-zinc-700 dark:text-zinc-300 line-clamp-3">{{ $teklif->message }}</p>@endif
                                </div>
                                <div class="flex items-center gap-3 shrink-0">
                                    @if($canSeeAmount)<span class="text-2xl font-semibold tracking-tight tabular-nums">{{ number_format($teklif->amount, 0, ',', '.') }} ₺</span>@else<span class="np-chip text-sm">Tutar gizli</span>@endif
                                    @if($canEdit)<button type="button" class="btn-secondary" data-teklif-edit data-teklif-id="{{ $teklif->id }}" data-amount="{{ $teklif->pending_amount ?? $teklif->amount }}" data-message="{{ $teklif->pending_message ?? $teklif->message }}">Düzenle</button>@endif
                                </div>
                            </li>
                        @endforeach
                    </ul>
                    <p class="mt-4 text-sm text-zinc-500 dark:text-zinc-400">Teklif tutarlarını yalnızca talep sahibi ve teklifi veren firma görür.</p>
                @else
                    <div class="mt-5 rounded-[1.75rem] bg-kraft-50 dark:bg-zinc-900 p-6 sm:p-8 flex items-center gap-6">
                        @include('partials.art', ['name' => 'price', 'class' => 'np-plate w-18 shrink-0'])
                        <p class="text-lg">Bu ihaleye henüz teklif verilmedi. İlk teklifi veren firma öne geçer.</p>
                    </div>
                @endif
            </section>
                {{-- Teklif düzenleme modalı (nakliyeci kendi teklifini güncelleme talebi; admin onayı gerekir) --}}
                @auth
                    @if(auth()->user()->isNakliyeci() && $nakliyeciVerdiMi)
                        @php $benimTeklif = $ihale->teklifler->firstWhere('company_id', auth()->user()->company?->id); @endphp
                        @if($benimTeklif && $benimTeklif->canRequestUpdateBy(auth()->user()))
                        <div id="teklif-edit-modal" class="fixed inset-0 z-50 hidden" aria-modal="true" role="dialog" aria-labelledby="teklif-edit-modal-title">
                            <div class="fixed inset-0 bg-black/50" data-teklif-edit-close></div>
                            <div class="fixed left-1/2 top-1/2 -translate-x-1/2 -translate-y-1/2 w-full max-w-md max-h-[90vh] overflow-y-auto rounded-2xl bg-white dark:bg-zinc-900 shadow-xl border border-slate-200 dark:border-zinc-700 p-6">
                                <h2 id="teklif-edit-modal-title" class="text-lg font-bold text-zinc-900 dark:text-white mb-1">Teklifi güncelle</h2>
                                <p class="text-sm text-zinc-500 dark:text-zinc-400 mb-4">Değişiklikler admin onayından sonra yansır.</p>
                                <form method="POST" action="{{ route('nakliyeci.ihaleler.teklif.request-update', [$ihale, $benimTeklif]) }}" class="space-y-4">
                                    @csrf
                                    <input type="hidden" name="from_public" value="1">
                                    <div>
                                        <label for="teklif-edit-amount" class="block text-sm font-medium text-zinc-700 dark:text-zinc-300 mb-1.5">Teklif tutarı (₺) *</label>
                                        <input id="teklif-edit-amount" type="number" name="amount" value="{{ old('amount', $benimTeklif->pending_amount ?? $benimTeklif->amount) }}" required min="1" step="1" class="input-touch w-full rounded-xl">
                                    </div>
                                    <div>
                                        <label for="teklif-edit-message" class="block text-sm font-medium text-zinc-700 dark:text-zinc-300 mb-1.5">Mesaj (opsiyonel)</label>
                                        <textarea id="teklif-edit-message" name="message" rows="3" class="input-touch w-full rounded-xl min-h-[80px]">{{ old('message', $benimTeklif->pending_message ?? $benimTeklif->message) }}</textarea>
                                    </div>
                                    <div class="flex gap-2 pt-2">
                                        <button type="submit" class="btn-primary rounded-xl">Güncelleme talebi gönder</button>
                                        <button type="button" class="btn-ghost rounded-xl" data-teklif-edit-close>İptal</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                        @endif
                    @endif
                @endauth
        </div>

        <aside class="order-1 lg:order-2 lg:sticky lg:top-24 space-y-5">
            <div id="teklif-form" class="scroll-mt-24 rounded-[2rem] bg-white dark:bg-zinc-900 border border-zinc-200 dark:border-zinc-800 p-6 sm:p-8 shadow-[0_24px_60px_-36px_rgb(9_42_59/0.5)]">
                @if($teklifVerebilir)
                    <h2 class="np-h2 !text-[1.75rem]">Teklifinizi verin</h2>
                    <form method="POST" action="{{ route('nakliyeci.ihaleler.teklif.store') }}" class="mt-5 space-y-5">
                        @csrf
                        <input type="hidden" name="ihale_id" value="{{ $ihale->id }}">
                        <div>
                            <label for="amount" class="block font-medium mb-2">Toplam tutar</label>
                            <div class="np-bidinput"><input id="amount" type="number" inputmode="numeric" name="amount" value="{{ old('amount') }}" required min="1" step="1" placeholder="15000"></div>
                            @error('amount')<p class="mt-2 text-red-700 dark:text-red-400">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label for="message" class="block font-medium mb-2">Müşteriye not (isteğe bağlı)</label>
                            <textarea id="message" name="message" rows="3" class="input-touch" placeholder="Paketleme ve sigorta dahil mi?">{{ old('message') }}</textarea>
                        </div>
                        <button type="submit" class="np-herobtn w-full !mt-6">Teklifi gönder</button>
                    </form>
                @elseif($nakliyeciVerdiMi)
                    <h2 class="np-h2 !text-[1.75rem]">Teklifiniz iletildi</h2>
                    <p class="mt-3 text-zinc-600 dark:text-zinc-400">Müşteri kabul ederse size haber veririz. Teklifinizi aşağıdaki listeden düzenleyebilirsiniz.</p>
                @elseif(auth()->user()?->isNakliyeci())
                    <h2 class="np-h2 !text-[1.75rem]">Firmanız onay bekliyor</h2>
                    <p class="mt-3 text-zinc-600 dark:text-zinc-400">Teklif vermek için firma bilgilerinizin onaylanması gerekir. Eksik varsa tamamlayın.</p>
                    <a href="{{ route('nakliyeci.company.edit') }}" class="btn-primary w-full min-h-[56px] mt-6 text-base">Firma bilgilerini güncelle</a>
                @elseif(auth()->check())
                    <h2 class="np-h2 !text-[1.75rem]">Siz de taşınıyor musunuz?</h2>
                    <p class="mt-3 text-zinc-600 dark:text-zinc-400">İhale açın, onaylı firmalar size fiyat versin.</p>
                    <a href="{{ route('ihale.create') }}" class="btn-primary w-full min-h-[56px] mt-6 text-base">İhale başlat</a>
                @else
                    <h2 class="np-h2 !text-[1.75rem]">Bu işi almak ister misiniz?</h2>
                    <p class="mt-3 text-zinc-600 dark:text-zinc-400">Nakliyeci hesabınızla girin, teklifinizi hemen gönderin.</p>
                    <a href="{{ route('login') }}" class="btn-primary w-full min-h-[56px] mt-6 text-base">Giriş yap ve teklif ver</a>
                    <a href="{{ route('register') }}" class="btn-secondary w-full min-h-[56px] mt-3 text-base">Firma olarak kaydol</a>
                @endif
            </div>
            @foreach(\App\Models\AdZone::getForPagePosition('ihale_show', 'sidebar', 3) as $reklam)
                <div class="rounded-3xl border border-zinc-200 dark:border-zinc-800 p-4">
                    @if($reklam->isCode()){!! $reklam->kod !!}@else
                        @if($reklam->link)<a href="{{ $reklam->link }}" target="_blank" rel="noopener noreferrer nofollow" class="block">@endif
                        @if($reklam->resim)<img src="{{ $reklam->resim }}" alt="{{ $reklam->baslik ?? 'Reklam' }}" class="w-full rounded-xl mb-2 max-h-32 object-cover" loading="lazy">@endif
                        @if($reklam->baslik)<p class="font-medium text-sm">{{ $reklam->baslik }}</p>@endif
                        @if($reklam->link)</a>@endif
                    @endif
                </div>
            @endforeach
        </aside>
    </div>

</div>

@push('scripts')
<script>
(function() {
  var modal = document.getElementById('teklif-edit-modal');
  if (modal) {
    document.querySelectorAll('[data-teklif-edit]').forEach(function(btn) {
      btn.addEventListener('click', function() {
        var amount = this.getAttribute('data-amount');
        var message = this.getAttribute('data-message') || '';
        if (amount != null) {
          var inp = document.getElementById('teklif-edit-amount');
          if (inp) inp.value = amount;
        }
        var msgEl = document.getElementById('teklif-edit-message');
        if (msgEl) msgEl.value = message;
        modal.classList.remove('hidden');
      });
    });
    document.querySelectorAll('[data-teklif-edit-close]').forEach(function(btn) {
      btn.addEventListener('click', function() { modal.classList.add('hidden'); });
    });
  }
})();

(function() {
  var galleryModal = document.getElementById('ihale-gallery-modal');
  if (!galleryModal) return;
  var thumbs = document.querySelectorAll('.ihale-gallery-thumb');
  var imgEl = document.getElementById('ihale-gallery-image');
  var counterEl = document.getElementById('ihale-gallery-counter');
  var closeBtn = document.getElementById('ihale-gallery-close');
  var backdrop = document.getElementById('ihale-gallery-backdrop');
  var prevBtn = document.getElementById('ihale-gallery-prev');
  var nextBtn = document.getElementById('ihale-gallery-next');
  var sources = Array.from(thumbs).map(function(t) { return t.getAttribute('data-src'); });
  var currentIndex = 0;
  var total = sources.length;

  function showSlide(idx) {
    currentIndex = idx;
    if (imgEl) imgEl.src = sources[idx];
    if (counterEl) counterEl.textContent = (idx + 1) + ' / ' + total;
  }

  function openGallery(index) {
    currentIndex = index >= 0 && index < total ? index : 0;
    showSlide(currentIndex);
    galleryModal.classList.remove('hidden');
    document.body.style.overflow = 'hidden';
  }

  function closeGallery() {
    galleryModal.classList.add('hidden');
    document.body.style.overflow = '';
  }

  Array.prototype.forEach.call(thumbs, function(btn, i) {
    btn.addEventListener('click', function() { openGallery(i); });
  });
  if (closeBtn) closeBtn.addEventListener('click', closeGallery);
  if (backdrop) backdrop.addEventListener('click', closeGallery);
  if (prevBtn) prevBtn.addEventListener('click', function() { currentIndex = (currentIndex - 1 + total) % total; showSlide(currentIndex); });
  if (nextBtn) nextBtn.addEventListener('click', function() { currentIndex = (currentIndex + 1) % total; showSlide(currentIndex); });

  document.addEventListener('keydown', function(e) {
    if (!galleryModal.classList.contains('hidden')) {
      if (e.key === 'Escape') closeGallery();
      if (e.key === 'ArrowLeft' && prevBtn) { currentIndex = (currentIndex - 1 + total) % total; showSlide(currentIndex); }
      if (e.key === 'ArrowRight' && nextBtn) { currentIndex = (currentIndex + 1) % total; showSlide(currentIndex); }
    }
  });
})();
</script>
@endpush
@endsection
