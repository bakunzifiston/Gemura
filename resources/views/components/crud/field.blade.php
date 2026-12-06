@props(['resource', 'field', 'record' => null, 'presenter', 'prefill' => []])
@php
    $id = 'field-'.$field->key;
    $label = $presenter->label($resource, $field);
    $current = old($field->key, $prefill[$field->key] ?? $field->formValue($record));
    $hasError = $errors->has($field->key);
    $input = 'input'.($hasError ? ' input-invalid' : '');
    $describedBy = $hasError ? $id.'-error' : null;
@endphp
<div class="{{ in_array($field->type, ['textarea', 'enum_array']) ? 'sm:col-span-2' : '' }}">
    <label for="{{ $id }}" class="label">
        {{ $label }}@if ($field->required)<span class="text-red-600" aria-hidden="true"> *</span>@endif
    </label>

    @switch($field->type)
        @case('textarea')
            <textarea id="{{ $id }}" name="{{ $field->key }}" rows="3" class="{{ $input }}" @required($field->required) @if ($describedBy) aria-describedby="{{ $describedBy }}" aria-invalid="true" @endif>{{ $current }}</textarea>
            @break
        @case('json')
            <textarea id="{{ $id }}" name="{{ $field->key }}" rows="4" spellcheck="false" class="{{ $input }} font-mono" @if ($describedBy) aria-describedby="{{ $describedBy }}" aria-invalid="true" @endif>{{ $current }}</textarea>
            @break
        @case('boolean')
            <input type="hidden" name="{{ $field->key }}" value="0">
            <input id="{{ $id }}" name="{{ $field->key }}" type="checkbox" value="1" class="checkbox mt-2" @checked((bool) $current)>
            @break
        @case('integer')
            <input id="{{ $id }}" name="{{ $field->key }}" type="number" step="1" inputmode="numeric" value="{{ $current }}" class="{{ $input }}" @required($field->required) @if ($describedBy) aria-describedby="{{ $describedBy }}" aria-invalid="true" @endif>
            @break
        @case('decimal')
            <input id="{{ $id }}" name="{{ $field->key }}" type="number" step="{{ 1 / 10 ** $field->config['scale'] }}" inputmode="decimal" value="{{ $current }}" class="{{ $input }}" @required($field->required) @if ($describedBy) aria-describedby="{{ $describedBy }}" aria-invalid="true" @endif>
            @break
        @case('date')
            <input id="{{ $id }}" name="{{ $field->key }}" type="date" value="{{ $current }}" class="{{ $input }}" @required($field->required) @if ($describedBy) aria-describedby="{{ $describedBy }}" aria-invalid="true" @endif>
            @break
        @case('datetime')
            <input id="{{ $id }}" name="{{ $field->key }}" type="datetime-local" value="{{ $current }}" class="{{ $input }}" @required($field->required) @if ($describedBy) aria-describedby="{{ $describedBy }}" aria-invalid="true" @endif>
            @break
        @case('enum')
            <select id="{{ $id }}" name="{{ $field->key }}" class="{{ $input }}" @required($field->required) @if ($describedBy) aria-describedby="{{ $describedBy }}" aria-invalid="true" @endif>
                @unless ($field->required)<option value="">—</option>@endunless
                @foreach ($presenter->enumOptions($field) as $value => $text)
                    <option value="{{ $value }}" @selected((string) $current === (string) $value)>{{ $text }}</option>
                @endforeach
            </select>
            @break
        @case('choice')
            <select id="{{ $id }}" name="{{ $field->key }}" class="{{ $input }}" @required($field->required) @if ($describedBy) aria-describedby="{{ $describedBy }}" aria-invalid="true" @endif>
                @unless ($field->required)<option value="">—</option>@endunless
                @foreach ($presenter->choiceOptions($field) as $value => $text)
                    <option value="{{ $value }}" @selected((string) $current === (string) $value)>{{ $text }}</option>
                @endforeach
            </select>
            @break
        @case('enum_array')
            <div class="mt-1 flex flex-wrap gap-4" role="group" aria-labelledby="{{ $id }}">
                @foreach ($presenter->enumOptions($field) as $value => $text)
                    <label class="inline-flex items-center gap-2 text-sm">
                        <input type="checkbox" name="{{ $field->key }}[]" value="{{ $value }}" class="checkbox" @checked(in_array($value, (array) $current, true))>
                        {{ $text }}
                    </label>
                @endforeach
            </div>
            @break
        @case('relation')
            <select id="{{ $id }}" name="{{ $field->key }}" class="{{ $input }}" @required($field->required)
                    @if ($field->config['dependsOn']) data-depends-on="field-{{ $field->config['dependsOn'] }}" @endif
                    @if ($describedBy) aria-describedby="{{ $describedBy }}" aria-invalid="true" @endif>
                @unless ($field->required)<option value="">—</option>@endunless
                @foreach ($presenter->relationOptions($field) as $option)
                    <option value="{{ $option['id'] }}" @if ($option['parent']) data-parent="{{ $option['parent'] }}" @endif @selected((string) $current === $option['id'])>{{ $option['label'] }}</option>
                @endforeach
            </select>
            @break
        @default
            <input id="{{ $id }}" name="{{ $field->key }}" type="text" maxlength="{{ $field->config['max'] ?? 255 }}" value="{{ $current }}" class="{{ $input }}" @required($field->required) @if ($describedBy) aria-describedby="{{ $describedBy }}" aria-invalid="true" @endif>
    @endswitch

    @error($field->key)<p id="{{ $id }}-error" class="field-error">{{ $message }}</p>@enderror
    @error($field->key.'.*')<p class="field-error">{{ $message }}</p>@enderror
</div>
