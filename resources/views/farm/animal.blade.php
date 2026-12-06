<section class="mt-6 grid gap-4 lg:grid-cols-[16rem_1fr]" aria-label="{{ __('farm.animal.media') }}">
    <div class="card p-4">
        <h2 class="section-title">{{ __('farm.animal.photo') }}</h2>
        @if ($extra['has_photo'])
            <img src="{{ route('animals.photo.show', $record) }}" alt="{{ $record->tag_number }}" class="mt-2 w-full rounded-md object-cover">
        @else
            <p class="mt-2 text-sm text-slate-500">{{ __('farm.animal.no_photo') }}</p>
        @endif
        @can('update', $record)
            <form method="POST" action="{{ route('animals.photo.store', $record) }}" enctype="multipart/form-data" class="mt-3 space-y-2">
                @csrf
                <label for="photo" class="label">{{ __('farm.animal.upload') }}</label>
                <input id="photo" name="photo" type="file" accept="image/jpeg,image/png,image/webp" required class="file-input">
                @error('photo')<p class="field-error">{{ $message }}</p>@enderror
                <button type="submit" class="btn btn-secondary btn-sm">{{ __('crud.actions.save') }}</button>
            </form>
            @if ($extra['has_photo'])
                <form method="POST" action="{{ route('animals.photo.destroy', $record) }}" class="mt-2">@csrf @method('DELETE')
                    <button class="text-sm text-red-600 hover:underline">{{ __('farm.animal.remove_photo') }}</button>
                </form>
            @endif
        @endcan
    </div>
    <div>
        <h2 class="section-title">{{ __('farm.animal.weight_chart') }}</h2>
        @if ($extra['has_weights'])
            <div class="card mt-2 p-4"><x-ui.chart :config="$extra['chart']" :label="__('farm.animal.weight_chart')" /></div>
        @else
            <p class="mt-2 card p-4 text-sm text-slate-500">{{ __('farm.no_data') }}</p>
        @endif
    </div>
</section>
