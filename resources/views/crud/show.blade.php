@extends('layouts.app')
@section('title', $resource->title($record))
@section('content')
    @php($listTitle = __("resources.{$resource->slug()}.title"))
    <x-ui.page-header :title="$resource->title($record)" :crumbs="[[$listTitle, route($resource->routeName('index'))], [__('crud.actions.view'), null]]">
        <x-slot:actions>
            @if ($canEdit)<a href="{{ route($resource->routeName('edit'), $record->getKey()) }}" class="btn btn-secondary"><x-ui.icon name="pencil" class="size-4" />{{ __('crud.actions.edit') }}</a>@endif
            @if ($canDelete)<x-ui.confirm-delete :action="route($resource->routeName('destroy'), $record->getKey())" />@endif
        </x-slot:actions>
    </x-ui.page-header>

    <dl class="card grid gap-x-8 gap-y-5 p-6 sm:grid-cols-2 lg:grid-cols-3">
        @foreach ($resource->fields() as $field)
            @continue(! $field->onShow)
            @php($raw = $record->getAttribute($field->key))
            <div class="{{ $field->type === 'textarea' ? 'sm:col-span-2 lg:col-span-3' : '' }}">
                <dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">{{ $presenter->label($resource, $field) }}</dt>
                <dd @class(['mt-1 text-sm text-slate-900', 'whitespace-pre-line' => $field->type === 'textarea'])>@if (in_array($field->type, ['enum', 'choice'], true) && \App\Support\StatusTone::isStatusField($field->key) && filled($raw))<x-ui.badge :tone="\App\Support\StatusTone::for($raw instanceof \BackedEnum ? $raw->value : (string) $raw)">{{ $presenter->display($field, $record) }}</x-ui.badge>@else{{ trim((string) $presenter->display($field, $record)) }}@endif</dd>
            </div>
        @endforeach
    </dl>

    @if ($resource->showPartial())
        @include($resource->showPartial(), ['record' => $record, 'extra' => $extra])
    @endif

    @foreach ($related as $section)
        @php($relTitle = __("resources.{$section['resource']->slug()}.title"))
        <x-ui.card :title="$relTitle" :flush="true" class="mt-6">
            <x-slot:actions>
                <a href="{{ route($section['resource']->routeName('index'), ['filter' => [$section['foreign_key'] => $record->getKey()]]) }}" class="link">{{ __('crud.view_all') }}</a>
                @if ($section['can_create'])<a href="{{ route($section['resource']->routeName('create'), [$section['foreign_key'] => $record->getKey()]) }}" class="btn btn-secondary btn-sm"><x-ui.icon name="plus" class="size-4" />{{ __('crud.actions.add') }}</a>@endif
            </x-slot:actions>
            @if ($section['rows']->isEmpty())
                <x-ui.empty icon="inbox" :title="__('crud.empty.title')" class="py-8" />
            @else
                <div class="overflow-x-auto">
                    <table class="table">
                        <thead>
                            <tr>
                                @foreach ($section['resource']->indexFields() as $f)
                                    @continue($f->key === $section['foreign_key'])
                                    <th scope="col">{{ $presenter->label($section['resource'], $f) }}</th>
                                @endforeach
                                <th scope="col"><span class="sr-only">{{ __('crud.actions.view') }}</span></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($section['rows'] as $row)
                                <tr>
                                    @foreach ($section['resource']->indexFields() as $f)
                                        @continue($f->key === $section['foreign_key'])
                                        @php($rv = $row->getAttribute($f->key))
                                        <td>@if (in_array($f->type, ['enum', 'choice'], true) && \App\Support\StatusTone::isStatusField($f->key) && filled($rv))<x-ui.badge :tone="\App\Support\StatusTone::for($rv instanceof \BackedEnum ? $rv->value : (string) $rv)">{{ $presenter->display($f, $row) }}</x-ui.badge>@else{{ $presenter->display($f, $row) }}@endif</td>
                                    @endforeach
                                    <td class="text-right"><a href="{{ route($section['resource']->routeName('show'), $row->getKey()) }}" class="link">{{ __('crud.actions.view') }}</a></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-ui.card>
    @endforeach
@endsection
