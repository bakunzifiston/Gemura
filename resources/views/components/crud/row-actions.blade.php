@props(['resource', 'row'])
@php
    $actions = $resource->actions();
    $canEdit = in_array('edit', $actions, true) && \Illuminate\Support\Facades\Gate::allows('update', $row);
    $canDelete = in_array('delete', $actions, true) && \Illuminate\Support\Facades\Gate::allows('delete', $row);
    $title = $resource->title($row);
@endphp
<div class="flex items-center justify-end gap-1">
    <a href="{{ route($resource->routeName('show'), $row->getKey()) }}" class="btn btn-ghost btn-sm px-2" title="{{ __('crud.actions.view') }}"><x-ui.icon name="eye" class="size-4" /><span class="sr-only">{{ __('crud.actions.view') }} {{ $title }}</span></a>
    @if ($canEdit)<a href="{{ route($resource->editRoute() ?? $resource->routeName('edit'), $row->getKey()) }}" class="btn btn-ghost btn-sm px-2" title="{{ __('crud.actions.edit') }}"><x-ui.icon name="pencil" class="size-4" /><span class="sr-only">{{ __('crud.actions.edit') }} {{ $title }}</span></a>@endif
    @if ($canDelete)<x-ui.confirm-delete :action="route($resource->routeName('destroy'), $row->getKey())" :compact="true" :name="$title" />@endif
</div>
