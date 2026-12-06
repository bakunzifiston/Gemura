@extends('layouts.app')
@section('title', __('nav.notifications'))
@section('content')
    <div class="flex flex-wrap items-center justify-between gap-3"><h1 class="page-title">{{ __('nav.notifications') }} @if ($unread > 0)<span class="ml-1 rounded-full bg-brand-100 px-2 py-0.5 text-sm text-brand-800">{{ $unread }}</span>@endif</h1>
        <div class="flex gap-3 text-sm"><a class="text-brand-700 hover:underline" href="{{ route('notifications.index', $archived ? [] : ['show' => 'archived']) }}">{{ $archived ? __('community.inbox') : __('community.archived') }}</a>
            @if ($unread > 0)<form method="POST" action="{{ route('notifications.read-all') }}">@csrf<button class="btn btn-secondary btn-sm">{{ __('community.mark_all_read') }}</button></form>@endif</div></div>
    <ul class="mt-4 divide-y divide-slate-100 card">
        @forelse ($items as $n)
            <li class="flex flex-wrap items-start justify-between gap-3 p-4 {{ $n->status->value === 'unread' ? 'bg-brand-50/50' : '' }}">
                <div><p class="text-sm font-medium">{{ $n->title }} <span class="ml-1 text-xs font-normal text-slate-500">{{ __('community.types.'.$n->type->value) }}</span></p><p class="mt-0.5 text-sm">{{ $n->message }}</p><time class="text-xs text-slate-500">{{ $n->created_at->format('Y-m-d H:i') }}</time></div>
                <div class="flex gap-2 text-sm">
                    @if ($n->status->value === 'unread')<form method="POST" action="{{ route('notifications.read', $n->id) }}">@csrf<button class="btn btn-secondary btn-sm">{{ __('community.mark_read') }}</button></form>@endif
                    @if ($n->status->value !== 'archived')<form method="POST" action="{{ route('notifications.archive', $n->id) }}">@csrf<button class="btn btn-secondary btn-sm">{{ __('community.archive') }}</button></form>@endif
                </div></li>
        @empty<li class="p-6 text-sm text-slate-500">{{ __('community.none_notifications') }}</li>@endforelse
    </ul>
    <div class="mt-4">{{ $items->links() }}</div>
@endsection
