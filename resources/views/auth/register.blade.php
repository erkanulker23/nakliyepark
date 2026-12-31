@extends('layouts.guest')

@section('title', 'Hesap Oluştur - NakliyePark')
@section('meta_description', 'NakliyePark hesabı oluşturun. Müşteri olarak ihale açın veya nakliye firması olarak teklif verin. Ücretsiz kayıt.')

@section('full')
@php
    $rol = old('role', request('role', 'musteri'));
    $rol = in_array($rol, ['musteri', 'nakliyeci'], true) ? $rol : 'musteri';
    $ad = old('name', trim(old('first_name', '').' '.old('last_name', '')));
@endphp
<main class="np-reg" data-rol="{{ $rol }}">
    <aside class="np-reg__side">
        <a href="{{ url('/') }}" class="text-2xl tracking-tight inline-flex min-h-[44px] items-center">nakliye<strong class="font-bold text-emerald-300">park</strong></a>
        <div class="np-reg__swap my-auto">
            @foreach(['musteri' => ['home', 'Taşınacaksanız', ['Tüm tekliflerinizi tek yerde görürsünüz', 'Firmayla buradan mesajlaşırsınız', 'Taşınma bitince firmayı puanlarsınız']], 'nakliyeci' => ['kamyon', 'Nakliyeciyseniz', ['Açık ihalelere fiyat verirsiniz', 'Boş dönüşlerinizi deftere yazarsınız', 'Firma sayfanız sitede yayınlanır']]] as $k => [$art, $baslik, $maddeler])
                <div data-for="{{ $k }}">
                    @include('partials.art', ['name' => $art, 'class' => $k === 'nakliyeci' ? 'w-full max-w-md -ml-3' : 'w-32'])
                    <p class="np-display !text-[2.5rem] xl:!text-[3.25rem] mt-6">{{ $baslik }}</p>
                    <ul class="mt-6 space-y-3 text-lg text-emerald-100">@foreach($maddeler as $m)<li class="flex gap-3"><svg class="w-6 h-6 shrink-0 text-kraft-400" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>{{ $m }}</li>@endforeach</ul>
                </div>
            @endforeach
        </div>
    </aside>
    <div class="np-reg__form">
        <a href="{{ url('/') }}" class="lg:hidden text-2xl tracking-tight inline-flex min-h-[44px] items-center mb-6">nakliye<strong class="font-bold text-emerald-600 dark:text-emerald-300">park</strong></a>
        <h1 class="np-h1 !text-[2.25rem] sm:!text-[2.75rem]">Hesabınızı açın</h1>
        <p class="mt-2 text-lg text-zinc-600 dark:text-zinc-400">Ücretsiz. Zaten üyeyseniz <a href="{{ route('login') }}" class="font-medium text-emerald-700 dark:text-emerald-300 underline underline-offset-4">giriş yapın</a>.</p>

        <form method="POST" action="{{ route('register') }}" id="register-form" class="mt-8 space-y-5">
            @csrf
            <div class="absolute -left-[9999px] opacity-0 h-0 overflow-hidden" aria-hidden="true">
                <label for="register_company_website">Web siteniz</label>
                <input type="text" name="{{ \App\Services\SpamGuard::HONEYPOT_FIELD }}" id="register_company_website" tabindex="-1" autocomplete="off">
            </div>
            <fieldset>
                <legend class="font-medium mb-2.5">Hangisi sizsiniz?</legend>
                <div class="grid grid-cols-2 gap-3">
                    <label class="np-choice !min-h-[7.5rem] !flex-col !items-start"><input type="radio" name="role" value="musteri" @checked($rol === 'musteri')>@include('partials.art', ['name' => 'home', 'class' => 'w-10'])<span>Taşınacağım</span></label>
                    <label class="np-choice !min-h-[7.5rem] !flex-col !items-start"><input type="radio" name="role" value="nakliyeci" @checked($rol === 'nakliyeci')>@include('partials.art', ['name' => 'truck', 'class' => 'w-10'])<span>Nakliyeciyim</span></label>
                </div>
            </fieldset>
            <div class="np-fold" data-for="nakliyeci"><div>
                <label for="company_name" class="block font-medium mb-1.5">Firma adı</label>
                <input id="company_name" type="text" name="company_name" value="{{ old('company_name') }}" autocomplete="organization" class="input-touch" placeholder="Tabelanızda yazan ad">
                @error('company_name')<p class="np-err">{{ $message }}</p>@enderror
            </div></div>
            <div>
                <label for="name" class="block font-medium mb-1.5">Ad soyad</label>
                <input id="name" type="text" name="name" value="{{ $ad }}" required autocomplete="name" class="input-touch">
                @error('name')<p class="np-err">{{ $message }}</p>@enderror
            </div>
            <div class="grid sm:grid-cols-2 gap-5">
                <div>
                    <label for="email" class="block font-medium mb-1.5">E-posta</label>
                    <input id="email" type="email" name="email" value="{{ old('email') }}" required inputmode="email" autocomplete="email" class="input-touch" placeholder="ornek@eposta.com">
                    @error('email')<p class="np-err">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="phone" class="block font-medium mb-1.5">Cep telefonu (isteğe bağlı)</label>
                    <input id="phone" type="tel" name="phone" value="{{ old('phone') }}" inputmode="tel" autocomplete="tel" class="input-touch" placeholder="0532 111 22 33">
                    @error('phone')<p class="np-err">{{ $message }}</p>@enderror
                </div>
            </div>
            <div>
                <label for="password" class="block font-medium mb-1.5">Şifre</label>
                <div class="relative">
                    <input id="password" type="password" name="password" required autocomplete="new-password" aria-describedby="sifre-kural" class="input-touch !pr-24">
                    <button type="button" id="sifre-goster" class="absolute right-1.5 top-1/2 -translate-y-1/2 min-h-[44px] px-3.5 rounded-lg font-medium text-emerald-700 dark:text-emerald-300" aria-pressed="false">Göster</button>
                </div>
                <ul id="sifre-kural" class="np-rules mt-3">
                    <li data-kural="uzun">En az 8 karakter</li><li data-kural="harf">Bir harf</li><li data-kural="rakam">Bir rakam</li>
                </ul>
                @error('password')<p class="np-err">{{ $message }}</p>@enderror
            </div>
            @if(config('services.turnstile.site_key'))
                <div class="cf-turnstile" data-sitekey="{{ config('services.turnstile.site_key') }}"></div>
            @endif
            <button type="submit" class="np-herobtn w-full !mt-7">Hesabımı aç</button>
            <p class="text-sm text-zinc-600 dark:text-zinc-400">E-postanıza bir doğrulama bağlantısı göndereceğiz. Bilgilerinizi nasıl kullandığımız <a href="{{ route('kvkk.aydinlatma') }}" target="_blank" rel="noopener" class="underline underline-offset-4">aydınlatma metninde</a>.</p>
        </form>
    </div>
