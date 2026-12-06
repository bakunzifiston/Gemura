<section class="mt-6" aria-labelledby="entries-title">
    <h2 id="entries-title" class="section-title">{{ __('accounting.lines') }}</h2>
    @if ($extra['reversal_of'])<p class="mt-1 text-sm text-amber-700">{{ __('accounting.is_reversal') }} <a class="underline" href="{{ route('journal.show', $extra['reversal_of']) }}">{{ __('crud.actions.view') }}</a></p>@endif
    @if ($extra['reversed'])<p class="mt-1 text-sm text-amber-700">{{ __('accounting.was_reversed') }} <a class="underline" href="{{ route('journal.show', $extra['reversed']) }}">{{ __('crud.actions.view') }}</a></p>@endif
    <div class="mt-2 overflow-x-auto card">
        <table class="table">
            <thead><tr>
                <th scope="col">{{ __('accounting.account') }}</th><th scope="col" class="text-right">{{ __('accounting.debit') }}</th>
                <th scope="col" class="text-right">{{ __('accounting.credit') }}</th><th scope="col">{{ __('resources.journal.fields.description') }}</th></tr></thead>
            <tbody>
                @foreach ($extra['entries'] as $e)
                    <tr><td><a class="text-brand-700 hover:underline" href="{{ route('ledger.account', $e->account_id) }}">{{ $e->account->code }} · {{ $e->account->name }}</a></td>
                        <td class="text-right">{{ (float) $e->debit_amount ? number_format((float) $e->debit_amount, 2) : '' }}</td>
                        <td class="text-right">{{ (float) $e->credit_amount ? number_format((float) $e->credit_amount, 2) : '' }}</td>
                        <td>{{ $e->description }}</td></tr>
                @endforeach
            </tbody>
        </table>
    </div>

    @can('reverse', $record)
        @if (! $extra['reversed'] && ! $extra['reversal_of'])
            <form method="POST" action="{{ route('journal.reverse', $record) }}" class="mt-4 flex flex-wrap items-end gap-2 card p-4">
                @csrf
                <div class="grow">
                    <label for="reason" class="label">{{ __('accounting.reverse_reason') }}</label>
                    <input id="reason" name="reason" type="text" required maxlength="400" class="input">
                    @error('reason')<p class="field-error">{{ $message }}</p>@enderror
                </div>
                <button class="btn btn-danger-outline">{{ __('accounting.reverse') }}</button>
            </form>
        @endif
    @endcan
</section>
