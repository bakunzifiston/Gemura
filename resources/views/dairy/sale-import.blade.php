@extends('layouts.app')
@section('title', __('dairy.sale_import.title'))
@section('content')
    @php($listTitle = __('resources.milk-sales.title'))
    <x-ui.page-header :title="__('dairy.sale_import.title')" :description="__('dairy.sale_import.hint')" :crumbs="[[$listTitle, route('milk-sales.index')], [__('dairy.sale_import.title'), null]]" />

    @error('file')<div role="alert" class="alert alert-danger mb-4"><x-ui.icon name="alert" class="mt-0.5 size-5 shrink-0" /><span>{{ $message }}</span></div>@enderror
    @error('token')<div role="alert" class="alert alert-danger mb-4"><x-ui.icon name="alert" class="mt-0.5 size-5 shrink-0" /><span>{{ $message }}</span></div>@enderror

    <div class="grid gap-6 lg:grid-cols-5">
        <section class="card lg:col-span-3" aria-labelledby="up">
            <div class="card-header"><h2 id="up" class="section-title">{{ __('dairy.import.upload') }}</h2></div>
            <form method="POST" action="{{ route('milk-sales.import.preview') }}" enctype="multipart/form-data" class="space-y-5 p-5">
                @csrf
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
                <div class="flex flex-wrap gap-2">
                    <a href="{{ route('milk-sales.import.template', 'csv') }}" class="btn btn-secondary btn-sm"><x-ui.icon name="download" class="size-4" />CSV</a>
                    <a href="{{ route('milk-sales.import.template', 'xlsx') }}" class="btn btn-secondary btn-sm"><x-ui.icon name="download" class="size-4" />Excel</a>
                </div>
                <ul class="space-y-1.5 border-t border-slate-100 pt-4 text-sm text-slate-600">
                    @foreach (['rule_preview', 'rule_rows', 'rule_comment', 'rule_phone', 'rule_each', 'rule_dup'] as $r)<li class="flex gap-2"><x-ui.icon name="check" class="mt-0.5 size-4 shrink-0 text-brand-600" />{{ __('dairy.sale_import.'.$r) }}</li>@endforeach
                </ul>
            </div>
        </section>
    </div>

    <x-ui.card :title="__('dairy.import.columns')" :flush="true" class="mt-6">
        <div class="overflow-x-auto"><table class="table">
            <thead><tr><th scope="col">{{ __('dairy.import.col_name') }}</th><th scope="col">{{ __('dairy.import.col_notes') }}</th></tr></thead>
            <tbody>
                @foreach (\App\Services\Dairy\MilkSaleImportService::COLUMNS as $col)
                    <tr><td class="font-mono text-xs">{{ $col }}</td><td class="text-slate-600">{{ __('dairy.sale_import.col.'.$col) }}</td></tr>
                @endforeach
            </tbody>
        </table></div>
    </x-ui.card>
@endsection
