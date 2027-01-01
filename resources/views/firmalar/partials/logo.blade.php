@php
    $boy = $boy ?? 'w-18 h-18 text-2xl';
    $logo = ($firma->logo && $firma->logo_approved_at && trim($firma->logo) !== '') ? \App\Services\LogoKirpici::bilgi($firma->logo) : null;
    // Geniş logolar kare kutuda küçülmesin: kutu logonun enine göre uzar
    $en = $logo ? round(min($enfazla ?? 1.9, max(1, $logo['oran'])), 2) : 1;
@endphp
@if($logo)
    <img src="{{ $logo['url'] }}" alt="{{ $firma->name }} logosu" loading="lazy" decoding="async" class="{{ $boy }} np-logo shrink-0" style="aspect-ratio:{{ $en }};background-color:{{ $logo['zemin'] }}">
@else
    <span class="{{ $boy }} rounded-2xl {{ $renk ?? 'bg-emerald-600 text-white' }} flex items-center justify-center font-semibold shrink-0" aria-hidden="true">{{ mb_strtoupper(mb_substr(trim($firma->name) ?: 'F', 0, 1)) }}</span>
@endif
