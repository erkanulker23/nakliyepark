@extends('layouts.admin')

@section('title', 'Nakliyeciler')
@section('page_heading', 'Nakliyeciler')

@section('content')
<form method="get" action="{{ route('admin.companies.index') }}" class="adm-ara" role="search">
    <input type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Firma, şehir ya da e-posta" aria-label="Ara" class="adm-ara__genis">
    <select name="approved" aria-label="Onay"><option value="">Onay: tümü</option><option value="1" @selected(($filters['approved'] ?? '') === '1')>Onaylı</option><option value="0" @selected(($filters['approved'] ?? '') === '0')>Onay bekliyor</option></select>
    <select name="blocked" aria-label="Üyelik"><option value="">Üyelik: tümü</option><option value="0" @selected(($filters['blocked'] ?? '') === '0')>Açık</option><option value="1" @selected(($filters['blocked'] ?? '') === '1')>Askıda</option></select>
    <select name="package" aria-label="Paket"><option value="">Paket: tümü</option>@foreach($paketler as $p)<option value="{{ $p['id'] ?? '' }}" @selected(($filters['package'] ?? '') === ($p['id'] ?? ''))>{{ $p['name'] ?? $p['id'] ?? '' }}</option>@endforeach</select>
    <select name="sort" aria-label="Sıralama">@foreach(['created_at' => 'En yeni', 'name' => 'Ada göre', 'city' => 'Şehre göre'] as $k => $ad)<option value="{{ $k }}" @selected(($filters['sort'] ?? 'created_at') === $k)>{{ $ad }}</option>@endforeach</select>
    <button type="submit" class="admin-btn-secondary">Filtrele</button>
    @if(array_filter($filters ?? []))<a href="{{ route('admin.companies.index') }}" class="adm-temizle">Temizle</a>@endif
</form>
<div class="adm-ust"><p><b class="tabular-nums">{{ number_format($companies->total(), 0, ',', '.') }}</b> firma</p><a href="{{ route('admin.users.create') }}" class="admin-btn-primary">Yeni firma</a></div>
<div class="admin-card adm-tablo">
    <table class="w-full admin-table">
        <thead><tr><th>Firma</th><th>İletişim</th><th>Durum</th><th>Paket</th><th class="text-right">İş</th><th class="text-right">Kazanç</th><th class="text-right">Komisyon</th><th class="text-right">İşlem</th></tr></thead>
        <tbody>
            @forelse($companies as $c)
                <tr>
                    <td><div class="flex items-center gap-3">@include('firmalar.partials.logo', ['firma' => $c, 'boy' => 'w-11 h-11 text-base', 'enfazla' => 1.6])<span class="min-w-0"><a href="{{ route('admin.companies.edit', $c) }}" class="adm-ad">{{ $c->name }}</a><span class="adm-alt">{{ implode(', ', array_filter([$c->district, $c->city])) ?: 'Adres yok' }}</span></span></div></td>
                    <td>{{ $c->user->email ?? '-' }}<span class="adm-alt">{{ $c->phone }}</span></td>
                    <td>@if($c->blocked_at)<span class="adm-rozet is-kirmizi">Askıda</span>@elseif($c->approved_at)<span class="adm-rozet is-yesil">Onaylı</span>@else<span class="adm-rozet is-sari">Onay bekliyor</span>@endif @if($c->pending_changes_at)<span class="adm-rozet is-mavi">Değişiklik var</span>@endif</td>
                    <td><form method="POST" action="{{ route('admin.companies.update-package', $c) }}">@csrf @method('PATCH')<select name="package" onchange="this.form.submit()" class="adm-kucuksecim" aria-label="{{ $c->name }} paketi"><option value="">Paket yok</option>@foreach($paketler as $p)<option value="{{ $p['id'] ?? '' }}" @selected(($c->package ?? '') === ($p['id'] ?? ''))>{{ $p['name'] ?? $p['id'] }}</option>@endforeach</select></form></td>
                    <td class="text-right tabular-nums">{{ $c->is_sayisi }}</td>
                    <td class="text-right tabular-nums whitespace-nowrap">{{ number_format((float) $c->kazanc, 0, ',', '.') }} ₺</td>
                    <td class="text-right tabular-nums whitespace-nowrap">{{ number_format((float) $c->kazanc * $komisyon / 100, 0, ',', '.') }} ₺</td>
                    <td class="adm-islem">@if($c->approved_at)@if($c->slug && ! $c->blocked_at)<a href="{{ route('firmalar.show', $c->slug) }}" target="_blank" rel="noopener">Sayfası</a>@endif @else<form method="POST" action="{{ route('admin.companies.approve', $c) }}">@csrf<button type="submit" class="is-onay">Onayla</button></form>@endif<a href="{{ route('admin.companies.edit', $c) }}">Düzenle</a><form method="POST" action="{{ route('admin.companies.destroy', $c) }}" onsubmit="return confirm('Bu firma silinsin mi?');">@csrf @method('DELETE')<button type="submit">Sil</button></form></td>
                </tr>
            @empty
                <tr><td colspan="8" class="adm-bos">Bu filtreye uyan firma yok.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@if($companies->hasPages())<div class="mt-6">{{ $companies->links() }}</div>@endif
@endsection
