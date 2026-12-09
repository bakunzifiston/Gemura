@extends('layouts.app')
@section('title', __('mcc_wizard.title'))
@section('content')
    @php($total = $wizard->stepCount())
    <nav class="text-sm text-slate-500"><a class="hover:underline" href="{{ route('platform.onboarding.index') }}">{{ __('admin.onboarding') }}</a></nav>
    <div class="mt-1 flex flex-wrap items-start justify-between gap-3">
        <div><h1 class="page-title">{{ __('mcc_wizard.title') }}</h1><p class="text-sm text-slate-500">{{ __('mcc_wizard.subtitle') }}</p>
            @php($percent = $progress['required'] ? (int) round($progress['answered'] / $progress['required'] * 100) : 0)
            <p class="mt-2 text-sm font-semibold text-slate-800">{{ __('mcc_wizard.step_of', ['step' => $step, 'total' => $total]) }}</p>
            <p class="text-sm text-slate-500">{{ __('mcc_wizard.percent', ['percent' => $percent]) }} · {{ __('mcc_wizard.progress', ['answered' => $progress['answered'], 'required' => $progress['required']]) }}</p></div>
        @if ($hasDraft)<form method="POST" action="{{ route('platform.onboarding.clear') }}">@csrf @method('DELETE')<button class="btn btn-ghost btn-sm">{{ __('mcc_wizard.clear') }}</button></form>@endif
    </div>
    @error('draft')<p role="alert" class="mt-3 alert alert-danger">{{ $message }}</p>@enderror

    <div class="mt-5 max-w-4xl">
        <ol class="flex items-center gap-1.5 overflow-x-auto pb-1" aria-label="{{ __('mcc_wizard.step_of', ['step' => $step, 'total' => $total]) }}">
            @foreach ($wizard->sections() as $n => $sec)
                <li class="flex items-center gap-1.5">
                    <a href="{{ route('platform.onboarding.create', $n) }}" @if ($n === $step) aria-current="step" @endif title="{{ __('mcc_wizard.sections.'.$n) }}{{ isset($missing[$n]) ? ' ('.$missing[$n].')' : '' }}"
                       class="flex size-8 shrink-0 items-center justify-center rounded-full border text-xs font-semibold {{ $n === $step ? 'border-brand-600 bg-brand-600 text-white' : (isset($missing[$n]) ? 'border-slate-300 bg-white text-slate-500 hover:border-brand-400' : 'border-green-600 bg-green-50 text-green-700') }}">
                        @if (! isset($missing[$n]) && $n !== $step)<x-ui.icon name="check" class="size-4" />@else{{ $n }}@endif
                    </a>
                    @unless ($loop->last)<span class="h-px w-5 bg-slate-300 sm:w-8"></span>@endunless
                </li>
            @endforeach
        </ol>
        <div class="mt-2 flex items-center gap-3">
            <div class="h-1.5 flex-1 overflow-hidden rounded-full bg-slate-200" role="progressbar" aria-valuemin="0" aria-valuemax="{{ $progress['required'] }}" aria-valuenow="{{ $progress['answered'] }}"><div class="h-full rounded-full bg-brand-600" style="width: {{ $progress['required'] ? round($progress['answered'] / $progress['required'] * 100) : 0 }}%"></div></div>
            <span class="shrink-0 text-xs tabular-nums text-slate-500">{{ $percent }}%</span>
        </div>
    </div>

    <form method="POST" action="{{ route('platform.onboarding.save', $step) }}" class="card mt-4 max-w-4xl overflow-hidden">@csrf
        <div class="border-b border-slate-200 bg-slate-50 px-5 py-3"><h2 class="text-base font-semibold text-slate-900">{{ __('mcc_wizard.sections.'.$step) }}</h2></div>
        <div class="grid gap-x-4 gap-y-4 p-5 sm:grid-cols-2">
        @foreach ($fields as $field)
            @include('admin.onboarding-field', ['field' => $field, 'draft' => $draft, 'wizard' => $wizard, 'result' => $result])
        @endforeach
        </div>
        <div class="flex flex-wrap items-center justify-between gap-2 border-t border-slate-200 bg-slate-50 px-5 py-3">
            @if ($step > 1)<button name="go" value="back" class="btn btn-ghost">{{ __('mcc_wizard.back') }}</button>@else<span></span>@endif
            <button name="go" value="next" class="btn btn-primary">{{ $step === $total ? __('mcc_wizard.submit') : __('mcc_wizard.continue') }}</button>
        </div>
    </form>
@endsection
