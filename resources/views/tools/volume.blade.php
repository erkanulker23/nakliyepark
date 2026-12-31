@extends('layouts.app')

@section('title', $metaTitle ?? 'Hacim Hesaplama - NakliyePark')
@section('meta_description', $metaDescription ?? 'Odaya göre eşya seçerek taşınacak hacmi hesaplayın. Toplam m³ ve uygun aracı görün.')

@section('content')
<div class="np-wide pt-6 pb-20">
    @include('tools.partials.nav')
    <h1 class="np-display mt-8 max-w-4xl np-rise">Eşyanız hangi araca sığar?</h1>
    <p class="np-lead mt-4 mb-10 np-rise" style="--n:1">Eşyalara dokunun, kasanın dolduğunu görün.</p>
    @include('tools.partials.volume-calculator')
    @include('tools.partials.extras', ['baslik' => 'Hacim nasıl hesaplanıyor?', 'embedH' => 900, 'varsayilan' => '<p>Her eşyanın kapladığı en az ve en çok yer bellidir. Seçtiklerinizi toplar, ikisinin ortasını alırız. Araç önerisi panelvan 12, kamyonet 18, kamyon 50 ve tır 90 m³ kabul edilerek yapılır.</p><p>Seçimleriniz bu tarayıcıda saklanır, sayfaya döndüğünüzde kaldığınız yerden devam edersiniz.</p>'])
</div>
@endsection
