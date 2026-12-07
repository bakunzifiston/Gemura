@php($tabs = ['new' => ['supplier-relationships.new', 'dairy.supplier_new.tab_new'], 'customer' => ['supplier-relationships.new-customer', 'dairy.customer_new.tab_new'], 'existing' => ['supplier-relationships.add', 'dairy.supplier_new.tab_existing'], 'import' => ['supplier-relationships.import', 'dairy.import.tab']])
<nav class="mb-6 inline-flex flex-wrap rounded-xl border border-slate-200 bg-white p-1 text-sm font-medium shadow-sm" aria-label="{{ __('dairy.supplier_new.tabs') }}">
    @foreach ($tabs as $key => [$route, $label])
        <a href="{{ route($route) }}" @if ($tab === $key) aria-current="page" @endif class="rounded-lg px-4 py-2 {{ $tab === $key ? 'bg-brand-700 text-white' : 'text-slate-600 hover:text-slate-900' }}">{{ __($label) }}</a>
    @endforeach
</nav>
