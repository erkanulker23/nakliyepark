{{-- Üyelik rozeti: her pakette ayrı biçim, renk ve simge --}}
@php $d = $firma->paketDuzeyi(); @endphp
<span class="np-seal np-seal--{{ $d }} {{ $class ?? '' }}"><svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">@switch($d)
@case('kurumsal')<path d="M3 7.5 7.6 11 12 4l4.4 7L21 7.5 19.3 18H4.7zM4.7 19.5h14.6V21H4.7z"/>@break
@case('profesyonel')<path d="m12 2 2.9 6.3 6.9.8-5.1 4.7 1.4 6.8L12 17.2l-6.1 3.4 1.4-6.8L2.2 9.1l6.9-.8z"/>@break
@default<path fill-rule="evenodd" d="M12 2a10 10 0 1 0 0 20 10 10 0 0 0 0-20Zm5 7.7-6 6.6-4-3.8 1.4-1.5 2.5 2.4 4.6-5.1z"/>
@endswitch</svg>{{ $firma->paketAdi() }}</span>
