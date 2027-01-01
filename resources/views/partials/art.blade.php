{{-- Tek ikon ve görsel kaynağı. @include('partials.art', ['name' => 'home', 'class' => 'w-16'])
     kamyon / kamyon-yan: 3B kamyon görseli. Diğerleri: resources/icons (Phosphor duotone). --}}
@php
    $class = $class ?? 'w-16';
    $harita = ['home' => 'house-line', 'boxes' => 'package', 'office' => 'buildings', 'storage' => 'warehouse', 'sofa' => 'couch', 'globe' => 'globe-hemisphere-west', 'price' => 'calculator', 'volume' => 'cube', 'distance' => 'path', 'list' => 'clipboard-text', 'shield' => 'shield-check', 'truck' => 'truck', 'tir' => 'truck-trailer', 'faq' => 'chats-circle', 'takvim' => 'calendar-check', 'sozlesme' => 'signature', 'odeme' => 'hand-coins', 'mesaj' => 'envelope-simple'];
    $ton = ['sofa' => 'turuncu', 'price' => 'turuncu', 'boxes' => 'turuncu', 'storage' => 'yesil', 'list' => 'yesil', 'shield' => 'yesil', 'office' => 'mor', 'volume' => 'mor', 'takvim' => 'mor'][$name] ?? 'mavi';
    $dosya = resource_path('icons/'.basename($harita[$name] ?? $name).'.svg');
@endphp
@if(in_array($name, ['kamyon', 'kamyon-yan', 'kamyon-bos'], true))
@php [$gw, $gh] = ['kamyon' => [1052, 511], 'kamyon-yan' => [760, 318], 'kamyon-bos' => [900, 376]][$name]; @endphp
<img src="{{ asset('img/'.$name.'.webp') }}" alt="" width="{{ $gw }}" height="{{ $gh }}" class="np-art np-photo {{ $class }}" @if($name !== 'kamyon-yan') loading="lazy" @endif>
@elseif(is_file($dosya))
<span class="np-art np-ico ton-{{ $ton }} {{ $class }}" aria-hidden="true">{!! file_get_contents($dosya) !!}</span>
@endif
