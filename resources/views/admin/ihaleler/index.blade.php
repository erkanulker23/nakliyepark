@extends('layouts.admin')

@section('title', 'İhaleler')
@section('page_heading', 'İhaleler')

@section('content')
@php
    $durumlar = ['pending' => ['Onay bekliyor', 'sari'], 'published' => ['Yayında', 'yesil'], 'draft' => ['Taslak', 'gri'], 'closed' => ['Kapalı', 'gri'], 'completed' => ['Tamamlandı', 'mavi'], 'cancelled' => ['İptal', 'kirmizi']];
    $bekleyen = \App\Models\Ihale::where('status', 'pending')->count();
@endphp
@if($bekleyen > 0 && ($filters['status'] ?? '') !== 'pending')
    <a href="{{ route('admin.ihaleler.index', ['status' => 'pending']) }}" class="adm-uyari"><b>{{ $bekleyen }} ihale onay bekliyor.</b> Yalnızca onları göster</a>
@endif
<form method="get" action="{{ route('admin.ihaleler.index') }}" class="adm-ara" role="search">
    <input type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Ad, e-posta, şehir ya da açıklama" aria-label="Ara" class="adm-ara__genis">
    <select name="status" aria-label="Durum"><option value="">Tüm durumlar</option>@foreach(['pending', 'published', 'closed', 'draft', 'cancelled'] as $d)<option value="{{ $d }}" @selected(($filters['status'] ?? '') === $d)>{{ $durumlar[$d][0] }}</option>@endforeach</select>
    <div data-yer class="contents">
        <select name="from_city" data-yer-il data-secili="{{ $filters['from_city'] ?? '' }}" aria-label="Çıkış ili"><option value="">Nereden: tüm iller</option>@foreach(array_keys(config('turkey_city_coordinates', [])) as $s)<option value="{{ $s }}" @selected(($filters['from_city'] ?? '') === $s)>{{ $s }}</option>@endforeach</select>
        <select name="from_district" data-yer-ilce data-secili="{{ $filters['from_district'] ?? '' }}" aria-label="Çıkış ilçesi"><option value="">Önce il seçin</option></select>
    </div>
    <div data-yer class="contents">
        <select name="to_city" data-yer-il data-secili="{{ $filters['to_city'] ?? '' }}" aria-label="Varış ili"><option value="">Nereye: tüm iller</option>@foreach(array_keys(config('turkey_city_coordinates', [])) as $s)<option value="{{ $s }}" @selected(($filters['to_city'] ?? '') === $s)>{{ $s }}</option>@endforeach</select>
        <select name="to_district" data-yer-ilce data-secili="{{ $filters['to_district'] ?? '' }}" aria-label="Varış ilçesi"><option value="">Önce il seçin</option></select>
    </div>
    <label>Açılış <input type="date" name="date_from" value="{{ $filters['date_from'] ?? '' }}" aria-label="Başlangıç tarihi"></label>
    <label>ile <input type="date" name="date_to" value="{{ $filters['date_to'] ?? '' }}" aria-label="Bitiş tarihi"></label>
    <button type="submit" class="admin-btn-secondary">Filtrele</button>
    @if(array_filter($filters ?? []))<a href="{{ route('admin.ihaleler.index') }}" class="adm-temizle">Temizle</a>@endif
</form>
<div class="adm-ust">
    <p><b class="tabular-nums">{{ number_format($ihaleler->total(), 0, ',', '.') }}</b> ihale</p>
    @foreach([['bulk-publish', 'Seçilenleri yayınla', 'admin-btn-secondary', ''], ['bulk-close', 'Kapat', 'admin-btn-secondary', ''], ['bulk-delete', 'Sil', 'admin-btn-danger', 'ihale silinecek. Devam edilsin mi?']] as [$r, $ad, $sinif, $sor])
        <form method="POST" action="{{ route('admin.ihaleler.'.$r) }}" data-toplu=".bulk-ihale-id" data-sor="{{ $sor }}">@csrf<input type="hidden" name="ids"><button type="submit" class="{{ $sinif }}" disabled>{{ $ad }}</button></form>
    @endforeach
    <a href="{{ route('admin.ihaleler.create') }}" class="admin-btn-primary">Yeni ihale</a>
</div>
<div class="admin-card adm-tablo">
    <table class="w-full admin-table">
        <thead><tr><th class="adm-sec"><input type="checkbox" data-hepsi=".bulk-ihale-id" aria-label="Tümünü seç"></th><th>Güzergah</th><th>Talep sahibi</th><th>Taşınma</th><th>Teklif</th><th>Durum</th><th>Açılış</th><th class="text-right">İşlem</th></tr></thead>
        <tbody>
            @forelse($ihaleler as $i)
                @php [$dAd, $dRenk] = $durumlar[$i->status] ?? [$i->status, 'gri']; @endphp
                <tr>
                    <td class="adm-sec"><input type="checkbox" class="bulk-ihale-id" value="{{ $i->id }}" aria-label="Seç"></td>
                    <td><a href="{{ route('admin.ihaleler.show', $i) }}" class="adm-ad">{{ $i->from_location_text }} → {{ $i->to_location_text }}</a>@if($i->volume_m3 > 0)<span class="adm-alt">{{ rtrim(rtrim(number_format((float) $i->volume_m3, 2, ',', '.'), '0'), ',') }} m³</span>@endif</td>
                    <td>{{ $i->user?->name ?? $i->guest_contact_name ?? 'Misafir' }}@unless($i->user)<span class="adm-alt">Üye değil</span>@endunless</td>
                    <td class="whitespace-nowrap">@if($i->move_date){{ $i->move_date->format('d.m.Y') }}@if($i->move_date_end && ! $i->move_date_end->isSameDay($i->move_date)) – {{ $i->move_date_end->format('d.m.Y') }}@endif @else<span class="adm-alt">Belli değil</span>@endif</td>
                    <td class="tabular-nums">{{ $i->teklifler_count }}</td>
                    <td><span class="adm-rozet is-{{ $dRenk }}">{{ $dAd }}</span></td>
                    <td class="whitespace-nowrap">{{ $i->created_at->format('d.m.Y') }}</td>
                    <td class="adm-islem">@if($i->status === 'pending')<form method="POST" action="{{ route('admin.ihaleler.update-status', $i) }}">@csrf @method('PATCH')<input type="hidden" name="status" value="published"><button type="submit" class="is-onay">Onayla</button></form>@endif<a href="{{ route('admin.ihaleler.edit', $i) }}">Düzenle</a><form method="POST" action="{{ route('admin.ihaleler.destroy', $i) }}" onsubmit="return confirm('Bu ihale silinsin mi?');">@csrf @method('DELETE')<button type="submit">Sil</button></form></td>
                </tr>
            @empty
                <tr><td colspan="8" class="adm-bos">Bu filtreye uyan ihale yok.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@if($ihaleler->hasPages())<div class="mt-6">{{ $ihaleler->links() }}</div>@endif
@endsection
