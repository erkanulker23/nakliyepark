@extends('layouts.app')

@section('title', $metaTitle ?? 'Tahmini Fiyat Hesaplama - NakliyePark')
@section('meta_description', $metaDescription ?? 'Ev büyüklüğü, mesafe ve kat bilgisine göre nakliye tahmini fiyatını hesaplayın.')

@section('content')
<div class="np-wide pt-6 pb-20">
    @include('tools.partials.nav')
    <h1 class="np-display mt-8 max-w-4xl np-rise">Taşınmanız ne kadar tutar?</h1>
    <p class="np-lead mt-4 mb-10 np-rise" style="--n:1">Dört soruyu yanıtlayın, fiyat anında hesaplansın.</p>
    @include('tools.partials.price-estimator-widget', ['config' => $config, 'showEmbedLink' => true, 'priceHistoryLast10' => $priceHistoryLast10 ?? collect()])
    @include('tools.partials.extras', ['baslik' => 'Fiyat nasıl hesaplanıyor?', 'varsayilan' => '<p>Kilometre başına bir fiyatla başlarız; yol uzadıkça kilometre fiyatı düşer. Evin büyüklüğü bu tutarı artırır. Asansör yoksa her kat için taşıma ücreti eklenir.</p><p>Paketleme, sigorta ve mobilya montajı bu tahmine dahil değildir. Bunları ihalede firmalara sorabilirsiniz.</p>'])
</div>
@endsection
