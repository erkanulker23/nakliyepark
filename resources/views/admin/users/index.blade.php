@extends('layouts.admin')

@section('title', 'Tüm hesaplar')
@section('page_heading', 'Tüm hesaplar')

@section('content')
<form method="get" action="{{ route('admin.users.index') }}" class="adm-ara" role="search">
    <input type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Ad, e-posta, telefon ya da firma" aria-label="Ara" class="adm-ara__genis">
    <select name="role" aria-label="Hesap türü"><option value="">Tüm hesap türleri</option>@foreach(['musteri' => 'Müşteri', 'nakliyeci' => 'Nakliyeci', 'admin' => 'Yönetici'] as $k => $ad)<option value="{{ $k }}" @selected(($filters['role'] ?? '') === $k)>{{ $ad }}</option>@endforeach</select>
    <select name="days" aria-label="Kayıt zamanı"><option value="">Her zaman</option>@foreach([1 => 'Son 24 saat', 7 => 'Son 7 gün', 30 => 'Son 30 gün'] as $k => $ad)<option value="{{ $k }}" @selected((int) ($filters['days'] ?? 0) === $k)>{{ $ad }}</option>@endforeach</select>
    <select name="blocked" aria-label="Engel durumu"><option value="">Engelli ve engelsiz</option><option value="1" @selected(($filters['blocked'] ?? '') === '1')>Yalnızca engelliler</option></select>
    <button type="submit" class="admin-btn-secondary">Filtrele</button>
    @if(array_filter($filters))<a href="{{ route('admin.users.index') }}" class="adm-temizle">Temizle</a>@endif
</form>
<div class="adm-ust">
    <p><b class="tabular-nums">{{ number_format($users->total(), 0, ',', '.') }}</b> hesap</p>
    <form method="POST" action="{{ route('admin.users.bulk-delete') }}" data-toplu=".bulk-user-id" data-sor="hesap silinecek. Bu işlem geri alınamaz. Devam edilsin mi?">@csrf<input type="hidden" name="ids"><button type="submit" class="admin-btn-danger" disabled>Seçilenleri sil</button></form>
    <a href="{{ route('admin.users.create') }}" class="admin-btn-primary">Yeni hesap</a>
</div>
<div class="admin-card adm-tablo">
    <table class="w-full admin-table">
        <thead><tr><th class="adm-sec"><input type="checkbox" data-hepsi=".bulk-user-id" aria-label="Tümünü seç"></th><th>Ad</th><th>Tür</th><th>Firma / ihale</th><th>Kayıt</th><th class="text-right">İşlem</th></tr></thead>
        <tbody>
            @forelse($users as $u)
                <tr>
                    <td class="adm-sec">@if($u->id !== auth()->id())<input type="checkbox" class="bulk-user-id" value="{{ $u->id }}" aria-label="{{ $u->name }} seç">@endif</td>
                    <td><a href="{{ route('admin.users.edit', $u) }}" class="adm-ad">{{ $u->name }}</a><span class="adm-alt">{{ $u->email }}@if($u->phone), {{ $u->phone }}@endif</span></td>
                    <td><span class="adm-rozet is-{{ ['admin' => 'mor', 'nakliyeci' => 'mavi'][$u->role] ?? 'gri' }}">{{ ['admin' => 'Yönetici', 'nakliyeci' => 'Nakliyeci', 'musteri' => 'Müşteri'][$u->role] ?? $u->role }}</span>@if($u->blocked_at) <span class="adm-rozet is-kirmizi">Engelli</span>@endif</td>
                    <td>@if($u->role === 'nakliyeci')@if($u->company)<a href="{{ route('admin.companies.edit', $u->company) }}" class="hover:underline">{{ $u->company->name }}</a>@unless($u->company->approved_at)<span class="adm-rozet is-sari ml-1">Onay bekliyor</span>@endunless @else<span class="adm-alt">Firma eklenmemiş</span>@endif @elseif($u->role === 'musteri'){{ $u->ihaleler_count ?? 0 }} ihale @endif</td>
                    <td class="whitespace-nowrap">{{ $u->created_at?->format('d.m.Y') }}</td>
                    <td class="adm-islem"><a href="{{ route('admin.users.edit', $u) }}">Düzenle</a>@if($u->id !== auth()->id())<form method="POST" action="{{ route('admin.users.destroy', $u) }}" onsubmit="return confirm('Bu hesap silinsin mi?');">@csrf @method('DELETE')<button type="submit">Sil</button></form>@endif</td>
                </tr>
            @empty
                <tr><td colspan="6" class="adm-bos">Bu filtreye uyan hesap yok.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@if($users->hasPages())<div class="mt-6">{{ $users->links() }}</div>@endif
@endsection
