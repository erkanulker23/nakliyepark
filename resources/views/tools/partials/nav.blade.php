<nav class="flex gap-2 overflow-x-auto scrollbar-hide py-1 -mx-4 px-4 sm:mx-0 sm:px-0" aria-label="Hesaplama araçları">
    @foreach(['tools.price-estimator' => 'Tahmini fiyat', 'tools.volume' => 'Hacim', 'tools.distance' => 'Mesafe', 'tools.checklist' => 'Kontrol listesi', 'tools.moving-calendar' => 'Taşınma takvimi'] as $r => $ad)
        <a href="{{ route($r) }}" class="np-pick" @if(request()->routeIs($r)) aria-current="page" @endif><span class="{{ request()->routeIs($r) ? 'is-on' : '' }}">{{ $ad }}</span></a>
    @endforeach
</nav>
