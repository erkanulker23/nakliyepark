@extends('layouts.admin')

@section('title', 'Teklifler')
@section('page_heading', 'Teklifler')

@section('content')
<form method="get" action="{{ route('admin.teklifler.index') }}" class="adm-ara">
    <select name="status" class="admin-input py-2 w-36 text-sm">
        <option value="">Tüm durumlar</option>
        <option value="pending" {{ ($filters['status'] ?? '') === 'pending' ? 'selected' : '' }}>Beklemede</option>
        <option value="accepted" {{ ($filters['status'] ?? '') === 'accepted' ? 'selected' : '' }}>Kabul</option>
        <option value="rejected" {{ ($filters['status'] ?? '') === 'rejected' ? 'selected' : '' }}>Red</option>
    </select>
    <select name="company_id" class="admin-input py-2 w-48 text-sm">
        <option value="">Tüm firmalar</option>
        @foreach($companies as $c)
            <option value="{{ $c->id }}" {{ ($filters['company_id'] ?? '') == $c->id ? 'selected' : '' }}>{{ $c->name }}</option>
        @endforeach
    </select>
    <input type="number" name="ihale_id" value="{{ $filters['ihale_id'] ?? '' }}" placeholder="İhale no" class="admin-input py-2 w-24 text-sm">
    <input type="date" aria-label="Başlangıç tarihi" name="date_from" value="{{ $filters['date_from'] ?? '' }}" class="admin-input py-2 text-sm">
    <input type="date" aria-label="Bitiş tarihi" name="date_to" value="{{ $filters['date_to'] ?? '' }}" class="admin-input py-2 text-sm">
    <button type="submit" class="admin-btn-secondary">Filtrele</button>
    @if(array_filter($filters ?? []))<a href="{{ route('admin.teklifler.index') }}" class="adm-temizle">Temizle</a>@endif
</form>
<div class="admin-card overflow-hidden">
    <table class="w-full admin-table">
        <thead>
            <tr>
                <th>İhale (güzergah)</th>
                <th>Firma</th>
                <th>Tutar</th>
                <th>Durum</th>
                <th>Tarih</th>
                <th class="text-right">İşlem</th>
            </tr>
        </thead>
        <tbody>
            @forelse($teklifler as $t)
                <tr>
                    <td>
                        <a href="{{ route('admin.ihaleler.show', $t->ihale) }}" class="text-indigo-600 hover:underline font-medium">{{ $t->ihale->from_location_text }} → {{ $t->ihale->to_location_text }}</a>
                        <br>
                        <a href="{{ route('ihaleler.show', $t->ihale) }}" target="_blank" rel="noopener" class="text-slate-500 hover:underline text-xs">İhale sayfasına git</a>
                    </td>
                    <td>{{ $t->company->name ?? '-' }}</td>
                    <td class="font-medium">{{ number_format($t->amount, 0, ',', '.') }} ₺</td>
                    <td>
                        <span class="adm-rozet is-{{ ['accepted' => 'yesil', 'rejected' => 'kirmizi'][$t->status] ?? 'sari' }}">{{ ['pending' => 'Beklemede', 'accepted' => 'Kabul edildi', 'rejected' => 'Reddedildi'][$t->status] ?? $t->status }}</span>
                    </td>
                    <td class="text-slate-500 text-sm">{{ $t->created_at->format('d.m.Y H:i') }}</td>
                    <td class="text-right">
                        <a href="{{ route('admin.ihaleler.show', $t->ihale) }}" class="text-slate-600 dark:text-slate-400 hover:underline text-sm">İhale</a>
                        <span class="text-slate-300 dark:text-slate-600 mx-1">|</span>
                        <a href="{{ route('admin.teklifler.edit', $t) }}" class="text-indigo-600 hover:underline text-sm font-medium">Düzenle</a>
                        <form method="POST" action="{{ route('admin.teklifler.destroy', $t) }}" class="inline ml-2" onsubmit="return confirm('Bu teklifi silmek istediğinize emin misiniz?');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="text-red-600 hover:underline text-sm font-medium">Sil</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="px-4 py-8 text-center text-slate-500">Teklif yok.</td></tr>
            @endforelse
        </tbody>
    </table>
    @if($teklifler->hasPages())
        <div class="px-4 py-3 border-t border-slate-200">{{ $teklifler->links() }}</div>
    @endif
</div>
@endsection
