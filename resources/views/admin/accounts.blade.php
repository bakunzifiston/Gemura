@extends('layouts.app')
@section('title', __('admin.accounts'))
@section('content')
    <h1 class="page-title">{{ __('admin.accounts') }}</h1>
    <form method="GET" class="mt-4 flex flex-wrap items-end gap-3" role="search"><div><label for="q" class="label">{{ __('crud.search') }}</label><input id="q" name="q" maxlength="100" value="{{ $filters['q'] ?? '' }}" class="input"></div>
        <div><label for="type" class="label">{{ __('admin.type') }}</label><select id="type" name="type" class="input"><option value="">{{ __('market.all') }}</option>@foreach (['tenant','branch','admin'] as $t)<option value="{{ $t }}" @selected(($filters['type'] ?? '') === $t)>{{ $t }}</option>@endforeach</select></div>
        <div><label for="status" class="label">{{ __('admin.status') }}</label><select id="status" name="status" class="input"><option value="">{{ __('market.all') }}</option>@foreach (['active','inactive'] as $t)<option value="{{ $t }}" @selected(($filters['status'] ?? '') === $t)>{{ __('enums.AccountStatus.'.$t) }}</option>@endforeach</select></div><button class="btn btn-secondary btn-sm">{{ __('crud.search') }}</button></form>
    <div class="mt-4 overflow-x-auto card"><table class="table"><thead><tr><th scope="col">{{ __('admin.code') }}</th><th scope="col">{{ __('admin.name') }}</th><th scope="col">{{ __('admin.type') }}</th><th scope="col">{{ __('admin.status') }}</th></tr></thead><tbody>@foreach ($accounts as $a)<tr><td>{{ $a->code }}</td><td><a class="text-brand-700 hover:underline" href="{{ route('platform.accounts.show', $a->id) }}">{{ $a->name }}</a></td><td>{{ $a->type->value }}</td><td>{{ __('enums.AccountStatus.'.$a->status->value) }}</td></tr>@endforeach</tbody></table></div>
    <div class="mt-4">{{ $accounts->links() }}</div>
@endsection
