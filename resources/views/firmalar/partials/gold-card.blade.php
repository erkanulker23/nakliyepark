{{-- Paketli firma kartı. Kurumsal: geniş, altın çerçeveli, fotoğraflı. Profesyonel: mavi. Başlangıç: açık renk, kısa. --}}
@php
    $mini = $mini ?? false;
    $d = $firma->paketDuzeyi();
    $puan = (float) ($firma->reviews_avg_rating ?? 0);
    $hizmetler = collect($firma->services ?? [])->map(fn ($s) => \App\Models\Company::serviceLabels()[$s] ?? null)->filter()->take(3);
    $foto = ! $mini && $d === 'kurumsal' ? $firma->approvedVehicleImages->first() : null;
    $kart = ['kurumsal' => 'np-gold', 'profesyonel' => 'np-gold np-gold--pro', 'baslangic' => 'np-bas'][$d];
    $teklif = route('ihale.create', ['for_company' => $firma->id]);
    $yer = implode(', ', array_filter($mini ? [$firma->city] : [$firma->city, $firma->district])) ?: 'Türkiye geneli';
    $boy = $mini ? 'w-16 h-16 text-2xl' : ['kurumsal' => 'w-28 h-28 text-5xl', 'profesyonel' => 'w-24 h-24 text-4xl', 'baslangic' => 'w-20 h-20 text-3xl'][$d];
@endphp
<article class="{{ $kart }} {{ $mini ? 'np-gold--mini' : '' }} group">
    <div class="{{ $d === 'baslangic' ? 'np-bas__in' : 'np-gold__in' }}">
        @if($d === 'kurumsal' && ! $mini)
            <div class="np-kur__foto" aria-hidden="true">
                @if($foto)<img src="{{ asset('storage/'.$foto->path) }}" alt="" loading="lazy" decoding="async">@else @include('partials.art', ['name' => 'kamyon', 'class' => 'w-full']) @endif
            </div>
        @endif
        <div class="np-kart__ust">
            @include('firmalar.partials.logo', ['firma' => $firma, 'boy' => $boy, 'renk' => 'np-dolgu--'.$d])
            @include('firmalar.partials.gold-seal', ['class' => $mini ? 'np-seal--k' : ''])
        </div>
        <h3 class="np-kart__ad"><a href="{{ route('firmalar.show', $firma) }}" class="after:absolute after:inset-0">{{ $firma->name }}</a></h3>
        <p class="np-kart__ince mt-1">{{ $yer }}</p>
        @if($firma->reviews_count > 0)
            <p class="mt-3 flex items-center gap-2 {{ $mini ? 'text-sm' : '' }}"><span class="np-stars {{ $d === 'baslangic' ? 'np-stars--light' : '' }}" style="--p:{{ round($puan * 20) }}%" aria-hidden="true">★★★★★</span><b class="tabular-nums">{{ number_format($puan, 1, ',', '.') }}</b><span class="np-kart__ince">{{ $firma->reviews_count }} yorum</span></p>
        @endif
        @if(! $mini && $d !== 'baslangic')
            @if($firma->description)<p class="np-kart__ince mt-4 leading-relaxed {{ $d === 'kurumsal' ? 'line-clamp-3 text-lg' : 'line-clamp-2' }}">{{ $firma->description }}</p>@endif
            @if($hizmetler->isNotEmpty())<p class="mt-5 flex flex-wrap gap-2 text-sm">@foreach($hizmetler as $h)<span class="rounded-lg bg-white/12 px-3 py-1.5">{{ $h }}</span>@endforeach</p>@endif
        @endif
        <div class="mt-auto {{ $mini ? 'pt-5' : 'pt-7' }}"><a href="{{ $teklif }}" class="{{ $d === 'baslangic' ? 'np-basbtn' : 'np-goldbtn' }} relative z-10">{{ $mini ? 'Teklif iste' : 'Bu firmadan teklif iste' }}</a></div>
    </div>
</article>
