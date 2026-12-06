@extends('layouts.app')
@section('title', __('finance.payroll.generate'))
@section('content')
    <nav class="text-sm text-slate-500" aria-label="{{ __('crud.breadcrumb') }}"><a href="{{ route('payroll-runs.index') }}" class="hover:underline">{{ __('resources.payroll-runs.title') }}</a></nav>
    <h1 class="page-title mt-1">{{ __('finance.payroll.generate') }}</h1>
    <p class="mt-1 text-sm text-slate-500">{{ __('finance.payroll.generate_hint') }}</p>
    @if ($errors->any())<div role="alert" class="mt-4 alert alert-danger">{{ __('crud.fix_errors') }}</div>@endif
    <form method="POST" action="{{ route('payroll-runs.generate.store') }}" class="mt-4 grid gap-4 card p-5 sm:grid-cols-2" novalidate>
        @csrf
        @foreach ([['run_name', 'text', false, null], ['payment_terms_days', 'number', true, 15], ['period_start', 'date', true, null], ['period_end', 'date', true, now()->format('Y-m-d')]] as [$name, $type, $required, $default])
            <div>
                <label for="{{ $name }}" class="label">{{ __('resources.payroll-runs.fields.'.$name) }}@if ($required)<span class="text-red-600" aria-hidden="true"> *</span>@endif</label>
                <input id="{{ $name }}" name="{{ $name }}" type="{{ $type }}" @required($required) value="{{ old($name, $default) }}" class="input {{ $errors->has($name) ? 'input-invalid' : '' }}" @if ($errors->has($name)) aria-invalid="true" aria-describedby="{{ $name }}-error" @endif>
                @error($name)<p id="{{ $name }}-error" class="field-error">{{ $message }}</p>@enderror
            </div>
        @endforeach
        <div class="sm:col-span-2">
            <label for="period_id" class="label">{{ __('resources.payroll-runs.fields.period_id') }}</label>
            <select id="period_id" name="period_id" class="input">
                <option value="">—</option>
                @foreach ($periods as $p)<option value="{{ $p->id }}" @selected(old('period_id') === $p->id)>{{ $p->period_name }}</option>@endforeach
            </select>
        </div>
        <div class="flex justify-end gap-2 sm:col-span-2">
            <a href="{{ route('payroll-runs.index') }}" class="btn btn-secondary">{{ __('crud.actions.cancel') }}</a>
            <button type="submit" class="btn btn-primary">{{ __('finance.payroll.generate_submit') }}</button>
        </div>
    </form>
@endsection
