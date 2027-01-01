@extends('layouts.app')

@section('title', 'İletişim - NakliyePark')
@section('meta_description', 'NakliyePark telefon, WhatsApp ve e-posta bilgileri. İhale, firma üyeliği veya reklam için bize yazın, size dönelim.')

@section('content')
@php
    $yollar = array_filter([
        ($contact_phone ?? null) ? ['Telefon', $contact_phone, 'tel:'.preg_replace('/\s+/', '', $contact_phone)] : null,
        ($contact_whatsapp ?? null) ? ['WhatsApp', $contact_whatsapp, 'https://wa.me/'.preg_replace('/^(?:00)?(?:90)?0?/', '90', preg_replace('/\D/', '', $contact_whatsapp))] : null,
        ($contact_email ?? null) ? ['E-posta', $contact_email, 'mailto:'.$contact_email] : null,
    ]);
@endphp
<div class="np-contact">
    <section class="np-contact__side">
        <div class="lg:sticky lg:top-28">
            <h1 class="np-display np-rise">Bize yazın</h1>
            <p class="mt-4 text-lg text-emerald-100 max-w-md np-rise" style="--n:1">Sorunuz, şikâyetiniz ya da reklam talebiniz için formu doldurun. E-postayla yanıtlarız.</p>
            @if($yollar)
                <div class="mt-10 grid gap-3 max-w-md" data-stagger>
                    @foreach($yollar as [$ad, $deger, $url])<a href="{{ $url }}" @if($ad === 'WhatsApp') target="_blank" rel="noopener noreferrer" @endif class="rounded-2xl bg-white/10 hover:bg-white/20 transition-colors px-5 py-4"><span class="block text-emerald-200">{{ $ad }}</span><span class="block text-xl font-semibold tracking-tight break-all">{{ $deger }}</span></a>@endforeach
                </div>
            @endif
            @if($contact_address ?? null)<p class="mt-8 text-emerald-100 whitespace-pre-line max-w-md">{{ $contact_address }}</p>@endif
            @if($contact_hours ?? null)<p class="mt-4 text-emerald-100 whitespace-pre-line max-w-md">{{ $contact_hours }}</p>@endif
            @include('partials.art', ['name' => 'kamyon', 'class' => 'w-full max-w-lg mt-12 hidden lg:block'])
        </div>
    </section>
    <section class="np-contact__form">
        @if(session('success'))
            <div class="np-rise" role="status">@include('partials.art', ['name' => 'shield', 'class' => 'w-24'])<h2 class="np-h1 mt-6">Mesajınız bize ulaştı</h2><p class="np-lead mt-3">E-posta adresinize yanıt yazacağız.</p><a href="{{ route('home') }}" class="btn-primary min-h-[52px] px-7 mt-7">Ana sayfaya dön</a></div>
        @else
            <h2 class="np-h2">Mesajınız</h2>
            <form method="POST" action="{{ route('contact.store') }}" class="mt-6 space-y-5">
                @csrf
                <div class="absolute -left-[9999px] opacity-0 h-0 overflow-hidden" aria-hidden="true"><label for="contact_company_website">Web siteniz</label><input type="text" name="{{ \App\Services\SpamGuard::HONEYPOT_FIELD }}" id="contact_company_website" tabindex="-1" autocomplete="off"></div>
                <fieldset><legend class="font-medium mb-2.5">Konu nedir?</legend><div class="flex flex-wrap gap-2">@foreach(['İhale ve teklifler', 'Firma üyeliği', 'Reklam', 'Şikâyet', 'Diğer'] as $k)<label class="np-pick is-big"><input type="radio" name="subject" value="{{ $k }}" class="sr-only" @checked(old('subject', request('konu')) === $k)><span>{{ $k }}</span></label>@endforeach</div>@error('subject')<p class="np-err">{{ $message }}</p>@enderror</fieldset>
                <div class="grid sm:grid-cols-2 gap-5">
                    <div><label for="name" class="block font-medium mb-1.5">Ad soyad</label><input type="text" name="name" id="name" value="{{ old('name', auth()->user()?->name) }}" required autocomplete="name" class="input-touch min-h-[56px]">@error('name')<p class="np-err">{{ $message }}</p>@enderror</div>
                    <div><label for="email" class="block font-medium mb-1.5">E-posta</label><input type="email" name="email" id="email" value="{{ old('email', auth()->user()?->email) }}" required autocomplete="email" class="input-touch min-h-[56px]">@error('email')<p class="np-err">{{ $message }}</p>@enderror</div>
                </div>
                <div><label for="message" class="block font-medium mb-1.5">Mesaj</label><textarea name="message" id="message" rows="6" required maxlength="5000" class="input-touch">{{ old('message') }}</textarea>@error('message')<p class="np-err">{{ $message }}</p>@enderror</div>
                <label class="np-check"><input type="checkbox" name="kvkk_consent" value="1" @checked(old('kvkk_consent')) required><i aria-hidden="true"></i><span>Bilgilerimin <a href="{{ route('kvkk.aydinlatma') }}" target="_blank" rel="noopener noreferrer" class="underline underline-offset-4">aydınlatma metni</a> kapsamında işlenmesini kabul ediyorum.</span></label>
                @error('kvkk_consent')<p class="np-err">{{ $message }}</p>@enderror
                @if(config('services.turnstile.site_key'))<div class="cf-turnstile" data-sitekey="{{ config('services.turnstile.site_key') }}"></div>@endif
                <button type="submit" class="np-herobtn w-full sm:w-auto !m-0 !px-12">Mesajı gönder</button>
            </form>
        @endif
    </section>
</div>
@push('scripts')
@if(config('services.turnstile.site_key'))
<script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
@endif
@endpush
@endsection
