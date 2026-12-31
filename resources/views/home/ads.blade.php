@php $homeAds = \App\Models\AdZone::getForPagePosition('home', $konum, 2); @endphp
@if($homeAds->isNotEmpty())
<div class="np-wide py-6 grid sm:grid-cols-2 gap-4">
    @foreach($homeAds as $reklam)
        <div class="rounded-2xl border border-zinc-200 dark:border-zinc-800 p-4 flex items-center justify-center">
            @if($reklam->isCode()){!! $reklam->kod !!}@else
                @if($reklam->link)<a href="{{ $reklam->link }}" target="_blank" rel="noopener noreferrer nofollow sponsored" class="block w-full">@endif
                @if($reklam->resim)<img src="{{ $reklam->resim }}" alt="{{ $reklam->baslik ?? 'Reklam' }}" class="w-full h-24 object-cover rounded-lg" loading="lazy">@endif
                @if($reklam->baslik)<p class="font-medium mt-2">{{ $reklam->baslik }}</p>@endif
                @if($reklam->link)</a>@endif
            @endif
        </div>
    @endforeach
</div>
@endif
