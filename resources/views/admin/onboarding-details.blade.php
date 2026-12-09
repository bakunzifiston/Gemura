@php
    $m = $details['meta'];
    $looks = [
        1 => ['building', 'bg-brand-50 text-brand-700', 'border-l-brand-600'],
        2 => ['drop', 'bg-sky-50 text-sky-700', 'border-l-sky-500'],
        3 => ['truck', 'bg-amber-50 text-amber-700', 'border-l-amber-500'],
        4 => ['scale', 'bg-cyan-50 text-cyan-700', 'border-l-cyan-500'],
        5 => ['users', 'bg-violet-50 text-violet-700', 'border-l-violet-500'],
        6 => ['wallet', 'bg-rose-50 text-rose-700', 'border-l-rose-500'],
        7 => ['clipboard', 'bg-teal-50 text-teal-700', 'border-l-teal-500'],
    ];
@endphp
<div class="grid gap-4">
    @if ($m['decision'])<p class="card flex items-center gap-2 border-l-4 border-l-brand-600 px-5 py-3 text-sm text-slate-600"><x-ui.icon name="shield" class="size-5 text-brand-700" />{{ __('admin.decision') }}: <span class="font-semibold text-slate-900">{{ $m['decision'] }}</span>@if ($m['pass_count'] !== null) ({{ $m['pass_count'] }}/{{ count(config('mcc_onboarding.assessment')) }})@endif @if ($m['gaps']) · <span class="text-slate-500">{{ $m['gaps'] }}</span>@endif</p>@endif
    @foreach ($details['sections'] as $section)
        @php([$icon, $chip, $edge] = $looks[$section['step'] ?? 0] ?? ['file', 'bg-slate-100 text-slate-600', 'border-l-slate-400'])
        <section class="card overflow-hidden border-l-4 {{ $edge }}">
            <h3 class="flex items-center gap-2.5 border-b border-slate-200 bg-slate-50 px-5 py-2.5 text-sm font-semibold text-slate-800"><span class="flex size-7 items-center justify-center rounded-lg {{ $chip }}"><x-ui.icon :name="$icon" class="size-4" /></span>{{ $section['title'] }}</h3>
            <dl class="grid gap-x-6 gap-y-4 p-5 text-sm sm:grid-cols-2">
                @foreach ($section['rows'] as $row)
                    <div class="min-w-0"><dt class="text-xs text-slate-500">{{ $row['label'] }}</dt>
                        <dd class="text-slate-900">@forelse ($row['lines'] as $line)<span class="block break-words">{{ $line }}</span>@empty<span class="text-slate-400">—</span>@endforelse</dd></div>
                @endforeach
            </dl>
        </section>
    @endforeach
</div>
