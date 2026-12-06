<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') · {{ __('auth_ui.app_name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-full bg-gradient-to-br from-slate-50 via-white to-brand-50">
    <div class="flex min-h-screen flex-col items-center justify-center px-4 py-10">
        <a href="{{ route('home') }}" class="mb-8 flex items-center gap-3" aria-label="{{ __('auth_ui.app_name') }}">
            <span class="flex size-11 items-center justify-center rounded-2xl bg-brand-600 text-white shadow-card"><x-ui.icon name="drop" class="size-6" /></span>
            <span class="text-2xl font-semibold tracking-tight text-slate-900">{{ __('auth_ui.app_name') }}</span>
        </a>
        <main class="card w-full max-w-md p-8 shadow-pop">
            @if (session('status'))
                <div role="status" class="alert alert-success mb-4"><x-ui.icon name="check" class="mt-0.5 size-5 shrink-0" /><span>{{ session('status') }}</span></div>
            @endif
            @yield('content')
        </main>
        <nav class="mt-6 flex items-center gap-3 text-sm text-slate-500" aria-label="{{ __('auth_ui.language') }}">
            <x-ui.icon name="globe" class="size-4" />
            <a href="{{ route('locale', 'en') }}" hreflang="en" class="{{ app()->getLocale() === 'en' ? 'font-semibold text-slate-900' : 'hover:text-slate-900' }}">English</a>
            <a href="{{ route('locale', 'rw') }}" hreflang="rw" class="{{ app()->getLocale() === 'rw' ? 'font-semibold text-slate-900' : 'hover:text-slate-900' }}">Kinyarwanda</a>
        </nav>
    </div>
</body>
</html>
