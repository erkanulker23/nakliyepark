{{-- Paketli firma kartı (kısa). Kurumsal: koyu zemin, altın çerçeve. Profesyonel: mavi. Başlangıç: beyaz. --}}
@php
    $mini = $mini ?? false; // Defterin dar sağ sütunu
    $d = $firma->paketDuzeyi();
    $puan = (float) ($firma->reviews_avg_rating ?? 0);
    $yer = implode(', ', array_filter([$firma->district, $firma->city])) ?: 'Türkiye geneli';
@endphp
<article class="np-pk np-pk--{{ $d }} group">
    <div class="np-pk__ust">
        @include('firmalar.partials.logo', ['firma' => $firma, 'boy' => 'w-14 h-14 text-xl', 'renk' => 'np-dolgu--'.$d, 'enfazla' => 1.7])
        @include('firmalar.partials.gold-seal', ['class' => 'np-seal--k'])
    </div>
    <h3><a href="{{ route('firmalar.show', $firma) }}" class="after:absolute after:inset-0">{{ $firma->name }}</a></h3>
    <p class="np-pk__yer">{{ $yer }}@if($firma->reviews_count > 0)<span><i aria-hidden="true">★</i> <b class="tabular-nums">{{ number_format($puan, 1, ',', '.') }}</b> ({{ $firma->reviews_count }} yorum)</span>@endif</p>
    <a href="{{ route('ihale.create', ['for_company' => $firma->id]) }}" class="np-pk__dugme">Teklif iste</a>
</article>
