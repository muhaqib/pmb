@php
    $key = $field['name'];
    $required = $field['required'] ?? false;
    $readonly = $readonly ?? false;
    $value = $readonly ? $stored : old($key, $stored);
    $type = $field['type'] ?? 'text';
@endphp
<div @class(['sm:col-span-2' => $field['full'] ?? false])>
    <label for="{{ $key }}" class="form-label">{{ $field['label'] }}{{ $required ? ' *' : '' }}</label>
    @if (isset($field['options']))
        <select id="{{ $key }}" name="{{ $key }}" class="form-input form-select" @required($required)
            @error($key) aria-invalid="true" aria-describedby="{{ $key }}-error" @enderror>
            <option value="">Pilih {{ strtolower($field['label']) }}</option>
            @foreach ($field['options'] as $option)
                <option value="{{ $option }}" @selected($value === $option)>{{ $option }}</option>
            @endforeach
        </select>
    @elseif ($type === 'textarea')
        <textarea id="{{ $key }}" name="{{ $key }}" class="form-input" rows="3" maxlength="{{ $field['maxlength'] }}"
            placeholder="{{ $field['placeholder'] ?? '' }}" @required($required)
            @error($key) aria-invalid="true" aria-describedby="{{ $key }}-error" @enderror>{{ $value }}</textarea>
    @else
        <input id="{{ $key }}" @unless($readonly) name="{{ $key }}" @endunless type="{{ $type }}"
            class="form-input" value="{{ $value }}" placeholder="{{ $field['placeholder'] ?? '' }}" @required($required) @readonly($readonly)
            @if(isset($field['digits'])) maxlength="{{ $field['digits'] }}" inputmode="numeric" pattern="[0-9]{{ '{' . $field['digits'] . '}' }}"
            @elseif(in_array($type, ['text', 'tel'], true)) maxlength="{{ $field['maxlength'] ?? 255 }}"
            @elseif($type === 'number') min="{{ $field['min'] }}" max="{{ $field['max'] }}"
            @endif
            @error($key) aria-invalid="true" aria-describedby="{{ $key }}-error" @enderror>
    @endif
    @error($key)<p class="text-error text-body-sm" id="{{ $key }}-error">{{ $message }}</p>@enderror
</div>
