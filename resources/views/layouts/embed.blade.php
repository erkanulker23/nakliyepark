<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="robots" content="noindex, follow">
    <title>@yield('title', 'Hesaplama aracı') - NakliyePark</title>
    @include('layouts.partials.icons')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <script>(function(){var s=localStorage.getItem('site-theme');if(s==='dark')document.documentElement.classList.add('dark');else if(s==='light')document.documentElement.classList.remove('dark');else document.documentElement.classList.remove('dark');})();</script>
    @stack('styles')
</head>
<body class="min-h-screen bg-zinc-50 dark:bg-zinc-900 text-zinc-900 dark:text-zinc-100 font-sans antialiased p-4 sm:p-6">
    @yield('content')
    @stack('scripts')
</body>
</html>
