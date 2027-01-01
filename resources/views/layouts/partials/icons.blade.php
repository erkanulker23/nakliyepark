{{-- Sekme ve telefon simgeleri --}}
@if(!empty($site_favicon_url ?? null))
<link rel="icon" href="{{ $site_favicon_url }}">
@else
<link rel="icon" href="{{ asset('favicon.ico') }}" sizes="48x48">
<link rel="icon" href="{{ asset('icons/favicon.svg') }}" type="image/svg+xml">
@endif
<link rel="apple-touch-icon" href="{{ asset('icons/apple-touch-icon.png') }}">
