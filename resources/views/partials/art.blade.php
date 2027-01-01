{{-- Tek ikon ve görsel kaynağı. @include('partials.art', ['name' => 'home', 'class' => 'w-16'])
     Çizimler: resources/icons (Phosphor duotone). Büyük marka işareti için: partials/imza --}}
@php
    $class = $class ?? 'w-16';
    $harita = ['home' => 'house-line', 'boxes' => 'package', 'office' => 'buildings', 'storage' => 'warehouse', 'sofa' => 'couch', 'globe' => 'globe-hemisphere-west', 'price' => 'calculator', 'volume' => 'cube', 'distance' => 'path', 'list' => 'clipboard-text', 'shield' => 'shield-check', 'truck' => 'truck', 'tir' => 'truck-trailer', 'faq' => 'chats-circle', 'takvim' => 'calendar-check', 'sozlesme' => 'signature', 'odeme' => 'hand-coins', 'mesaj' => 'envelope-simple'];
    $ton = ['sofa' => 'turuncu', 'price' => 'turuncu', 'boxes' => 'turuncu', 'storage' => 'yesil', 'list' => 'yesil', 'shield' => 'yesil', 'office' => 'mor', 'volume' => 'mor', 'takvim' => 'mor'][$name] ?? 'mavi';
    $dosya = resource_path('icons/'.basename($harita[$name] ?? $name).'.svg');
@endphp
@if(is_file($dosya))
<span class="np-art np-ico ton-{{ $ton }} {{ $class }}" aria-hidden="true">{!! file_get_contents($dosya) !!}</span>
@endif
