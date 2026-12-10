@extends('layouts.app')
@section('title', __('finance.payroll_switch.title'))
@section('content')
    <x-ui.page-header :title="__('finance.payroll_switch.title')" :subtitle="__('finance.payroll_switch.subtitle')" />
    @foreach (['switch', 'reason', 'enable'] as $k)@error($k)<div role="alert" class="alert alert-danger mb-4"><x-ui.icon name="alert" class="mt-0.5 size-5 shrink-0" /><span>{{ $message }}</span></div>@enderror @endforeach
    <div class="grid gap-4 lg:grid-cols-[1fr_22rem]">
        <section class="card p-5" aria-labelledby="state-title">
            <h2 id="state-title" class="section-title">{{ __('finance.payroll_switch.state') }}</h2>
            <dl class="mt-4 grid gap-4 sm:grid-cols-3">
                <div class="rounded-lg border border-slate-200 p-3"><dt class="text-xs text-slate-500">{{ __('finance.payroll_switch.server') }}</dt><dd class="mt-1"><x-ui.badge :tone="$serverAllows ? 'success' : 'danger'">{{ $serverAllows ? __('finance.payroll_switch.on') : __('finance.payroll_switch.off') }}</x-ui.badge></dd><p class="mt-2 text-xs text-slate-500">PAYROLL_PAYMENTS_ENABLED</p></div>
                <div class="rounded-lg border border-slate-200 p-3"><dt class="text-xs text-slate-500">{{ __('finance.payroll_switch.platform') }}</dt><dd class="mt-1"><x-ui.badge :tone="$platformOn ? 'success' : 'danger'">{{ $platformOn ? __('finance.payroll_switch.on') : __('finance.payroll_switch.off') }}</x-ui.badge></dd></div>
                <div class="rounded-lg border border-slate-200 p-3"><dt class="text-xs text-slate-500">{{ __('finance.payroll_switch.effective') }}</dt><dd class="mt-1"><x-ui.badge :tone="$effective ? 'success' : 'warning'">{{ $effective ? __('finance.payroll_switch.payments_allowed') : __('finance.payroll_switch.payments_blocked') }}</x-ui.badge></dd></div>
            </dl>
            <p class="mt-4 text-sm text-slate-600">{{ __('finance.payroll_switch.explain') }}</p>
            @if ($last)<p class="mt-2 text-xs text-slate-500">{{ __('finance.payroll_switch.last', ['to' => __('finance.payroll_switch.'.($last->changes['to'] === 'enabled' ? 'on' : 'off')), 'at' => $last->created_at->format('Y-m-d H:i')]) }}</p>@endif
            <h3 class="mt-6 text-sm font-semibold text-slate-900">{{ __('finance.payroll_switch.history') }}</h3>
            @if ($history->isEmpty())<p class="mt-2 text-sm text-slate-500">{{ __('finance.payroll_switch.no_history') }}</p>@else
                <div class="mt-2 overflow-x-auto"><table class="table"><thead><tr><th scope="col">{{ __('finance.payroll_switch.when') }}</th><th scope="col">{{ __('finance.payroll_switch.by') }}</th><th scope="col">{{ __('finance.payroll_switch.to') }}</th><th scope="col">{{ __('market.reason') }}</th></tr></thead><tbody>
                    @foreach ($history as $h)<tr><td class="whitespace-nowrap">{{ $h['at']->format('Y-m-d H:i') }}</td><td>{{ $h['by'] ?? '—' }}</td><td><x-ui.badge :tone="$h['to'] === 'enabled' ? 'success' : 'neutral'">{{ __('finance.payroll_switch.'.($h['to'] === 'enabled' ? 'on' : 'off')) }}</x-ui.badge></td><td>{{ $h['reason'] }}</td></tr>@endforeach
                </tbody></table></div>
            @endif
        </section>
        <aside class="card h-fit p-5">
            <h2 class="section-title">{{ $platformOn ? __('finance.payroll_switch.turn_off') : __('finance.payroll_switch.turn_on') }}</h2>
            @if (! $platformOn && ! $serverAllows)<p class="mt-2 text-sm text-amber-800">{{ __('finance.payroll_switch.errors.server_setting_off') }}</p>@endif
            <form method="POST" action="{{ route('platform.payroll-switch.update') }}" class="mt-3 space-y-3">@csrf<input type="hidden" name="enable" value="{{ $platformOn ? 0 : 1 }}">
                <div><label for="reason" class="label">{{ __('market.reason') }}</label><input id="reason" name="reason" required minlength="3" maxlength="255" class="input w-full"></div>
                <button class="btn {{ $platformOn ? 'btn-secondary' : 'btn-primary' }} w-full" @disabled(! $platformOn && ! $serverAllows)>{{ $platformOn ? __('finance.payroll_switch.turn_off') : __('finance.payroll_switch.turn_on') }}</button>
            </form>
        </aside>
    </div>
@endsection
