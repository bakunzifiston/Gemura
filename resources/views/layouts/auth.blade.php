<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') · {{ __('auth_ui.app_name') }}</title>
    <meta name="theme-color" content="#024bad">
    <link rel="icon" type="image/png" sizes="64x64" href="{{ asset('images/favicon-64.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/apple-touch-icon.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-full bg-white">
    <div class="grid min-h-screen lg:grid-cols-[5fr_6fr]">
        {{-- Brand panel (desktop) --}}
        <aside class="relative hidden overflow-hidden bg-gradient-to-br from-brand-700 via-brand-800 to-brand-900 p-12 text-white lg:flex lg:flex-col lg:justify-between" aria-label="{{ __('auth_ui.app_name') }}">
            <img src="{{ asset('images/gemura-mark.png') }}" alt="" aria-hidden="true" class="pointer-events-none absolute -bottom-24 -right-24 size-[28rem] -rotate-12 opacity-10 brightness-0 invert">
            <a href="{{ route('home') }}" class="relative inline-flex w-fit rounded-2xl bg-white px-5 py-3 shadow-pop" aria-label="{{ __('auth_ui.app_name') }}"><x-ui.logo class="h-12 w-auto" /></a>
            <div class="relative max-w-md">
                <h2 class="text-4xl font-semibold leading-tight tracking-tight">{{ __('auth_ui.brand.headline') }}</h2>
                <p class="mt-4 text-lg text-brand-100">{{ __('auth_ui.brand.sub') }}</p>
                <ul class="mt-8 space-y-4">
                    @foreach (['p1', 'p2', 'p3'] as $point)
                        <li class="flex items-start gap-3 text-brand-50"><span class="mt-0.5 flex size-6 shrink-0 items-center justify-center rounded-full bg-brand-400/25 text-brand-300"><x-ui.icon name="check" class="size-4" /></span>{{ __('auth_ui.brand.'.$point) }}</li>
                    @endforeach
                </ul>
            </div>
            <p class="relative text-sm text-brand-200">© {{ now()->year }} {{ __('auth_ui.brand.copy') }}</p>
        </aside>

        {{-- Form column --}}
        <div class="flex min-h-screen flex-col bg-slate-50 bg-[radial-gradient(circle_at_top_right,var(--color-brand-100),transparent_45%),radial-gradient(circle_at_bottom_left,var(--color-brand-50),transparent_45%)]">
            <header class="flex items-center justify-between px-6 py-5 sm:px-10">
                <a href="{{ route('home') }}" class="lg:invisible" aria-label="{{ __('auth_ui.app_name') }}"><x-ui.logo class="h-10 w-auto" /></a>
                <nav class="flex items-center gap-3 rounded-full border border-slate-200 bg-white/80 px-4 py-1.5 text-sm text-slate-500 shadow-sm backdrop-blur" aria-label="{{ __('auth_ui.language') }}">
                    <x-ui.icon name="globe" class="size-4" />
                    <a href="{{ route('locale', 'en') }}" hreflang="en" class="{{ app()->getLocale() === 'en' ? 'font-semibold text-slate-900' : 'hover:text-slate-900' }}">English</a>
                    <a href="{{ route('locale', 'rw') }}" hreflang="rw" class="{{ app()->getLocale() === 'rw' ? 'font-semibold text-slate-900' : 'hover:text-slate-900' }}">Kinyarwanda</a>
                </nav>
            </header>

            <main class="mx-auto flex w-full max-w-lg flex-1 flex-col justify-center px-4 pb-10 sm:px-6">
                @if (session('status'))
                    <div role="status" class="alert alert-success mb-6"><x-ui.icon name="check" class="mt-0.5 size-5 shrink-0" /><span>{{ session('status') }}</span></div>
                @endif
                <div class="rounded-2xl border border-slate-200/80 bg-white p-7 shadow-pop sm:p-10">
                    @yield('content')
                </div>
                <p class="mt-6 flex items-center justify-center gap-2 text-xs text-slate-400"><x-ui.icon name="lock" class="size-3.5" />{{ __('auth_ui.login.secure') }}</p>
            </main>

            <footer class="px-6 py-5 text-center text-xs text-slate-400 lg:hidden">© {{ now()->year }} {{ __('auth_ui.brand.copy') }}</footer>
        </div>
    </div>
</body>
</html>
