{{-- Gold (paketli) firma kartı --}}
@php
    $puan = (float) ($firma->reviews_avg_rating ?? 0);
    $hizmetler = collect($firma->services ?? [])->map(fn ($s) => \App\Models\Company::serviceLabels()[$s] ?? null)->filter()->take(3);
@endphp
<article class="np-gold group">
    <div class="np-gold__in">
        <div class="flex items-start justify-between gap-4">
            @include('firmalar.partials.logo', ['firma' => $firma, 'boy' => 'w-20 h-20 text-3xl', 'renk' => 'np-goldfill'])
            @include('firmalar.partials.gold-seal')
        </div>
        <h3 class="mt-6 text-2xl font-semibold tracking-[-0.025em] leading-tight"><a href="{{ route('firmalar.show', $firma) }}" class="after:absolute after:inset-0">{{ $firma->name }}</a></h3>
        <p class="mt-1.5 text-emerald-100">{{ implode(', ', array_filter([$firma->city, $firma->district])) ?: 'Türkiye geneli' }}</p>
        @if($firma->reviews_count > 0)
            <p class="mt-4 flex items-center gap-2"><span class="np-stars" style="--p:{{ round($puan * 20) }}%" aria-hidden="true">★★★★★</span><b class="tabular-nums">{{ number_format($puan, 1, ',', '.') }}</b><span class="text-emerald-200">{{ $firma->reviews_count }} yorum</span></p>
        @endif
        @if($firma->description)<p class="mt-4 leading-relaxed text-emerald-100 line-clamp-2">{{ $firma->description }}</p>@endif
        @if($hizmetler->isNotEmpty())
            <p class="mt-5 flex flex-wrap gap-2 text-sm">@foreach($hizmetler as $h)<span class="rounded-lg bg-white/10 px-3 py-1.5">{{ $h }}</span>@endforeach</p>
        @endif
        <div class="mt-auto pt-7"><a href="{{ route('ihale.create', ['for_company' => $firma->id]) }}" class="np-goldbtn relative z-10">Bu firmadan teklif iste</a></div>
    </div>
</article>
