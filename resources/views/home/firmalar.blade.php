@if(($show_firmalar_page ?? true) && $firmalar->count() > 0)
<section class="np-wide np-section">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <h2 class="np-h1">Onaylı nakliye firmaları</h2>
        <a href="{{ route('firmalar.index') }}" class="btn-secondary min-h-[48px]">Tüm firmalar</a>
    </div>
    <div class="mt-10 grid sm:grid-cols-2 lg:grid-cols-3 gap-5" data-stagger>
        @foreach($firmalar as $firma)
            <a href="{{ route('firmalar.show', $firma) }}" class="np-firm np-lift group">
                @include('firmalar.partials.logo', ['firma' => $firma, 'boy' => 'w-18 h-18 text-2xl', 'renk' => ['bg-emerald-600', 'bg-[#16805a]', 'bg-[#b9450a]', 'bg-[#5a4fc0]'][$firma->id % 4].' text-white'])
                <span class="min-w-0">
                    <span class="block text-lg font-semibold tracking-tight truncate">{{ $firma->name }}</span>@if($firma->hasPackage())<span class="block my-1">@include('firmalar.partials.gold-seal', ['class' => 'np-seal--k'])</span>@endif
                    <span class="block mt-0.5 text-zinc-600 dark:text-zinc-400">{{ $firma->city ?: 'Türkiye geneli' }}@if($firma->google_rating), Google puanı {{ number_format((float) $firma->google_rating, 1, ',', '.') }}@endif</span>
                </span>
            </a>
        @endforeach
    </div>
</section>
@endif
