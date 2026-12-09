@props(['action', 'label' => null, 'compact' => false, 'name' => null, 'fields' => [], 'body' => null])
@php($dialog = 'del-'.substr(md5($action.json_encode($fields)), 0, 10))
<div x-data="{ open: false }" class="inline">
    @if ($compact)
        <button type="button" @click="open = true" class="btn btn-ghost btn-sm px-2 text-red-600 hover:bg-red-50 hover:text-red-700" title="{{ __('crud.actions.delete') }}"><x-ui.icon name="trash" class="size-4" /><span class="sr-only">{{ __('crud.actions.delete') }} {{ $name }}</span></button>
    @else
        <button type="button" @click="open = true" class="btn btn-danger-outline btn-sm"><x-ui.icon name="trash" class="size-4" />{{ $label ?? __('crud.actions.delete') }}</button>
    @endif
    <div x-show="open" x-cloak x-transition.opacity x-trap.noscroll="open" @keydown.escape.window="open = false" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4 text-left" role="alertdialog" aria-modal="true" aria-labelledby="{{ $dialog }}-title" aria-describedby="{{ $dialog }}-body">
        <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-pop" @click.outside="open = false">
            <div class="flex gap-4">
                <span class="flex size-10 shrink-0 items-center justify-center rounded-full bg-red-50 text-red-600"><x-ui.icon name="alert" class="size-5" /></span>
                <div><h2 id="{{ $dialog }}-title" class="text-base font-semibold text-slate-900">{{ __('crud.confirm.title') }}</h2><p id="{{ $dialog }}-body" class="mt-1 text-sm text-slate-600">@if ($name)<span class="font-medium text-slate-800">{{ $name }}</span> — @endif{{ $body ?? __('crud.confirm.body') }}</p></div>
            </div>
            <form method="POST" action="{{ $action }}" class="mt-6 flex justify-end gap-2">
                @csrf
                @if ($fields === []) @method('DELETE') @endif
                @foreach ($fields as $key => $value)<input type="hidden" name="{{ $key }}" value="{{ $value }}">@endforeach
                <button type="button" @click="open = false" class="btn btn-secondary">{{ __('crud.actions.cancel') }}</button>
                <button type="submit" class="btn btn-danger">{{ __('crud.actions.delete') }}</button>
            </form>
        </div>
    </div>
</div>
