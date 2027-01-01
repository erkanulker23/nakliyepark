@if(($show_firmalar_page ?? true) && $firmalar->count() > 0)
<section class="np-wide np-section">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <h2 class="np-h1">Onaylı nakliye firmaları</h2>
        <a href="{{ route('firmalar.index') }}" class="btn-secondary min-h-[48px]">Tüm firmalar</a>
    </div>
    <div class="mt-10 grid sm:grid-cols-2 lg:grid-cols-3 gap-5" data-stagger>
        @foreach($firmalar as $firma)
            <a href="{{ route('firmalar.show', $firma) }}" class="np-firm np-lift group">
                @if($firma->logo && $firma->logo_approved_at)
                    <img src="{{ asset('storage/'.$firma->logo) }}" alt="" width="72" height="72" loading="lazy" class="w-18 h-18 rounded-2xl object-contain bg-white p-1.5 shrink-0">
                @else
                    <span class="w-18 h-18 rounded-2xl {{ ['bg-emerald-600', 'bg-[#16805a]', 'bg-[#b9450a]', 'bg-[#5a4fc0]'][$firma->id % 4] }} text-white flex items-center justify-center text-2xl font-semibold shrink-0" aria-hidden="true">{{ mb_strtoupper(mb_substr($firma->name, 0, 1)) }}</span>
                @endif
                <span class="min-w-0">
                    <span class="block text-lg font-semibold tracking-tight truncate">{{ $firma->name }}</span>
                    <span class="block mt-0.5 text-zinc-600 dark:text-zinc-400">{{ $firma->city ?: 'Türkiye geneli' }}@if($firma->google_rating), Google puanı {{ number_format((float) $firma->google_rating, 1, ',', '.') }}@endif</span>
                </span>
            </a>
        @endforeach
    </div>
</section>
@endif
