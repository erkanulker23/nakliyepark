{{-- Türkiye haritası. mode: demo (ana sayfa), fixed (tek rota), list (kartın üstüne gelince), wizard (formu izler) --}}
@php
    $mapPoints = collect(config('turkey_city_coordinates', []))->map(fn ($c) => [round(($c[1] - 25.6) * 31.4, 1), round((42.35 - $c[0]) * 40.5, 1)])->all();
@endphp
<svg viewBox="-6 -4 632 276" class="np-map {{ $class ?? 'w-full h-auto' }}" role="img" aria-label="{{ $alt ?? 'Türkiye haritası üzerinde taşınma rotası' }}" data-mode="{{ $mode ?? 'demo' }}" data-map='@json($mapPoints)' data-routes='@json(array_values($routes ?? []))'>
    <g class="np-map-dots">@foreach($mapPoints as [$x, $y])<circle cx="{{ $x }}" cy="{{ $y }}" r="3" style="--i:{{ (int) round($x / 12) }}"/>@endforeach</g>
    <g class="np-map-live"></g>
</svg>
