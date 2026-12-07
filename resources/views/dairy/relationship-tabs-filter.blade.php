@php($tabs = ['' => [__('dairy.relationship.tab_all'), $extra['suppliers'] + $extra['customers']], 'supplier' => [__('dairy.relationship.tab_suppliers'), $extra['suppliers']], 'customer' => [__('dairy.relationship.tab_customers'), $extra['customers']]])
<nav class="mb-4 inline-flex flex-wrap rounded-xl border border-slate-200 bg-white p-1 text-sm font-medium shadow-sm" aria-label="{{ __('dairy.relationship.tabs_label') }}">
    @foreach ($tabs as $key => [$label, $count])
        @php($active = (string) ($extra['role'] ?? '') === (string) $key)
        <a href="{{ route($resource->routeName('index'), $key === '' ? [] : ['role' => $key]) }}" @if ($active) aria-current="page" @endif class="flex items-center gap-2 rounded-lg px-4 py-2 {{ $active ? 'bg-brand-700 text-white' : 'text-slate-600 hover:text-slate-900' }}">
            {{ $label }}<span class="rounded-full px-2 py-0.5 text-xs {{ $active ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-600' }}">{{ $count }}</span>
        </a>
    @endforeach
</nav>
