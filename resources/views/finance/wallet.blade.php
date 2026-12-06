@can('adjust', $record)
    <section class="mt-6 card p-4" aria-labelledby="adjust-title">
        <h2 id="adjust-title" class="section-title">{{ __('finance.wallet.adjust_title') }}</h2>
        <p class="mt-1 text-sm text-slate-500">{{ __('finance.wallet.adjust_hint') }}</p>
        <form method="POST" action="{{ route('wallets.adjust', $record) }}" class="mt-3 grid gap-3 sm:grid-cols-[12rem_1fr_auto] sm:items-end">
            @csrf
            <div>
                <label for="amount" class="label">{{ __('finance.wallet.amount') }}</label>
                <input id="amount" name="amount" type="number" step="0.01" required value="{{ old('amount') }}" class="input">
                @error('amount')<p class="field-error">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="reason" class="label">{{ __('finance.wallet.reason') }}</label>
                <input id="reason" name="reason" type="text" required minlength="5" maxlength="300" value="{{ old('reason') }}" class="input">
                @error('reason')<p class="field-error">{{ $message }}</p>@enderror
            </div>
            <button type="submit" class="btn btn-primary">{{ __('finance.wallet.adjust_submit') }}</button>
        </form>
    </section>
@endcan
