@extends('layouts.app')
@section('title', __('admin.audit'))
@section('content')
    <h1 class="page-title">{{ __('admin.audit') }}</h1>
    <form method="GET" class="mt-4 grid gap-3 sm:grid-cols-5 sm:items-end">
        <div><label for="action" class="label">{{ __('admin.action') }}</label><input id="action" name="action" maxlength="100" value="{{ $filters['action'] ?? '' }}" class="input"></div>
        <div><label for="entity_type" class="label">{{ __('admin.entity') }}</label><input id="entity_type" name="entity_type" maxlength="100" value="{{ $filters['entity_type'] ?? '' }}" class="input"></div>
        <div><label for="from" class="label">{{ __('admin.from') }}</label><input id="from" name="from" type="date" value="{{ $filters['from'] ?? '' }}" class="input"></div>
        <div><label for="to" class="label">{{ __('admin.to') }}</label><input id="to" name="to" type="date" value="{{ $filters['to'] ?? '' }}" class="input"></div>
        <button class="btn btn-secondary btn-sm">{{ __('crud.search') }}</button></form>
    <div class="mt-4 overflow-x-auto card"><table class="table"><thead><tr><th scope="col">{{ __('admin.when') }}</th><th scope="col">{{ __('admin.user') }}</th><th scope="col">{{ __('admin.action') }}</th><th scope="col">{{ __('admin.entity') }}</th><th scope="col">{{ __('admin.details') }}</th></tr></thead><tbody>@foreach ($logs as $l)<tr><td><x-ui.cell-icon icon="clock">{{ $l->created_at->format('Y-m-d H:i:s') }}</x-ui.cell-icon></td><td>{{ $l->user ? $l->user->first_name.' '.mb_substr((string) $l->user->last_name, 0, 1).'.' : '—' }}</td><td>{{ $l->action }}</td><td>{{ $l->entity_type }}<br><span class="text-xs text-slate-500">{{ $l->entity_id }}</span></td><td class="max-w-md break-words font-mono text-xs">{{ \Illuminate\Support\Str::limit(json_encode($l->changes, JSON_UNESCAPED_UNICODE), 300) }}</td></tr>@endforeach</tbody></table></div>
    <div class="mt-4">{{ $logs->links() }}</div>
@endsection
