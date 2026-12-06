@php($messages = array_filter(['success' => session('status'), 'error' => session('error')]))
@if ($messages)
    <div class="fixed right-4 top-20 z-50 w-96 max-w-[calc(100vw-2rem)] space-y-2" aria-live="polite">
        @foreach ($messages as $type => $message)
            <div x-data="{ show: true }" x-init="setTimeout(() => show = false, 6000)" x-show="show" x-transition.opacity
                 role="{{ $type === 'error' ? 'alert' : 'status' }}" class="alert shadow-pop {{ $type === 'error' ? 'alert-danger' : 'alert-success' }}">
                <x-ui.icon :name="$type === 'error' ? 'alert' : 'check'" class="mt-0.5 size-5 shrink-0" />
                <span class="flex-1">{{ $message }}</span>
                <button type="button" @click="show = false" class="rounded p-0.5 text-current opacity-60 hover:opacity-100" aria-label="{{ __('crud.close') }}"><x-ui.icon name="x" class="size-4" /></button>
            </div>
        @endforeach
    </div>
@endif
