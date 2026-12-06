@extends('layouts.app')
@section('title', __('reports.title'))
@section('content')
    <h1 class="page-title">{{ __('reports.title') }}</h1>
    @if ($slugs === [])<p class="mt-4 card p-6 text-sm text-slate-500">{{ __('reports.none') }}</p>@else
        <ul class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">@foreach ($slugs as $s)<li><a href="{{ route('reports.show', $s) }}" class="block card p-4 hover:border-brand-600"><p class="font-medium">{{ __('reports.titles.'.$s) }}</p><p class="mt-1 text-sm text-slate-500">{{ __('reports.descriptions.'.$s) }}</p></a></li>@endforeach</ul>
    @endif
@endsection
