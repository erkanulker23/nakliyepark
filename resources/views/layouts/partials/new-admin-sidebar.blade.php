<aside class="adm-sidebar" aria-label="Yönetim menüsü">
    <a href="{{ route('admin.dashboard') }}" class="adm-brand">nakliye<strong>park</strong> <span>Yönetim</span></a>
    <nav class="adm-nav">@include('layouts.partials.new-admin-menu-links')</nav>
    <div class="adm-foot">
        <a href="{{ route('admin.profile.edit') }}" class="adm-link{{ request()->routeIs('admin.profile.*') ? ' is-active' : '' }}"><span class="truncate">{{ auth()->user()->name }}</span></a>
        <form method="POST" action="{{ route('logout') }}">@csrf<button type="submit" class="adm-link">Çıkış yap</button></form>
    </div>
</aside>
