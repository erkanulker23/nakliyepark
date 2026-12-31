@if($sponsors->count() > 0)
<section class="np-wide py-12">
    <h2 class="text-sm text-zinc-500 dark:text-zinc-400">Sponsorlarımız</h2>
    <ul class="mt-5 flex flex-wrap items-center gap-x-12 gap-y-6">
        @foreach($sponsors as $sponsor)
            <li>
                @if($sponsor->url)<a href="{{ $sponsor->url }}" target="_blank" rel="noopener noreferrer sponsored" class="block">@endif
                @if($sponsor->logo)<img src="{{ Str::startsWith($sponsor->logo, 'http') ? $sponsor->logo : asset('storage/'.$sponsor->logo) }}" alt="{{ $sponsor->name }}" class="h-9 w-auto max-w-[150px] object-contain" loading="lazy">@else<span class="font-medium text-zinc-700 dark:text-zinc-300">{{ $sponsor->name }}</span>@endif
                @if($sponsor->url)</a>@endif
            </li>
        @endforeach
    </ul>
</section>
@endif
