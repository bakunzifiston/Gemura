@php($c = $extra['checklist'])
<section class="card mt-6" aria-labelledby="credit-title">
    <div class="card-header"><div><h2 id="credit-title" class="section-title">{{ __('dairy.credit.title') }}</h2><p class="section-subtitle">{{ __('dairy.credit.hint') }}</p></div></div>
    <div class="p-5">
        @error('credit')<p role="alert" class="alert alert-danger mb-4">{{ $message }}</p>@enderror
        <ol class="space-y-3">
            @foreach ($c['steps'] as $step)
                @php($icon = ['done' => 'check', 'ready' => 'check', 'todo' => 'clock', 'blocked' => 'alert'][$step['state']])
                @php($tone = ['done' => 'bg-green-50 text-green-700', 'ready' => 'bg-brand-50 text-brand-700', 'todo' => 'bg-slate-100 text-slate-500', 'blocked' => 'bg-red-50 text-red-600'][$step['state']])
                <li class="flex items-start gap-3">
                    <span class="mt-0.5 flex size-7 shrink-0 items-center justify-center rounded-full {{ $tone }}"><x-ui.icon :name="$icon" class="size-4" /></span>
                    <span><span class="block text-sm font-medium text-slate-900">{{ __('dairy.credit.step_'.$step['key']) }}</span>
                        <span class="block text-sm text-slate-500">{{ __('dairy.credit.state_'.$step['key'].'_'.($step['detail'] ?? $step['state'])) }}</span></span>
                </li>
            @endforeach
        </ol>

        @if ($extra['credited'])
            <p class="mt-5 text-sm font-medium text-green-700">{{ __('dairy.credit.done') }}</p>
            <ul class="mt-3 divide-y divide-slate-100 rounded-lg border border-slate-200 text-sm">
                @foreach ($extra['credits'] as $credit)
                    <li class="flex flex-wrap items-center justify-between gap-3 px-4 py-3">
                        <span><span class="font-medium text-slate-900">{{ $credit->farmerAccount?->name }}</span> <span class="text-slate-500">· {{ number_format((float) $credit->volume_credited_litres, 3) }} L</span></span>
                        @can('create', \App\Models\MilkSale::class)<a class="btn btn-secondary btn-sm" href="{{ route('milk-sales.new', ['direction' => 'bought', 'other_account_id' => $credit->farmer_account_id, 'quantity' => number_format((float) $credit->volume_credited_litres, 2, '.', ''), 'mcc_gate_delivery_id' => $record->source_type->value === 'direct' ? $record->id : null]) }}"><x-ui.icon name="receipt" class="size-4" />{{ __('dairy.credit.record_purchase') }}</a>@endcan
                    </li>
                @endforeach
            </ul>
        @else
            @can('credit', $record)
                <form method="POST" action="{{ route('gate-deliveries.credit', $record) }}" class="mt-5">@csrf
                    <button type="submit" class="btn btn-primary" @disabled(! $c['ready'])><x-ui.icon name="check" class="size-4" />{{ __('dairy.credit.action') }}</button>
                    @unless ($c['ready'])<span class="ml-3 text-sm text-slate-500">{{ __('dairy.credit.not_ready') }}</span>@endunless
                </form>
            @endcan
        @endif
    </div>
</section>
