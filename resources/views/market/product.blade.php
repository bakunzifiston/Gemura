@if ($extra['low'])<p role="status" class="mt-4 alert alert-warning">{{ __('market.low_stock') }}</p>@endif
@foreach (['quantity', 'reason', 'type', 'unit_price', 'category_ids', 'image'] as $key)@error($key)<p role="alert" class="mt-3 alert alert-danger">{{ $message }}</p>@enderror @endforeach
@can('adjust', $record)
    <section class="mt-6 card p-4" aria-labelledby="stock-title">
        <h2 id="stock-title" class="section-title">{{ __('market.adjust_stock') }}</h2>
        <form method="POST" action="{{ route('products.stock', $record) }}" class="mt-3 grid gap-3 sm:grid-cols-5 sm:items-end">@csrf
            <div><label for="type" class="label">{{ __('market.movement') }}</label><select id="type" name="type" class="input">@foreach (['purchase_in', 'adjustment_in', 'adjustment_out'] as $t)<option value="{{ $t }}">{{ __('enums.InventoryMovementType.'.$t) }}</option>@endforeach</select></div>
            <div><label for="s_quantity" class="label">{{ __('market.quantity') }}</label><input id="s_quantity" name="quantity" type="number" min="1" required class="input"></div>
            <div><label for="unit_price" class="label">{{ __('resources.inventory-movements.fields.unit_price') }}</label><input id="unit_price" name="unit_price" type="number" step="0.01" min="0" class="input"></div>
            <div><label for="reason" class="label">{{ __('market.reason') }}</label><input id="reason" name="reason" type="text" minlength="3" maxlength="255" required class="input"></div>
            <button class="btn btn-secondary">{{ __('crud.actions.save') }}</button>
        </form>
    </section>
    <section class="mt-6 card p-4" aria-labelledby="cat-title">
        <h2 id="cat-title" class="section-title">{{ __('market.categories') }}</h2>
        <form method="POST" action="{{ route('products.categories', $record) }}" class="mt-3">@csrf
            <div class="flex flex-wrap gap-4">@foreach ($extra['categories'] as $c)<label class="flex items-center gap-2 text-sm"><input type="checkbox" name="category_ids[]" value="{{ $c->id }}" @checked(in_array($c->id, $extra['selected'], true))> {{ $c->name }}</label>@endforeach</div>
            <button class="mt-3 btn btn-secondary">{{ __('crud.actions.save') }}</button>
        </form>
    </section>
@endcan
<section class="card mt-6 p-5" aria-labelledby="img-title">
    <h2 id="img-title" class="section-title">{{ __('market.images') }}</h2>
    <ul class="mt-2 flex flex-wrap gap-3">
        @foreach ($extra['images'] as $img)
            <li class="relative"><img src="{{ route('products.images.show', [$record, $img->id]) }}" alt="{{ $record->name }}" class="h-24 w-24 rounded border border-slate-200 object-cover">
                @can('adjust', $record)<form method="POST" action="{{ route('products.images.destroy', [$record, $img->id]) }}" class="mt-1">@csrf @method('DELETE')<button class="text-xs text-red-700 hover:underline">{{ __('crud.actions.delete') }}</button></form>@endcan</li>
        @endforeach
    </ul>
    @can('adjust', $record)
        <form method="POST" action="{{ route('products.images.store', $record) }}" enctype="multipart/form-data" class="mt-3 flex flex-wrap items-end gap-3">@csrf
            <div><label for="image" class="label">{{ __('market.add_image') }}</label><input id="image" name="image" type="file" accept="image/jpeg,image/png,image/webp" required class="file-input"></div>
            <button class="btn btn-secondary">{{ __('crud.actions.add') }}</button>
        </form>
    @endcan
</section>
