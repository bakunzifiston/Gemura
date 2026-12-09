            @php([$group, $key, $type] = $field)
            @php($label = __('mcc_wizard.q.'.$key))
            @php($req = $wizard->isRequired($field, $draft))
            @php($val = $wizard->value($draft, $group, $key, in_array($type, ['multi', 'tanks', 'ranking', 'assessment'], true) ? [] : ''))
            <div class="{{ in_array($type, ['textarea', 'multi', 'tanks', 'ranking', 'location', 'assessment'], true) ? 'sm:col-span-2' : '' }}">
                @if ($type === 'location')
                    <fieldset x-data="locationCascade('{{ route('platform.onboarding.locations') }}', @js($draft['section1Location'] ?? []))" class="grid gap-3 sm:grid-cols-5">
                        <legend class="label mb-1">{{ $label }} <span class="text-red-600">*</span></legend>
                        @foreach (\App\Services\Admin\MccOnboardingWizard::LEVELS as $i => $level)
                            <div><label class="label text-xs text-slate-500" for="loc-{{ $level }}">{{ __('mcc_wizard.location_levels.'.$level) }}</label>
                                <select id="loc-{{ $level }}" name="{{ $group }}[{{ $level }}]" x-model="selected.{{ $level }}" @change="changed({{ $i }})" class="input">
                                    <option value="">{{ __('mcc_wizard.select') }}</option>
                                    <template x-for="o in options.{{ $level }}" :key="o.id"><option :value="o.id" x-text="o.name" :selected="o.id === selected.{{ $level }}"></option></template>
                                </select></div>
                        @endforeach
                        @php($legacy = collect(\App\Services\Admin\MccOnboardingWizard::LEVELS)->map(fn ($l) => $draft['section1Location'][$l] ?? '')->filter(fn ($v) => $v !== '' && ! preg_match('/^[0-9a-f-]{36}$/i', $v)))
                        @if ($legacy->isNotEmpty())<p class="text-xs text-slate-500 sm:col-span-5">{{ __('mcc_wizard.saved_as', ['place' => $legacy->implode(' › ')]) }}</p>@endif
                    </fieldset>
                @elseif ($type === 'tanks')
                    <fieldset><legend class="label mb-1">{{ $label }}@if ($req) <span class="text-red-600">*</span>@endif</legend>
                        <div class="grid gap-2">
                            @for ($i = 0; $i < 5; $i++)
                                @php($row = $val[$i] ?? [])
                                <div class="grid gap-2 sm:grid-cols-4">
                                    <input name="{{ $group }}[{{ $key }}][{{ $i }}][tankNumber]" value="{{ $row['tankNumber'] ?? 'Tank '.($i + 1) }}" class="input" aria-label="{{ __('mcc_wizard.tank_number') }} {{ $i + 1 }}" placeholder="{{ __('mcc_wizard.tank_number') }}">
                                    <input name="{{ $group }}[{{ $key }}][{{ $i }}][capacityLitres]" value="{{ $row['capacityLitres'] ?? '' }}" inputmode="decimal" class="input" aria-label="{{ __('mcc_wizard.capacity') }} {{ $i + 1 }}" placeholder="{{ __('mcc_wizard.capacity') }}">
                                    <input name="{{ $group }}[{{ $key }}][{{ $i }}][yearOrAge]" value="{{ $row['yearOrAge'] ?? '' }}" inputmode="decimal" class="input" aria-label="{{ __('mcc_wizard.age') }} {{ $i + 1 }}" placeholder="{{ __('mcc_wizard.age') }}">
                                    <select name="{{ $group }}[{{ $key }}][{{ $i }}][condition]" class="input" aria-label="{{ __('mcc_wizard.condition') }} {{ $i + 1 }}"><option value="">{{ __('mcc_wizard.condition') }}</option>@foreach ($field['conditions'] as $c)<option value="{{ $c }}" @selected(($row['condition'] ?? '') === $c)>{{ $c }}</option>@endforeach</select>
                                </div>
                            @endfor
                        </div></fieldset>
                @elseif ($type === 'multi')
                    <fieldset><legend class="label mb-1">{{ $label }}@if ($req) <span class="text-red-600">*</span>@endif</legend>
                        <div class="grid gap-2 sm:grid-cols-2">@foreach ($field['options'] as $o)<label class="flex items-center gap-2 rounded-lg border border-slate-200 px-3 py-2 text-sm hover:border-brand-300 has-[:checked]:border-brand-500 has-[:checked]:bg-brand-50"><input type="checkbox" name="{{ $group }}[{{ $key }}][]" value="{{ $o }}" @checked(in_array($o, $val, true)) class="size-4 rounded border-slate-300"> {{ $o }}</label>@endforeach</div></fieldset>
                @elseif ($type === 'ranking')
                    <fieldset><legend class="label mb-1">{{ $label }}</legend>
                        <div class="grid gap-2 sm:grid-cols-2">@foreach ($field['options'] as $o)<label class="flex items-center justify-between gap-3 rounded-lg border border-slate-200 px-3 py-2 text-sm"><span>{{ $o }}</span><select name="{{ $group }}[{{ $key }}][{{ $o }}]" class="input input-sm w-24"><option value="">-</option>@foreach (['1', '2', '3'] as $r)<option value="{{ $r }}" @selected(($val[$o] ?? '') === $r)>{{ $r }}</option>@endforeach</select></label>@endforeach</div></fieldset>
                @elseif ($type === 'assessment')
                    <fieldset><legend class="label mb-1">{{ $label }} <span class="text-red-600">*</span></legend>
                        <div class="divide-y divide-slate-100 rounded-lg border border-slate-200">@foreach (config('mcc_onboarding.assessment') as $c)<div class="flex flex-wrap items-center justify-between gap-3 px-3 py-2 text-sm"><span>{{ __('mcc_wizard.criteria.'.$c) }}</span><span class="flex gap-4">@foreach (['pass', 'fail'] as $r)<label class="flex items-center gap-1.5"><input type="radio" name="{{ $group }}[{{ $key }}][{{ $c }}]" value="{{ $r }}" @checked(($val[$c] ?? '') === $r)> {{ __('mcc_wizard.'.$r) }}</label>@endforeach</span></div>@endforeach</div>
                        <p class="mt-3 rounded-lg bg-slate-100 px-3 py-2 text-sm font-medium">{{ __('mcc_wizard.result', ['decision' => $result['decision'], 'count' => $result['pass_count'], 'total' => count(config('mcc_onboarding.assessment'))]) }}</p>
                        <p class="text-xs text-slate-500">{{ __('mcc_wizard.rule', ['pass' => config('mcc_onboarding.decision.pass_at'), 'cond' => config('mcc_onboarding.decision.conditional_at')]) }}</p></fieldset>
                @else
                    <label for="f-{{ $key }}" class="label">{{ $label }}@if ($req) <span class="text-red-600">*</span>@endif</label>
                    @if ($type === 'select')
                        <select id="f-{{ $key }}" name="{{ $group }}[{{ $key }}]" class="input"><option value="">{{ __('mcc_wizard.select') }}</option>@foreach ($field['options'] as $o)<option value="{{ $o }}" @selected($val === $o)>{{ $o }}</option>@endforeach</select>
                    @elseif ($type === 'textarea')
                        <textarea id="f-{{ $key }}" name="{{ $group }}[{{ $key }}]" rows="2" maxlength="1000" class="input">{{ $val }}</textarea>
                    @else
                        <input id="f-{{ $key }}" name="{{ $group }}[{{ $key }}]" value="{{ $val }}" @if ($key === 'managerIdNumber' && isset($maskedId)) placeholder="{{ $maskedId }} ({{ __('mcc_wizard.leave_blank') }})" autocomplete="off" @endif @if ($type === 'number') inputmode="decimal" @elseif ($type === 'email') type="email" @endif class="input">
                    @endif
                @endif
            </div>
