{{-- İhale kartı: rota, hizmet, tarih, hacim, teklif sayısı --}}
@php
    $tarih = $ihale->move_date?->locale('tr')->translatedFormat('j F Y') ?? 'Tarih esnek';
    $gun = $ihale->move_date ? (int) today()->diffInDays($ihale->move_date, false) : null;
    $hacim = (float) $ihale->volume_m3 > 0 ? rtrim(rtrim(number_format((float) $ihale->volume_m3, 1, ',', '.'), '0'), ',').' m³' : null;
    $adet = $ihale->teklifler_count ?? 0;
    $sanat = ['evden_eve_nakliyat' => 'home', 'sehirlerarasi_nakliyat' => 'truck', 'parca_esya_tasimaciligi' => 'sofa', 'esya_depolama' => 'storage', 'ofis_tasima' => 'office', 'uluslararasi_nakliyat' => 'globe'][$ihale->service_type] ?? 'boxes';
@endphp
<a href="{{ route('ihaleler.show', $ihale) }}" class="np-icard np-lift group" data-route="{{ $ihale->from_city }}|{{ $ihale->to_city }}">
    <span class="flex items-start justify-between gap-4">
        <span class="np-stops">
            <span class="np-stops__a"><b>{{ $ihale->from_city }}</b>@if($ihale->from_district)<small>{{ $ihale->from_district }}</small>@endif</span>
            @if($ihale->to_city)<span class="np-stops__b"><b>{{ $ihale->to_city }}</b>@if($ihale->to_district)<small>{{ $ihale->to_district }}</small>@endif</span>@endif
        </span>
        @include('partials.art', ['name' => $sanat, 'class' => 'np-plate w-16 shrink-0'])
    </span>
    <span class="mt-5 flex flex-wrap gap-2 text-sm">
        <span class="np-chip">{{ \App\Models\Ihale::serviceTypeLabels()[$ihale->service_type] ?? 'Nakliyat' }}</span>
        @if($ihale->room_type)<span class="np-chip">{{ $ihale->room_type }}</span>@endif
        @if($hacim)<span class="np-chip">{{ $hacim }}</span>@endif
    </span>
    <span class="mt-5 pt-4 border-t border-zinc-200 dark:border-zinc-700 flex items-center justify-between gap-3">
        <span><span class="block font-medium">{{ $tarih }}</span>@if($gun !== null && $gun >= 0)<span class="block text-sm text-zinc-500 dark:text-zinc-400">{{ $gun === 0 ? 'Bugün taşınıyor' : $gun.' gün kaldı' }}</span>@endif</span>
        <span class="{{ $adet ? 'bg-emerald-600 text-white' : 'bg-kraft-200 text-kraft-900' }} rounded-full px-3.5 py-1.5 text-sm font-medium tabular-nums whitespace-nowrap">{{ $adet ? $adet.' teklif' : 'İlk teklifi verin' }}</span>
    </span>
</a>
