@extends('layouts.app')

@section('title', $metaTitle ?? 'Firma Sorgula - NakliyePark')
@section('meta_description', $metaDescription ?? 'Nakliye firmasının telefon numarasına veya e-postasına göre onaylı olup olmadığını sorgulayın.')

@section('content')
<section class="bg-emerald-950 text-white overflow-hidden">
    <div class="np-wide py-14 sm:py-20 grid lg:grid-cols-[minmax(0,1fr)_auto] gap-10 items-center">
        <div class="max-w-3xl">
            <h1 class="np-display np-rise">Sizi arayan firma kayıtlı mı?</h1>
            <p class="mt-4 text-lg text-emerald-100 max-w-xl np-rise" style="--n:1">Telefon numarasını ya da e-postasını yazın. Bizde onaylıysa firma sayfası açılır.</p>
            <form action="{{ route('tools.company-lookup') }}" method="get" class="mt-8 rounded-3xl bg-white p-2 flex flex-col sm:flex-row gap-2 np-rise" style="--n:2" role="search">
                <label for="phone" class="sr-only">Telefon veya e-posta</label>
                <input type="text" id="phone" name="phone" value="{{ $searchPhone }}" required autocomplete="off" maxlength="120" placeholder="0532 123 45 67" class="flex-1 min-w-0 min-h-[64px] px-5 rounded-2xl bg-transparent text-zinc-900 placeholder-zinc-500 text-xl font-semibold focus:outline-none focus:bg-emerald-50">
                <button type="submit" class="np-herobtn !m-0">Sorgula</button>
            </form>
        </div>
        <div class="np-scan hidden lg:block" aria-hidden="true">@include('partials.art', ['name' => 'shield', 'class' => 'w-64'])</div>
    </div>
</section>
<div class="np-wide py-14 sm:py-20">
    @if($searchPhone !== '')
        @if($companies->isEmpty())
            <div class="rounded-[2rem] bg-kraft-100 dark:bg-zinc-900 p-7 sm:p-12 np-rise">
                <h2 class="np-h1">Bu bilgiyle kayıtlı firma yok</h2>
                <p class="np-lead mt-4 max-w-2xl !text-zinc-700 dark:!text-zinc-300">Numarayı kontrol edip yeniden deneyin. Yine çıkmıyorsa firma bizde onaylı değil demektir; kapora göndermeden önce vergi levhasını ve yazılı sözleşmeyi isteyin.</p>
                <div class="mt-7 flex flex-wrap gap-3"><a href="{{ route('firmalar.index') }}" class="btn-primary min-h-[52px] px-7">Onaylı firmaları gör</a><a href="{{ route('ihale.create') }}" class="btn-secondary min-h-[52px] px-7">İhale başlat</a></div>
            </div>
        @else
            <h2 class="np-h1">{{ $companies->count() === 1 ? 'Evet, bu firma onaylı' : $companies->count().' onaylı firma bulundu' }}</h2>
            <div class="mt-8 grid gap-5" data-stagger>
                @foreach($companies as $company)
                    @php $dogru = array_filter(['Telefonu doğrulandı' => $company->isPhoneVerified(), 'E-postası doğrulandı' => $company->isEmailVerified(), 'Resmi firma bilgisi doğrulandı' => $company->isOfficialCompanyVerified()]); @endphp
                    <article class="rounded-[2rem] {{ $company->hasPackage() ? 'np-hat np-hat--'.$company->paketDuzeyi() : 'border border-zinc-200 dark:border-zinc-800' }} bg-white dark:bg-zinc-900 p-6 sm:p-8 flex flex-wrap items-center gap-6">
                        @include('firmalar.partials.logo', ['firma' => $company, 'boy' => 'w-24 h-24 text-4xl', 'renk' => $company->hasPackage() ? 'np-dolgu--'.$company->paketDuzeyi() : 'bg-emerald-600 text-white'])
                        <div class="flex-1 min-w-[15rem]">
                            <h3 class="text-2xl font-semibold tracking-[-0.025em]">{{ $company->name }}</h3>
                            <p class="text-zinc-600 dark:text-zinc-400">{{ implode(', ', array_filter([$company->city, $company->district])) ?: 'Türkiye geneli' }}, {{ $company->approved_at->locale('tr')->translatedFormat('F Y') }} tarihinde onaylandı</p>
                            <p class="mt-3 flex flex-wrap gap-2">@if($company->hasPackage())@include('firmalar.partials.gold-seal', ['firma' => $company])@endif @foreach($dogru as $ad => $x)<span class="np-chip text-sm">✓ {{ $ad }}</span>@endforeach</p>
                        </div>
                        <a href="{{ route('firmalar.show', $company) }}" class="btn-primary min-h-[56px] px-7 text-base">Firma sayfasını aç</a>
                    </article>
                @endforeach
            </div>
        @endif
    @endif
    <section class="{{ $searchPhone !== '' ? 'mt-16' : '' }}">
        <h2 class="np-h2">Anlaşmadan önce bakın</h2>
        <div class="mt-7 grid md:grid-cols-3 gap-4" data-stagger>
            @foreach([['sozlesme', 'Yazılı sözleşme isteyin', 'Tarih, fiyat ve taşınacaklar yazılı olsun.'], ['odeme', 'Önden tam ödeme yapmayın', 'Kalan tutarı eşya teslim edilince ödeyin.'], ['shield', 'Sigortayı sorun', 'Kırılan eşyayı kimin karşılayacağı belli olsun.']] as [$art, $b, $m])
                <div class="np-tool !flex-col !items-start !p-7">@include('partials.art', ['name' => $art, 'class' => 'np-plate w-18'])<h3 class="text-xl font-semibold tracking-tight">{{ $b }}</h3><p class="text-zinc-600 dark:text-zinc-400 -mt-3">{{ $m }}</p></div>
            @endforeach
        </div>
    </section>
    @if(!empty($toolContent))@include('tools.partials.extras', ['baslik' => 'Firma sorgulama nasıl kullanılır?', 'varsayilan' => ''])@endif
</div>
@endsection
