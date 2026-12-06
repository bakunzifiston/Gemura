@extends('layouts.app')
@section('title', __('nav.bookmarks'))
@section('content')
    <h1 class="page-title">{{ __('nav.bookmarks') }}</h1>
    <div class="mt-4 space-y-3">@forelse ($posts as $post)@include('community._card', ['post' => $post])@empty<p class="card p-6 text-sm text-slate-500">{{ __('community.none_bookmarks') }}</p>@endforelse</div>
    <div class="mt-4">{{ $posts->links() }}</div>
@endsection
