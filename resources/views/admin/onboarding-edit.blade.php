@extends('layouts.app')
@section('title', __('mcc_wizard.edit_info'))
@section('content')
    <nav class="text-sm text-slate-500"><a class="hover:underline" href="{{ route('platform.onboarding.index') }}">{{ __('admin.onboarding') }}</a> / <a class="hover:underline" href="{{ route('platform.onboarding.show', $s->id) }}">{{ $s->business_name }}</a></nav>
    <h1 class="page-title mt-1">{{ __('mcc_wizard.edit_info') }} <span class="text-sm font-normal text-slate-500">{{ $s->submission_code }}</span></h1>
    @error('draft')<p role="alert" class="mt-3 alert alert-danger">{{ $message }}</p>@enderror
    <form method="POST" action="{{ route('platform.onboarding.update', $s->id) }}" class="mt-4 grid max-w-4xl gap-4">@csrf @method('PUT')
        @foreach ($wizard->sections() as $step => $section)
            <section class="card overflow-hidden">
                <h2 class="border-b border-slate-200 bg-slate-50 px-5 py-3 text-base font-semibold text-slate-900">{{ $step }}. {{ __('mcc_wizard.sections.'.$step) }}</h2>
                <div class="grid gap-x-4 gap-y-4 p-5 sm:grid-cols-2">
                    @foreach ($section['fields'] as $field)
                        @include('admin.onboarding-field', ['field' => $field, 'draft' => $draft, 'wizard' => $wizard, 'result' => $result, 'maskedId' => $maskedId])
                    @endforeach
                </div>
            </section>
        @endforeach
        <div class="flex justify-end gap-2"><a href="{{ route('platform.onboarding.show', $s->id) }}" class="btn btn-ghost">{{ __('crud.actions.cancel') }}</a><button class="btn btn-primary">{{ __('mcc_wizard.save_changes') }}</button></div>
    </form>
@endsection
