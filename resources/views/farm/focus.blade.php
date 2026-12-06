<section class="mt-6" aria-labelledby="focus-title">
    <h2 id="focus-title" class="section-title">{{ __('farm.focus.title') }}</h2>
    <div class="mt-2 card p-4">
        @forelse ($extra['focus'] as $row)
            <div class="flex items-center justify-between border-b border-slate-100 py-2 text-sm last:border-0">
                <span><span class="font-medium">{{ $row->species->name }}</span> — {{ collect($row->modes)->map(fn ($m) => __('enums.FarmProductionMode.'.$m->value))->implode(', ') }}</span>
                @can('update', $record)
                    <form method="POST" action="{{ route('farms.focus.destroy', [$record, $row->species_id]) }}">@csrf @method('DELETE')
                        <button class="text-red-600 hover:underline">{{ __('farm.focus.remove') }}</button>
                    </form>
                @endcan
            </div>
        @empty
            <p class="text-sm text-slate-500">{{ __('farm.focus.none') }}</p>
        @endforelse

        @can('update', $record)
            <form method="POST" action="{{ route('farms.focus.store', $record) }}" class="mt-4 grid gap-3 border-t border-slate-100 pt-4 sm:grid-cols-[1fr_2fr_auto] sm:items-end">
                @csrf
                <div>
                    <label for="focus-species" class="label">{{ __('resources.common.fields.species_id') }}</label>
                    <select id="focus-species" name="species_id" required class="input">
                        @foreach ($extra['species'] as $species)<option value="{{ $species->id }}">{{ $species->name }}</option>@endforeach
                    </select>
                </div>
                <fieldset>
                    <legend class="label">{{ __('farm.focus.modes') }}</legend>
                    <div class="mt-2 flex flex-wrap gap-4">
                        @foreach ($extra['modes'] as $mode)
                            <label class="inline-flex items-center gap-2 text-sm"><input type="checkbox" name="modes[]" value="{{ $mode->value }}" class="checkbox"> {{ __('enums.FarmProductionMode.'.$mode->value) }}</label>
                        @endforeach
                    </div>
                    @error('modes')<p class="field-error">{{ $message }}</p>@enderror
                </fieldset>
                <button type="submit" class="btn btn-primary">{{ __('farm.focus.save') }}</button>
            </form>
        @endcan
    </div>
</section>
