@extends('layouts.admin')

@section('title', 'Kontrol paneli')
@section('page_heading', 'Kontrol paneli')

@php
    $durum = ['pending' => 'Onay bekliyor', 'published' => 'Yayında', 'closed' => 'Kapandı', 'draft' => 'Beklemede', 'cancelled' => 'İptal', 'completed' => 'Tamamlandı'];
@endphp

@section('content')
@foreach($health as $issue)
    <div class="app-alert app-alert--error" role="alert"><span>{{ $issue }}</span></div>
@endforeach

<section class="admin-card p-5 sm:p-6 mb-6">
    <h2 class="text-lg font-semibold">{{ $todo->isEmpty() ? 'Onay bekleyen iş yok' : $todo->count().' iş kararınızı bekliyor' }}</h2>
    @if($todo->isNotEmpty())
        <div class="mt-3 np-rows">
            @foreach($todo->take(12) as $t)
                <a href="{{ $t['url'] }}" class="np-row flex items-center gap-4 py-3">
                    <span class="w-36 shrink-0 text-sm text-slate-500 dark:text-slate-400">{{ $t['type'] }}</span>
                    <span class="min-w-0 flex-1 truncate font-medium">{{ $t['title'] }}</span>
                    <span class="hidden sm:block text-sm text-slate-500 dark:text-slate-400">{{ $t['at']?->locale('tr')->diffForHumans() }}</span>
                    <span class="text-sm font-medium text-emerald-700 dark:text-emerald-300">İncele</span>
                </a>
            @endforeach
        </div>
        @if($todo->count() > 12)<p class="mt-3 text-sm text-slate-500">En eski 12 iş gösteriliyor. Kalanlar için soldaki menüdeki sayılara bakın.</p>@endif
    @endif
</section>

<div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
    @foreach($counts as [$label, $value, $url])
        <a href="{{ $url }}" class="admin-card np-lift block p-5">
            <span class="block text-3xl font-semibold tabular-nums tracking-tight">{{ number_format($value, 0, ',', '.') }}</span>
            <span class="block mt-1 text-sm text-slate-500 dark:text-slate-400">{{ $label }}</span>
        </a>
    @endforeach
</div>

<div class="grid lg:grid-cols-2 gap-6">
    <section class="admin-card p-5 sm:p-6">
        <div class="flex items-baseline justify-between"><h2 class="text-lg font-semibold">Son ihaleler</h2><a href="{{ route('admin.ihaleler.index') }}" class="text-sm font-medium text-emerald-700 dark:text-emerald-300 hover:underline">Tümü</a></div>
        <div class="mt-3 np-rows">
            @forelse($recentIhaleler as $i)
                <a href="{{ route('admin.ihaleler.show', $i) }}" class="np-row flex items-center justify-between gap-4 py-3">
                    <span class="min-w-0"><span class="block truncate font-medium">{{ $i->from_city }} → {{ $i->to_city }}</span><span class="text-sm text-slate-500 dark:text-slate-400">{{ $i->created_at->locale('tr')->diffForHumans() }}</span></span>
                    <span class="text-right text-sm shrink-0"><span class="block">{{ $durum[$i->status] ?? $i->status }}</span><span class="text-slate-500 dark:text-slate-400">{{ $i->teklifler_count }} teklif</span></span>
                </a>
            @empty
                <p class="py-4 text-slate-500 dark:text-slate-400">Henüz ihale açılmadı.</p>
            @endforelse
        </div>
    </section>
    <section class="admin-card p-5 sm:p-6">
        <div class="flex items-baseline justify-between"><h2 class="text-lg font-semibold">Yeni üyeler</h2><a href="{{ route('admin.users.index') }}" class="text-sm font-medium text-emerald-700 dark:text-emerald-300 hover:underline">Tümü</a></div>
        <div class="mt-3 np-rows">
            @foreach($recentUsers as $u)
                <a href="{{ route('admin.users.edit', $u) }}" class="np-row flex items-center justify-between gap-4 py-3">
                    <span class="min-w-0"><span class="block truncate font-medium">{{ $u->name }}</span><span class="block truncate text-sm text-slate-500 dark:text-slate-400">{{ $u->email }}</span></span>
                    <span class="text-sm shrink-0">{{ ['admin' => 'Yönetici', 'nakliyeci' => 'Nakliyeci', 'musteri' => 'Müşteri'][$u->role] ?? $u->role }}</span>
                </a>
            @endforeach
        </div>
    </section>
    <section class="admin-card p-5 sm:p-6 lg:col-span-2">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-lg font-semibold">Blog</h2>
                <p class="mt-1 text-slate-600 dark:text-slate-400">@if($nextPost)Sıradaki yazı: <a class="font-medium text-emerald-700 dark:text-emerald-300 hover:underline" href="{{ route('admin.blog.edit', $nextPost) }}">{{ $nextPost->title }}</a>, {{ $nextPost->published_at->locale('tr')->translatedFormat('j F l H:i') }}@else Zamanlanmış yazı yok. Bu haftanın yazısını ekleyin. @endif</p>
            </div>
            <a href="{{ route('admin.blog.create') }}" class="admin-btn-primary">Yeni yazı</a>
        </div>
        @if($topPosts->isNotEmpty())
            <h3 class="mt-6 text-sm text-slate-500 dark:text-slate-400">En çok okunanlar</h3>
            <div class="mt-2 np-rows">@foreach($topPosts as $b)<a href="{{ route('admin.blog.edit', $b) }}" class="np-row flex justify-between gap-4 py-2.5"><span class="truncate">{{ $b->title }}</span><span class="shrink-0 text-sm tabular-nums text-slate-500 dark:text-slate-400">{{ number_format($b->view_count, 0, ',', '.') }}</span></a>@endforeach</div>
        @endif
    </section>
</div>
@endsection
