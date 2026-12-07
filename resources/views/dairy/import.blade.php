@extends('layouts.app')
@section('title', __('dairy.import.title'))
@section('content')
    @php($listTitle = __('resources.supplier-relationships.title'))
    <x-ui.page-header :title="__('dairy.import.title')" :description="__('dairy.import.hint')" :crumbs="[[$listTitle, route('supplier-relationships.index')], [__('dairy.import.title'), null]]" />
    @include('dairy._relationship-tabs', ['tab' => 'import'])

    @error('file')<div role="alert" class="alert alert-danger mb-4"><x-ui.icon name="alert" class="mt-0.5 size-5 shrink-0" /><span>{{ $message }}</span></div>@enderror
    @error('token')<div role="alert" class="alert alert-danger mb-4"><x-ui.icon name="alert" class="mt-0.5 size-5 shrink-0" /><span>{{ $message }}</span></div>@enderror

    <div class="grid gap-6 lg:grid-cols-5">
        <section class="card lg:col-span-3" aria-labelledby="up">
            <div class="card-header"><h2 id="up" class="section-title">{{ __('dairy.import.upload') }}</h2></div>
            <form method="POST" action="{{ route('supplier-relationships.import.preview') }}" enctype="multipart/form-data" class="space-y-5 p-5">
                @csrf
                <fieldset>
                    <legend class="label">{{ __('dairy.import.kind') }}</legend>
                    <div class="mt-2 grid gap-3 sm:grid-cols-2">
                        @foreach ($kinds as $k)
                            <label class="flex cursor-pointer items-center gap-3 rounded-xl border border-slate-200 p-4 text-sm font-medium has-[:checked]:border-brand-600 has-[:checked]:bg-brand-50">
                                <input type="radio" name="kind" value="{{ $k }}" class="size-4 text-brand-700 focus:ring-brand-600" @checked(old('kind', $kinds[0] ?? '') === $k) required>
                                <x-ui.icon :name="$k === 'supplier' ? 'truck' : 'cart'" class="size-4 text-brand-700" />{{ __('dairy.import.kind_'.$k) }}
                            </label>
                        @endforeach
                    </div>
                </fieldset>
                <div>
                    <label for="file" class="label">{{ __('dairy.import.file') }}</label>
                    <input id="file" name="file" type="file" accept=".csv,.xlsx,text/csv" required class="file-input">
                    <p class="hint">{{ __('dairy.import.file_hint') }}</p>
                </div>
                <button class="btn btn-primary"><x-ui.icon name="check" class="size-4" />{{ __('dairy.import.check') }}</button>
            </form>
        </section>

        <section class="card lg:col-span-2" aria-labelledby="tp">
            <div class="card-header"><h2 id="tp" class="section-title">{{ __('dairy.import.templates') }}</h2></div>
            <div class="space-y-4 p-5">
                @foreach ($kinds as $k)
                    <div>
                        <p class="text-sm font-medium text-slate-900">{{ __('dairy.import.kind_'.$k) }}</p>
                        <div class="mt-2 flex flex-wrap gap-2">
                            <a href="{{ route('supplier-relationships.import.template', [$k, 'csv']) }}" class="btn btn-secondary btn-sm"><x-ui.icon name="download" class="size-4" />CSV</a>
                            <a href="{{ route('supplier-relationships.import.template', [$k, 'xlsx']) }}" class="btn btn-secondary btn-sm"><x-ui.icon name="download" class="size-4" />Excel</a>
                        </div>
                    </div>
                @endforeach
                <ul class="space-y-1.5 border-t border-slate-100 pt-4 text-sm text-slate-600">
                    @foreach (['rule_preview', 'rule_rows', 'rule_comment', 'rule_phone', 'rule_dup'] as $r)<li class="flex gap-2"><x-ui.icon name="check" class="mt-0.5 size-4 shrink-0 text-brand-600" />{{ __('dairy.import.'.$r) }}</li>@endforeach
                </ul>
            </div>
        </section>
    </div>

    <x-ui.card :title="__('dairy.import.columns')" :flush="true" class="mt-6">
        <div class="overflow-x-auto"><table class="table">
            <thead><tr><th scope="col">{{ __('dairy.import.col_name') }}</th><th scope="col">{{ __('dairy.import.col_for') }}</th><th scope="col">{{ __('dairy.import.col_notes') }}</th></tr></thead>
            <tbody>
                @foreach (['first_name' => 'both', 'last_name' => 'both', 'phone' => 'both', 'email' => 'both', 'national_id' => 'both', 'address' => 'both', 'price_per_liter' => 'both', 'cooperative_member' => 'supplier', 'bank_name' => 'supplier', 'bank_account_number' => 'supplier', 'type' => 'customer'] as $col => $for)
                    <tr><td class="font-mono text-xs">{{ $col }}</td><td>{{ __('dairy.import.for_'.$for) }}</td><td class="text-slate-600">{{ __('dairy.import.col.'.$col) }}</td></tr>
                @endforeach
            </tbody>
        </table></div>
    </x-ui.card>
@endsection
