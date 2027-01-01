@extends('layouts.admin')

@section('title', 'İhale detay')
@section('page_heading', 'İhale detay')
@section('page_subtitle', $ihale->from_location_text . ' → ' . $ihale->to_location_text)

@section('content')
<div class="space-y-6">
    @php [$dAd, $dRenk] = ['pending' => ['Onay bekliyor', 'sari'], 'published' => ['Yayında', 'yesil'], 'draft' => ['Taslak', 'gri'], 'closed' => ['Kapalı', 'gri'], 'completed' => ['Tamamlandı', 'mavi'], 'cancelled' => ['İptal', 'kirmizi']][$ihale->status] ?? [$ihale->status, 'gri']; @endphp
    <div class="admin-card p-6 adm-durum">
        <p><span class="adm-rozet is-{{ $dRenk }}">{{ $dAd }}</span> <span class="adm-alt !inline">{{ $ihale->created_at->locale('tr')->translatedFormat('j F Y H:i') }} tarihinde açıldı</span></p>
        <div class="flex flex-wrap items-center gap-2">
            @if($ihale->status === 'pending')
                <form method="POST" action="{{ route('admin.ihaleler.update-status', $ihale) }}">@csrf @method('PATCH')<input type="hidden" name="status" value="published"><button type="submit" class="admin-btn-primary">Onayla ve yayına al</button></form>
            @endif
            <a href="{{ route('admin.ihaleler.edit', $ihale) }}" class="admin-btn-secondary">Düzenle</a>
            @if($ihale->status === 'published')<a href="{{ route('ihaleler.show', $ihale) }}" target="_blank" rel="noopener" class="admin-btn-secondary">Sitede gör</a>@endif
            <form method="POST" action="{{ route('admin.ihaleler.update-status', $ihale) }}">@csrf @method('PATCH')
                <select name="status" class="admin-input !w-auto" aria-label="Durumu değiştir" onchange="this.value && confirm('Durum değişsin mi?') ? this.form.submit() : this.value = ''"><option value="">Durumu değiştir</option>@foreach(['pending' => 'Onay bekliyor', 'published' => 'Yayında', 'closed' => 'Kapalı', 'draft' => 'Taslak', 'cancelled' => 'İptal'] as $k => $ad)@if($k !== $ihale->status)<option value="{{ $k }}">{{ $ad }}</option>@endif @endforeach</select>
            </form>
            <form method="POST" action="{{ route('admin.ihaleler.destroy', $ihale) }}" onsubmit="const n = prompt('İhale silinecek. İsterseniz nedenini yazın:', ''); if (n === null) return false; this.action_reason.value = n;">@csrf @method('DELETE')<input type="hidden" name="action_reason" value=""><button type="submit" class="admin-btn-danger">Sil</button></form>
        </div>
    </div>

    <div class="admin-card p-6 grid md:grid-cols-2 gap-6">
        <div>
            <h3 class="font-semibold text-slate-800 mb-2">Güzergah</h3>
            <p class="text-slate-600">{{ $ihale->from_location_text }} → {{ $ihale->to_location_text }}</p>
            <p class="text-sm text-slate-500 mt-1">{{ $ihale->distance_km ?? '-' }} km · {{ $ihale->volume_m3 ?? '0' }} m³</p>
            @if($ihale->from_address || $ihale->to_address)
                <p class="text-sm text-slate-500 mt-1">{{ $ihale->from_address }} → {{ $ihale->to_address }}</p>
            @endif
        </div>
        <div>
            <h3 class="font-semibold text-slate-800 mb-2">Talep sahibi</h3>
            <p>{{ $ihale->user?->name ?? $ihale->guest_contact_name ?? 'Misafir' }}</p>
            <p class="text-sm text-slate-500">{{ $ihale->user?->email ?? $ihale->guest_contact_email ?? '-' }}</p>
            @if($ihale->guest_contact_phone)<p class="text-sm text-slate-500">{{ $ihale->guest_contact_phone }}</p>@endif
        </div>
        <div class="md:col-span-2">
            <h3 class="font-semibold text-slate-800 mb-2">Taşınma tarihi</h3>
            @if($ihale->move_date || $ihale->move_date_end)
                <p>
                    @if($ihale->move_date_end && $ihale->move_date != $ihale->move_date_end)
                        {{ $ihale->move_date?->format('d.m.Y') }} – {{ $ihale->move_date_end?->format('d.m.Y') }}
                    @else
                        {{ $ihale->move_date?->format('d.m.Y') ?? '-' }}
                    @endif
                </p>
            @else
                <p class="text-slate-600">Fiyat bakıyorum (tarih belli değil)</p>
            @endif
        </div>
        @if($ihale->description)
            <div class="md:col-span-2">
                <h3 class="font-semibold text-slate-800 mb-2">Açıklama</h3>
                <p class="text-slate-600 whitespace-pre-wrap">{{ $ihale->description }}</p>
            </div>
        @endif
    </div>

    <div class="admin-card p-6">
        <h3 class="font-semibold text-slate-800 dark:text-slate-200 mb-3">Teklifler ({{ $ihale->teklifler->count() }})</h3>
        <ul class="space-y-3">
            @forelse($ihale->teklifler as $t)
                @php
                    $statusLabel = match($t->status) { 'accepted' => 'Kabul', 'rejected' => 'Reddedildi', default => 'Beklemede' };
                @endphp
                <li class="flex flex-wrap items-center justify-between gap-2 py-2 border-b border-slate-200 dark:border-slate-600 last:border-0">
                    <div>
                        <span class="font-medium text-slate-800 dark:text-slate-200">{{ $t->company->name ?? '-' }}</span>
                        <span class="text-xs text-slate-500 dark:text-slate-400 ml-2">Teklif: {{ $t->created_at->format('d.m.Y H:i') }}</span>
                    </div>
                    <div class="flex items-center gap-2">
                        <span class="font-medium">{{ number_format($t->amount, 0, ',', '.') }} ₺</span>
                        <span class="text-xs px-2 py-0.5 rounded {{ $t->status === 'accepted' ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-200' : ($t->status === 'rejected' ? 'bg-red-100 text-red-800 dark:bg-red-900/40 dark:text-red-200' : 'bg-slate-100 text-slate-600 dark:bg-slate-700 dark:text-slate-300') }}">{{ $statusLabel }}</span>
                        @if($t->status === 'pending')
                            <form method="POST" action="{{ route('admin.ihaleler.teklif.reject', [$ihale, $t]) }}" class="inline" onsubmit="return confirm('Bu teklif reddedilsin mi?');">
                                @csrf
                                <button type="submit" class="text-xs px-2 py-1 rounded bg-red-100 text-red-700 hover:bg-red-200 dark:bg-red-900/40 dark:text-red-200 dark:hover:bg-red-800/60">Reddet</button>
                            </form>
                        @endif
                    </div>
                </li>
            @empty
                <li class="text-slate-500 dark:text-slate-400">Henüz teklif yok.</li>
            @endforelse
        </ul>
    </div>
</div>
@endsection
