@php $boy = $boy ?? 'w-18 h-18 text-2xl'; @endphp
@if($firma->logo && $firma->logo_approved_at && trim($firma->logo) !== '')
    <img src="{{ asset('storage/'.$firma->logo) }}" alt="" width="88" height="88" loading="lazy" class="{{ $boy }} rounded-2xl object-contain bg-white p-1.5 shrink-0">
@else
    <span class="{{ $boy }} rounded-2xl {{ $renk ?? 'bg-emerald-600 text-white' }} flex items-center justify-center font-semibold shrink-0" aria-hidden="true">{{ mb_strtoupper(mb_substr(trim($firma->name) ?: 'F', 0, 1)) }}</span>
@endif
