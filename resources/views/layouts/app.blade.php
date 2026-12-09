@php
    $user = auth()->user();
    $context = app(\App\Authorization\ActiveAccountContext::class);
    $activeAccount = $context->accountId() ? \App\Models\Account::query()->find($context->accountId(), ['id', 'name']) : null;
    $groups = $user ? app(\App\Crud\Navigation::class)->for($user) : [];
    $supportUntil = session(\App\Http\Middleware\EnsureActiveAccount::SUPPORT_EXPIRES_KEY);
    $unread = $user ? \App\Models\Notification::query()->where('status', 'unread')->count() : 0;
    $initials = $user ? mb_strtoupper(mb_substr((string) $user->first_name, 0, 1).mb_substr((string) $user->last_name, 0, 1)) : '';
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#024bad">
    <link rel="icon" type="image/png" sizes="64x64" href="{{ asset('images/favicon-64.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/apple-touch-icon.png') }}">
    <title>@yield('title', __('auth_ui.app_name')) · {{ __('auth_ui.app_name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-full"
      x-data="{ open: false, collapsed: JSON.parse(localStorage.getItem('gm.collapsed') ?? 'false') }"
      x-init="$watch('collapsed', v => localStorage.setItem('gm.collapsed', JSON.stringify(v)))"
      @keydown.escape.window="open = false">
    <a href="#main" class="sr-only focus:not-sr-only focus:absolute focus:left-2 focus:top-2 focus:z-50 focus:rounded-lg focus:bg-white focus:px-3 focus:py-2 focus:shadow-pop">{{ __('crud.skip_to_content') }}</a>

    <div class="flex min-h-screen">
        <div x-show="open" x-cloak x-transition.opacity class="fixed inset-0 z-30 bg-slate-900/50 lg:hidden" @click="open = false" aria-hidden="true"></div>

        {{-- Sidebar --}}
        <aside class="fixed inset-y-0 left-0 z-40 flex w-72 -translate-x-full flex-col bg-sidebar transition-all duration-200 lg:sticky lg:top-0 lg:h-screen lg:translate-x-0"
               :class="{ 'translate-x-0': open, 'lg:w-[4.75rem]': collapsed, 'lg:w-64': ! collapsed }" aria-label="{{ __('crud.navigation') }}">
            <div class="flex h-16 shrink-0 items-center gap-3 bg-white px-4 lg:border-r lg:border-slate-200">
                <a href="{{ route('home') }}" class="flex min-w-0 items-center rounded-lg" aria-label="{{ __('auth_ui.app_name') }}">
                    <x-ui.logo class="h-10 w-auto" x-bind:class="{ 'lg:hidden': collapsed }" />
                    <x-ui.logo variant="mark" class="hidden size-9" x-bind:class="{ 'lg:block': collapsed }" />
                </a>
                <button type="button" class="ml-auto rounded-lg p-1.5 text-slate-500 hover:bg-slate-100 hover:text-slate-900 lg:hidden" @click="open = false" aria-label="{{ __('crud.close') }}"><x-ui.icon name="x" class="size-5" /></button>
            </div>

            <nav class="flex-1 overflow-y-auto px-3 pb-4 pt-4" aria-label="{{ __('crud.navigation') }}">
                @foreach ($groups as $group)
                    <p class="nav-group" :class="{ 'lg:hidden': collapsed }">{{ __($group['label']) }}</p>
                    @unless ($loop->first)<div class="mx-3 my-3 hidden border-t border-white/15" :class="{ 'lg:block': collapsed }" aria-hidden="true"></div>@endunless
                    <ul class="space-y-0.5">
                        @foreach ($group['items'] as $item)
                            <li>
                                <a href="{{ $item['url'] }}" @if ($item['active']) aria-current="page" @endif title="{{ __($item['label']) }}"
                                   class="nav-item group {{ $item['active'] ? 'nav-item-active' : '' }}" :class="{ 'lg:justify-center lg:px-0': collapsed }">
                                    <x-ui.icon :name="$item['icon']" class="size-5 shrink-0 text-white" />
                                    <span class="truncate" :class="{ 'lg:sr-only': collapsed }">{{ __($item['label']) }}</span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                @endforeach
            </nav>

            <div class="hidden shrink-0 border-t border-white/15 p-3 lg:block">
                <button type="button" class="nav-item w-full" :class="{ 'lg:justify-center lg:px-0': collapsed }" @click="collapsed = !collapsed"
                        aria-label="{{ __('crud.collapse_menu') }}" :aria-label="collapsed ? '{{ __('crud.expand_menu') }}' : '{{ __('crud.collapse_menu') }}'" aria-expanded="true" :aria-expanded="(!collapsed).toString()">
                    <span class="size-5 shrink-0 text-white"><span x-show="! collapsed"><x-ui.icon name="chevrons-left" class="size-5" /></span><span x-show="collapsed" x-cloak><x-ui.icon name="chevrons-right" class="size-5" /></span></span>
                    <span :class="{ 'lg:sr-only': collapsed }">{{ __('crud.collapse_menu') }}</span>
                </button>
            </div>
        </aside>

        <div class="flex min-w-0 flex-1 flex-col">
            {{-- Top bar --}}
            <header class="sticky top-0 z-20 flex h-16 items-center gap-3 border-b border-slate-200 bg-white/90 px-4 backdrop-blur sm:px-6 lg:px-8">
                <button type="button" class="btn btn-ghost -ml-2 px-2 lg:hidden" @click="open = true" aria-label="{{ __('crud.open_menu') }}"><x-ui.icon name="menu" class="size-5" /></button>

                <div class="min-w-0 flex-1">
                    @if ($activeAccount)
                        <a href="{{ route('account.select') }}" class="inline-flex max-w-full items-center gap-2 rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-sm shadow-sm hover:bg-slate-50" title="{{ __('crud.choose_account') }}">
                            <x-ui.icon name="building" class="size-4 shrink-0 text-slate-400" />
                            <span class="truncate font-medium text-slate-800">{{ $activeAccount->name }}</span>
                            <x-ui.icon name="chevron-down" class="size-4 shrink-0 text-slate-400" />
                        </a>
                    @elseif ($user)
                        <a href="{{ route('account.select') }}" class="btn btn-secondary btn-sm"><x-ui.icon name="building" class="size-4" />{{ __('crud.choose_account') }}</a>
                    @endif
                </div>

                <nav class="hidden items-center rounded-lg border border-slate-200 bg-white p-0.5 text-xs font-semibold sm:flex" aria-label="{{ __('auth_ui.language') }}">
                    @foreach (['en' => 'EN', 'rw' => 'RW'] as $code => $text)
                        <a href="{{ route('locale', $code) }}" hreflang="{{ $code }}" @if (app()->getLocale() === $code) aria-current="true" @endif
                           class="rounded-md px-2.5 py-1 {{ app()->getLocale() === $code ? 'bg-brand-700 text-white' : 'text-slate-500 hover:text-slate-900' }}">{{ $text }}</a>
                    @endforeach
                </nav>

                @if ($user)
                    <a href="{{ route('notifications.index') }}" class="btn btn-ghost relative px-2" aria-label="{{ __('nav.notifications') }}@if ($unread > 0) ({{ $unread }})@endif">
                        <x-ui.icon name="bell" class="size-5" />
                        @if ($unread > 0)<span class="absolute right-0.5 top-0.5 flex min-w-4 items-center justify-center rounded-full bg-red-600 px-1 text-[10px] font-semibold leading-4 text-white">{{ $unread > 99 ? '99+' : $unread }}</span>@endif
                    </a>

                    <div class="relative" x-data="{ menu: false }" @keydown.escape="menu = false" @click.outside="menu = false">
                        <button type="button" class="flex items-center gap-2 rounded-lg p-1 pr-2 hover:bg-slate-100" @click="menu = ! menu" aria-haspopup="true" aria-expanded="false" :aria-expanded="menu.toString()" aria-label="{{ __('layout.user_menu') }}">
                            <span class="flex size-8 items-center justify-center rounded-full bg-brand-100 text-xs font-semibold text-brand-800">{{ $initials }}</span>
                            <span class="hidden max-w-32 truncate text-sm font-medium text-slate-700 md:inline">{{ $user->first_name }}</span>
                            <x-ui.icon name="chevron-down" class="hidden size-4 text-slate-400 md:block" />
                        </button>
                        <div x-show="menu" x-cloak x-transition class="menu" role="menu">
                            <div class="border-b border-slate-100 px-4 py-3"><p class="truncate text-sm font-semibold text-slate-900">{{ $user->first_name }} {{ $user->last_name }}</p><p class="truncate text-xs text-slate-500">{{ $user->email ?? $user->phone }}</p></div>
                            <a href="{{ route('profile.edit') }}" class="menu-item" role="menuitem"><x-ui.icon name="users" class="size-4 text-slate-400" />{{ __('profile.menu') }}</a>
                            <a href="{{ route('account.select') }}" class="menu-item" role="menuitem"><x-ui.icon name="building" class="size-4 text-slate-400" />{{ __('crud.choose_account') }}</a>
                            @if (app(\App\Services\Admin\RoleRequestService::class)->canRequest($user))<a href="{{ route('account.role-request') }}" class="menu-item" role="menuitem"><x-ui.icon name="users" class="size-4 text-slate-400" />{{ __('admin.role_request.menu') }}</a>@endif
                            <a href="{{ route('rewards.index') }}" class="menu-item" role="menuitem"><x-ui.icon name="star" class="size-4 text-slate-400" />{{ __('nav.rewards') }}</a>
                            <div class="flex items-center gap-3 px-4 py-2 text-sm text-slate-700 sm:hidden"><x-ui.icon name="globe" class="size-4 text-slate-400" /><a href="{{ route('locale', 'en') }}" class="{{ app()->getLocale() === 'en' ? 'font-semibold' : '' }}">EN</a><a href="{{ route('locale', 'rw') }}" class="{{ app()->getLocale() === 'rw' ? 'font-semibold' : '' }}">RW</a></div>
                            <form method="POST" action="{{ route('logout') }}" class="border-t border-slate-100">@csrf
                                <button type="submit" class="menu-item text-red-700 hover:text-red-800" role="menuitem"><x-ui.icon name="logout" class="size-4" />{{ __('auth_ui.home.logout') }}</button>
                            </form>
                        </div>
                    </div>
                @endif
            </header>

            @if ($context->isSupport())
                <div role="alert" class="flex items-center gap-2 bg-amber-100 px-4 py-2 text-sm text-amber-900 sm:px-6 lg:px-8"><x-ui.icon name="alert" class="size-4 shrink-0" />{{ __('crud.support_banner', ['time' => $supportUntil ? \Carbon\Carbon::createFromTimestamp($supportUntil)->format('H:i') : '—']) }}</div>
            @endif

            <main id="main" class="page flex-1" tabindex="-1">
                <x-ui.toast />
                @yield('content')
            </main>

            <footer class="border-t border-slate-200 px-4 py-4 text-center text-xs text-slate-400 sm:px-6 lg:px-8">{{ __('auth_ui.app_name') }} · {{ now()->year }}</footer>
        </div>
    </div>
</body>
</html>
