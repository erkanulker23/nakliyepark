@extends('layouts.nakliyeci')

@section('title', 'Deftere yaz')
@section('page_heading', 'Deftere yaz')
@section('page_subtitle', 'Yük veya boş dönüş ilanı ekleyin')

@section('content')
<div class="max-w-xl">
    <div class="admin-card p-6">
        <p class="text-sm text-slate-500 mb-6">Firmanızın boş dönüş veya yük ilanını paylaşın.</p>
        <form method="POST" action="{{ route('nakliyeci.ledger.store') }}" class="space-y-5">
            @csrf
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                @include('partials.yer-alani', ['on' => 'from_', 'seviye' => 1, 'baslik' => 'Nereden (il)', 'sinif' => ''])
                @include('partials.yer-alani', ['on' => 'to_', 'seviye' => 1, 'baslik' => 'Nereye (il)', 'sinif' => ''])
            </div>
            <div class="admin-form-group">
                <label class="admin-label">Açıklama</label>
                <textarea name="description" rows="6" class="admin-input min-h-[140px] resize-y" placeholder="Yük veya boş dönüşünüzü kısaca anlatın: nereden–nereye, tarih, hacim, yük tipi, araç tipi veya iletişim bilgisi gibi detayları yazabilirsiniz." maxlength="2000">{{ old('description') }}</textarea>
                @error('description')<p class="mt-1 text-sm text-red-500">{{ $message }}</p>@enderror
            </div>
            <div class="flex flex-wrap gap-3">
                <button type="submit" class="admin-btn-primary">Deftere yaz</button>
                <a href="{{ route('nakliyeci.ledger') }}" class="admin-btn-secondary">İptal</a>
            </div>
        </form>
    </div>
</div>
@endsection
