@extends('layouts.app')
@section('title', __('accounting.new_journal'))
@section('content')
    <nav class="text-sm text-slate-500" aria-label="{{ __('crud.breadcrumb') }}"><a href="{{ route('journal.index') }}" class="hover:underline">{{ __('resources.journal.title') }}</a></nav>
    <h1 class="page-title mt-1">{{ __('accounting.new_journal') }}</h1>

    @if ($errors->any())
        <div role="alert" class="mt-4 alert alert-danger">
            {{ __('crud.fix_errors') }}
            @error('lines')<p class="mt-1">{{ $message }}</p>@enderror
        </div>
    @endif

    <form method="POST" action="{{ route('journal.store') }}" class="mt-4 space-y-4 card p-5" novalidate
          x-data="journal({{ $shown }})" @input="recalc()">
        @csrf
        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label for="transaction_date" class="label">{{ __('resources.journal.fields.transaction_date') }} <span class="text-red-600" aria-hidden="true">*</span></label>
                <input id="transaction_date" name="transaction_date" type="date" required value="{{ old('transaction_date', now()->format('Y-m-d')) }}" class="input">
                @error('transaction_date')<p class="field-error">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="description" class="label">{{ __('resources.journal.fields.description') }}</label>
                <input id="description" name="description" type="text" maxlength="480" value="{{ old('description') }}" class="input">
                @error('description')<p class="field-error">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="farm_id" class="label">{{ __('resources.journal.fields.farm_id') }}</label>
                <select id="farm_id" name="farm_id" class="input">
                    <option value="">—</option>
                    @foreach ($farms as $farm)<option value="{{ $farm->id }}" @selected(old('farm_id') === $farm->id)>{{ $farm->name }}</option>@endforeach
                </select>
                @error('farm_id')<p class="field-error">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="dairy_share_pct" class="label">{{ __('resources.journal.fields.dairy_share_pct') }}</label>
                <input id="dairy_share_pct" name="dairy_share_pct" type="number" step="0.01" min="0" max="100" value="{{ old('dairy_share_pct') }}" class="input">
                @error('dairy_share_pct')<p class="field-error">{{ $message }}</p>@enderror
            </div>
            <div class="sm:col-span-2">
                <label for="cost_tags" class="label">{{ __('resources.journal.fields.cost_tags') }}</label>
                <input id="cost_tags" name="cost_tags" type="text" maxlength="400" value="{{ old('cost_tags') }}" placeholder="dairy, feed" class="input">
                @error('cost_tags')<p class="field-error">{{ $message }}</p>@enderror
            </div>
        </div>

        <fieldset>
            <legend class="text-sm font-semibold">{{ __('accounting.lines') }}</legend>
            <div class="mt-2 overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead class="text-left text-xs uppercase tracking-wide text-slate-500"><tr>
                        <th scope="col" class="px-2 py-1">{{ __('accounting.account') }}</th><th scope="col" class="px-2 py-1">{{ __('accounting.debit') }}</th>
                        <th scope="col" class="px-2 py-1">{{ __('accounting.credit') }}</th><th scope="col" class="px-2 py-1">{{ __('resources.journal.fields.description') }}</th><th scope="col"><span class="sr-only">{{ __('crud.actions.delete') }}</span></th>
                    </tr></thead>
                    <tbody>
                        @for ($i = 0; $i < $rows; $i++)
                            @php($line = $old[$i] ?? [])
                            <tr @if ($i >= 2) x-show="shown > {{ $i }}" @if (! isset($old[$i])) x-cloak @endif @endif>
                                <td class="px-2 py-1">
                                    <label class="sr-only" for="acc-{{ $i }}">{{ __('accounting.account') }} {{ $i + 1 }}</label>
                                    <select id="acc-{{ $i }}" name="lines[{{ $i }}][account_id]" class="input input-sm mt-0 w-64">
                                        <option value="">—</option>
                                        @foreach ($chart as $c)<option value="{{ $c->id }}" @selected(($line['account_id'] ?? '') === $c->id)>{{ $c->code }} · {{ $c->name }}</option>@endforeach
                                    </select>
                                </td>
                                <td class="px-2 py-1"><label class="sr-only" for="dr-{{ $i }}">{{ __('accounting.debit') }} {{ $i + 1 }}</label><input id="dr-{{ $i }}" data-side="debit" name="lines[{{ $i }}][debit]" value="{{ $line['debit'] ?? '' }}" type="number" step="0.01" min="0" class="input input-sm mt-0 w-32 text-right"></td>
                                <td class="px-2 py-1"><label class="sr-only" for="cr-{{ $i }}">{{ __('accounting.credit') }} {{ $i + 1 }}</label><input id="cr-{{ $i }}" data-side="credit" name="lines[{{ $i }}][credit]" value="{{ $line['credit'] ?? '' }}" type="number" step="0.01" min="0" class="input input-sm mt-0 w-32 text-right"></td>
                                <td class="px-2 py-1"><label class="sr-only" for="ld-{{ $i }}">{{ __('resources.journal.fields.description') }} {{ $i + 1 }}</label><input id="ld-{{ $i }}" name="lines[{{ $i }}][description]" value="{{ $line['description'] ?? '' }}" type="text" maxlength="255" class="input input-sm mt-0 w-56"></td>
                            </tr>
                        @endfor
                    </tbody>
                    <tfoot>
                        <tr class="font-semibold"><td class="px-2 text-right">{{ __('accounting.totals') }}</td><td class="px-2 text-right" x-text="fmt(debits)">0.00</td><td class="px-2 text-right" x-text="fmt(credits)">0.00</td><td colspan="2" class="px-2">
                            <span role="status" :class="balanced ? 'text-brand-700' : 'text-red-600'" x-text="balanced ? '{{ __('accounting.balanced') }}' : '{{ __('accounting.unbalanced') }}'">{{ __('accounting.unbalanced') }}</span></td></tr>
                    </tfoot>
                </table>
            </div>
            <button type="button" class="mt-2 text-sm text-brand-700 hover:underline" x-show="shown < {{ $rows }}" x-cloak @click="shown++">{{ __('accounting.add_line') }}</button>
        </fieldset>

        <div class="flex justify-end gap-2">
            <a href="{{ route('journal.index') }}" class="btn btn-secondary">{{ __('crud.actions.cancel') }}</a>
            <button type="submit" class="btn btn-primary" :class="balanced ? '' : 'opacity-60'">{{ __('accounting.post') }}</button>
        </div>
    </form>
@endsection