</main>

@push('scripts')
@if(config('services.turnstile.site_key'))
<script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
@endif
<script>
(function() {
    const root = document.querySelector('.np-reg');
    const firma = document.getElementById('company_name');
    const sifre = document.getElementById('password');
    const goster = document.getElementById('sifre-goster');
    const rolSec = () => {
        const rol = root.querySelector('input[name="role"]:checked').value;
        root.dataset.rol = rol;
        firma.required = rol === 'nakliyeci';
        firma.disabled = rol !== 'nakliyeci';
    };
    root.querySelectorAll('input[name="role"]').forEach((r) => r.addEventListener('change', rolSec));
    rolSec();
    goster.addEventListener('click', () => {
        const acik = sifre.type === 'password';
        sifre.type = acik ? 'text' : 'password';
        goster.textContent = acik ? 'Gizle' : 'Göster';
        goster.setAttribute('aria-pressed', acik);
    });
    const kurallar = { uzun: (v) => v.length >= 8, harf: (v) => /\p{L}/u.test(v), rakam: (v) => /\d/.test(v) };
    sifre.addEventListener('input', () => Object.entries(kurallar).forEach(([k, f]) => document.querySelector('[data-kural="' + k + '"]').classList.toggle('is-ok', f(sifre.value))));
})();
</script>
@endpush
@endsection
