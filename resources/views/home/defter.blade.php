@if(($show_defter_page ?? true) && $defterIlanlari->count() > 0)
<section class="np-wide np-section">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <h2 class="np-h2">Nakliyeci defteri</h2>
            <p class="np-lead mt-3">Boş dönen araçlar ve yük arayan firmalar.</p>
        </div>
        <a href="{{ route('defter.index') }}" class="np-link">Defteri aç</a>
    </div>
    <div class="mt-8 np-rows" data-stagger>
        @foreach($defterIlanlari->take(5) as $ilan)
            <a href="{{ route('defter.show', $ilan) }}" class="group grid sm:grid-cols-[minmax(0,1.2fr)_minmax(0,1fr)_auto] gap-x-6 gap-y-1 items-center py-4">
                <span class="font-medium text-zinc-900 dark:text-white group-hover:underline underline-offset-4">{{ $ilan->from_city }} <span class="text-zinc-400" aria-hidden="true">→</span> {{ $ilan->to_city }}</span>
                <span class="text-sm text-zinc-600 dark:text-zinc-400 truncate">{{ $ilan->company?->name }}</span>
                <span class="text-sm text-zinc-500 dark:text-zinc-400">{{ $ilan->created_at?->locale('tr')->diffForHumans() }}</span>
            </a>
        @endforeach
    </div>
</section>
@endif
