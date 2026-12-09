@extends('layouts.app')
@section('title', __('admin.audit'))
@section('content')
    <x-ui.page-header :title="__('admin.audit')" />
    <form method="GET" class="card mb-4 flex flex-wrap items-end gap-3 p-4" role="search">
        <div><label for="action" class="label text-xs text-slate-500">{{ __('admin.action') }}</label><input id="action" name="action" maxlength="100" value="{{ $filters['action'] ?? '' }}" class="input input-sm w-44"></div>
        <div><label for="entity_type" class="label text-xs text-slate-500">{{ __('admin.entity') }}</label><input id="entity_type" name="entity_type" maxlength="100" value="{{ $filters['entity_type'] ?? '' }}" class="input input-sm w-40"></div>
        <div><label for="from" class="label text-xs text-slate-500">{{ __('admin.from') }}</label><input id="from" name="from" type="date" value="{{ $filters['from'] ?? '' }}" class="input input-sm w-auto"></div>
        <div><label for="to" class="label text-xs text-slate-500">{{ __('admin.to') }}</label><input id="to" name="to" type="date" value="{{ $filters['to'] ?? '' }}" class="input input-sm w-auto"></div>
        <button class="btn btn-secondary btn-sm"><x-ui.icon name="search" class="size-4" />{{ __('crud.search') }}</button>
        @if (array_filter($filters ?? []))<a href="{{ route('platform.audit.index') }}" class="btn btn-ghost btn-sm">{{ __('crud.actions.clear') }}</a>@endif
    </form>
    <div class="card overflow-hidden">
        @if ($logs->isEmpty())
            <x-ui.empty icon="clock" :title="__('crud.empty.title')" :body="__('crud.empty.filtered')" />
        @else
            <div class="overflow-x-auto"><table class="table">
                <thead><tr><th scope="col">{{ __('admin.when') }}</th><th scope="col">{{ __('admin.user') }}</th><th scope="col">{{ __('admin.action') }}</th><th scope="col">{{ __('admin.entity') }}</th><th scope="col">{{ __('admin.details') }}</th></tr></thead>
                <tbody>
                    @foreach ($logs as $l)
                        @php($details = json_encode($l->changes, JSON_UNESCAPED_UNICODE))
                        <tr>
                            <td class="whitespace-nowrap"><x-ui.cell-icon icon="clock">{{ $l->created_at->format('Y-m-d H:i:s') }}</x-ui.cell-icon></td>
                            <td class="whitespace-nowrap">{{ $l->user ? $l->user->first_name.' '.mb_substr((string) $l->user->last_name, 0, 1).'.' : '—' }}</td>
                            <td><span class="block max-w-52 truncate font-mono text-xs" title="{{ $l->action }}">{{ $l->action }}</span></td>
                            <td><span class="block text-sm">{{ $l->entity_type }}</span><span class="block max-w-40 truncate font-mono text-xs text-slate-400" title="{{ $l->entity_id }}">{{ $l->entity_id }}</span></td>
                            <td><span class="block max-w-xs truncate font-mono text-xs text-slate-600" title="{{ \Illuminate\Support\Str::limit($details, 300) }}">{{ \Illuminate\Support\Str::limit($details, 300) }}</span></td>
                        </tr>
                    @endforeach
                </tbody>
            </table></div>
        @endif
    </div>
    <div class="mt-4">{{ $logs->links() }}</div>
@endsection
