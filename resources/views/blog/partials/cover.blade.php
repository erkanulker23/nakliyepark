{{-- Yazı kapağı: görsel yoksa konuya göre çizim --}}
@php
    $img = $post->image ? (Str::startsWith($post->image, 'http') ? $post->image : asset('storage/'.$post->image)) : null;
    $t = mb_strtolower($post->title);
    $art = match (true) {
        Str::contains($t, ['fiyat', 'ücret', 'maliyet', 'bütçe', 'ne kadar']) => 'price',
        Str::contains($t, ['sigorta', 'güven', 'sözleşme', 'dikkat', 'hata', 'dolandır']) => 'shield',
        Str::contains($t, ['kaç gün', 'takvim', 'ne zaman']) => 'takvim',
        Str::contains($t, ['paket', 'koli', 'ambalaj', 'eşya']) => 'boxes',
        Str::contains($t, ['ofis', 'işyeri', 'iş yeri']) => 'office',
        Str::contains($t, ['depo']) => 'storage',
        Str::contains($t, ['parça', 'mobilya', 'koltuk', 'piyano']) => 'sofa',
        Str::contains($t, ['liste', 'öncesi', 'hazırlık', 'yapılması', 'kaç gün']) => 'list',
        Str::contains($t, ['uluslararası', 'yurt dışı']) => 'globe',
        Str::contains($t, ['şehirler arası', 'istanbul', 'ankara', 'izmir', 'mesafe', 'bölge']) => 'distance',
        Str::contains($t, ['ev ']) => 'home',
        default => ['truck', 'home', 'boxes'][$post->id % 3],
    };
    $ton = match ($art) { 'price', 'sofa', 'boxes' => 'turuncu', 'shield', 'storage', 'list' => 'yesil', 'office', 'takvim' => 'mor', default => 'mavi' };
    // Her dördüncü yazıda koyu kapak: liste tekdüze görünmesin
    $zemin = $post->id % 4 === 2 ? 'bg-emerald-950' : 'np-kapak ton-'.$ton;
@endphp
@if($img)
    <img src="{{ $img }}" alt="" loading="{{ $eager ?? false ? 'eager' : 'lazy' }}" width="1200" height="750" class="np-zoom w-full h-full object-cover">
@else
    <span class="np-zoom {{ $zemin }} w-full h-full flex items-center justify-center">@include('partials.art', ['name' => $art, 'class' => 'w-[26%] min-w-20 max-w-40'])</span>
@endif
