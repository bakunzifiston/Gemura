@extends('layouts.app')
@section('title', __("resources.{$resource->slug()}.title"))
@section('content')
    @php($createUrl = $canCreate ? route($resource->routeName('create')) : (($resource->createLink() && \Illuminate\Support\Facades\Gate::allows($resource->createLink()['ability'], $resource->model())) ? route($resource->createLink()['route']) : null))
    @php($filtered = $q !== '' || array_filter($filters))
    @php($listTitle = __("resources.{$resource->slug()}.title"))
    <x-ui.page-header :title="$listTitle">
        <x-slot:actions>
            @if ($createUrl)<a href="{{ $createUrl }}" class="btn btn-primary"><x-ui.icon name="plus" class="size-4" />{{ __('crud.actions.create') }}</a>@endif
        </x-slot:actions>
    </x-ui.page-header>

    @if ($resource->searchable() || collect($resource->fields())->contains(fn ($f) => $f->filterable))
        <form method="GET" class="card mb-4 flex flex-wrap items-end gap-3 p-4" role="search">
            @if ($resource->searchable())
                <div class="min-w-48 flex-1 sm:flex-none">
                    <label for="q" class="label text-xs text-slate-500">{{ __('crud.search') }}</label>
                    <input id="q" name="q" type="search" value="{{ $q }}" class="input input-sm w-full sm:w-64" placeholder="{{ __('crud.search') }}…">
                </div>
            @endif
            @foreach ($resource->fields() as $field)
                @if ($field->filterable)
                    <div>
                        <label for="filter-{{ $field->key }}" class="label text-xs text-slate-500">{{ $presenter->label($resource, $field) }}</label>
                        <select id="filter-{{ $field->key }}" name="filter[{{ $field->key }}]" class="input input-sm w-auto max-w-56">
                            <option value="">{{ __('crud.all') }}</option>
                            @if ($field->type === 'choice')
                                @foreach ($presenter->choiceOptions($field) as $value => $text)<option value="{{ $value }}" @selected(($filters[$field->key] ?? null) === $value)>{{ $text }}</option>@endforeach
                            @elseif ($field->type === 'enum')
                                @foreach ($presenter->enumOptions($field) as $value => $text)<option value="{{ $value }}" @selected(($filters[$field->key] ?? null) === $value)>{{ $text }}</option>@endforeach
                            @else
                                @foreach ($presenter->relationOptions($field) as $option)<option value="{{ $option['id'] }}" @selected(($filters[$field->key] ?? null) === $option['id'])>{{ $option['label'] }}</option>@endforeach
                            @endif
                        </select>
                    </div>
                @endif
            @endforeach
            <button type="submit" class="btn btn-secondary btn-sm"><x-ui.icon name="search" class="size-4" />{{ __('crud.actions.filter') }}</button>
            @if ($filtered)<a href="{{ route($resource->routeName('index')) }}" class="btn btn-ghost btn-sm">{{ __('crud.actions.clear') }}</a>@endif
        </form>
    @endif

    <div class="card overflow-hidden">
        @if ($rows->isEmpty())
            <x-ui.empty icon="inbox" :title="__('crud.empty.title')" :body="$filtered ? __('crud.empty.filtered') : __('crud.empty.body')">
                @if ($createUrl && ! $filtered)<a href="{{ $createUrl }}" class="btn btn-primary mt-5"><x-ui.icon name="plus" class="size-4" />{{ __('crud.actions.create') }}</a>@endif
            </x-ui.empty>
        @else
            <div class="overflow-x-auto">
                <table class="table">
                    <thead>
                        <tr>
                            @foreach ($resource->indexFields() as $field)<th scope="col" @class(['text-right' => in_array($field->type, ['decimal', 'integer', 'computed'], true) && ! in_array($field->key, ['status'], true)])>{{ $presenter->label($resource, $field) }}</th>@endforeach
                            <th scope="col"><span class="sr-only">{{ __('crud.actions.view') }}</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($rows as $row)
                            <tr>
                                @foreach ($resource->indexFields() as $field)
                                    @php($raw = $row->getAttribute($field->key))
                                    <td @class(['text-right tabular-nums' => in_array($field->type, ['decimal', 'integer', 'computed'], true)])>
                                        @if (in_array($field->type, ['enum', 'choice'], true) && \App\Support\StatusTone::isStatusField($field->key) && filled($raw))
                                            <x-ui.badge :tone="\App\Support\StatusTone::for($raw instanceof \BackedEnum ? $raw->value : (string) $raw)">{{ $presenter->display($field, $row) }}</x-ui.badge>
                                        @else
                                            {{ $presenter->display($field, $row) }}
                                        @endif
                                    </td>
                                @endforeach
                                <td class="text-right"><a href="{{ route($resource->routeName('show'), $row->getKey()) }}" class="link inline-flex items-center gap-1">{{ __('crud.actions.view') }}<x-ui.icon name="chevron-right" class="size-3.5" /><span class="sr-only"> {{ $resource->title($row) }}</span></a></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
    <div class="mt-4">{{ $rows->links() }}</div>
@endsection
