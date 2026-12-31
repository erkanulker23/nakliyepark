{{-- Bir ihale satırı: rota, tarih, hacim, teklif sayısı --}}
@php
    $compact = $compact ?? false;
    $tarih = $ihale->move_date?->locale('tr')->translatedFormat('j F Y') ?? 'Tarih esnek';
    $hacim = (float) $ihale->volume_m3 > 0 ? rtrim(rtrim(number_format((float) $ihale->volume_m3, 1, ',', '.'), '0'), ',').' m³' : null;
    $hizmet = \App\Models\Ihale::serviceTypeLabels()[$ihale->service_type] ?? 'Nakliyat';
    $adet = $ihale->teklifler_count ?? 0;
@endphp
<a href="{{ route('ihaleler.show', $ihale) }}" class="np-row group flex items-center justify-between gap-5 {{ $compact ? 'py-4' : 'py-5' }}">
    <span class="min-w-0 {{ $compact ? '' : 'grid sm:grid-cols-[minmax(0,1.3fr)_minmax(0,1fr)] gap-x-8 gap-y-1 flex-1 items-center' }}">
        <span class="block font-semibold text-zinc-900 dark:text-white group-hover:underline underline-offset-4 {{ $compact ? '' : 'text-lg tracking-tight' }}">
            {{ $compact ? $ihale->from_city : implode(', ', array_filter([$ihale->from_district, $ihale->from_city])) }}
            @if($ihale->to_city)<span class="np-arrow text-zinc-400 font-normal" aria-label="varış">→</span> {{ $compact ? $ihale->to_city : implode(', ', array_filter([$ihale->to_district, $ihale->to_city])) }}@endif
        </span>
        <span class="block text-sm text-zinc-500 dark:text-zinc-400 mt-0.5">{{ implode(' · ', array_filter([$compact ? null : $hizmet, $tarih, $hacim])) }}</span>
    </span>
    <span class="shrink-0 text-sm tabular-nums {{ $adet ? 'text-emerald-700 dark:text-emerald-300 font-medium' : 'text-zinc-500 dark:text-zinc-400' }}">{{ $adet ? $adet.' teklif' : 'İlk teklif bekleniyor' }}</span>
</a>
