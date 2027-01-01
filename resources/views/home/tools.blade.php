<section class="np-wide np-section">
    <div class="grid lg:grid-cols-[minmax(0,24rem)_minmax(0,1fr)] gap-10 lg:gap-16 items-center">
        <div>
            <h2 class="np-h1">Taşınmadan önce hesaplayın</h2>
            <p class="np-lead mt-5">Ne kadar yer tutar, kaç kilometre, yaklaşık ne kadar? Ücretsiz araçlarla birkaç dakikada görün.</p>
        </div>
        <div class="grid sm:grid-cols-2 gap-4 sm:gap-5" data-stagger>
            @foreach([['Tahmini fiyat', 'Bütçenizi önceden görün', 'tools.price-estimator', 'price', 'turuncu'], ['Hacim hesaplama', 'Eşyanız kaç m³ tutar', 'tools.volume', 'volume', 'mor'], ['Mesafe hesaplama', 'İki adres arası kaç km', 'tools.distance', 'distance', 'mavi'], ['Kontrol listesi', 'Hiçbir şeyi unutmayın', 'tools.checklist', 'list', 'yesil']] as [$t, $d, $r, $a, $c])
                <a href="{{ route($r) }}" class="np-tool np-lift ton-{{ $c }}">
                    @include('partials.art', ['name' => $a, 'class' => 'np-plate w-18 shrink-0'])
                    <span><span class="block text-xl font-semibold tracking-tight">{{ $t }}</span><span class="block mt-1 text-zinc-600 dark:text-zinc-400">{{ $d }}</span></span>
                </a>
            @endforeach
        </div>
    </div>
</section>
