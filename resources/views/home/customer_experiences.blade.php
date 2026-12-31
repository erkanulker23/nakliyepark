@if($musteriVideolari->count() > 0)
<section class="np-wide np-section">
    <h2 class="np-h2">Müşteriler anlatıyor</h2>
    <div class="mt-10 flex gap-5 overflow-x-auto snap-x pb-4 scrollbar-hide" tabindex="0" aria-label="Müşteri videoları">
        @foreach($musteriVideolari as $review)
            <figure class="shrink-0 w-60 snap-start">
                <video class="w-full aspect-[9/16] rounded-2xl bg-zinc-900 object-cover" src="{{ Str::startsWith($review->video_path, 'http') ? $review->video_path : asset('storage/'.$review->video_path) }}" controls playsinline preload="none"></video>
                <figcaption class="mt-3">
                    <p class="font-medium text-zinc-900 dark:text-white">{{ Str::before($review->user?->name ?? 'Müşteri', ' ') }}, {{ $review->rating }}/5</p>
                    @if($review->company)<p class="text-sm text-zinc-500 dark:text-zinc-400">{{ $review->company->name }}</p>@endif
                </figcaption>
            </figure>
        @endforeach
    </div>
</section>
@endif
