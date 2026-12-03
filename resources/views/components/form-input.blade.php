@props([
    'name',
    'label' => null,
    'type' => 'text',
    'value' => null,
    'required' => false,
    'help' => null,
    'errorKey' => null,
    'disabled' => false,
    'readonly' => false,
    'rows' => 3,
])

@php
    $dotKey = $errorKey ?? preg_replace('/\[([^\]]*)\]/', '.$1', rtrim($name, '[]'));
    $dotKey = trim(str_replace('..', '.', $dotKey), '.');
    $hasError = $errors->has($dotKey);
    $inputId = $attributes->get('id') ?? str_replace(['[', ']', '.'], '_', $name);
    $resolvedValue = in_array($type, ['password', 'file'], true) ? null : old($dotKey, $value);

    $controlClass = 'w-full rounded-lg border text-sm shadow-sm transition-colors focus:outline-none focus:ring-2 '
        . ($hasError
            ? 'border-red-500 text-red-900 focus:border-red-500 focus:ring-red-200'
            : 'border-slate-300 text-slate-800 focus:border-[#990000] focus:ring-red-100')
        . ($disabled ? ' bg-slate-100 text-slate-500 cursor-not-allowed' : ' bg-white');
@endphp

<div>
    @if ($label)
        <label for="{{ $inputId }}" class="block text-sm font-semibold text-slate-700 mb-1.5">
            {{ $label }}
            @if ($required)
                <span class="text-red-600">*</span>
            @endif
        </label>
    @endif

    @if ($type === 'textarea')
        <textarea
            id="{{ $inputId }}"
            name="{{ $name }}"
            rows="{{ $rows }}"
            @disabled($disabled)
            @readonly($readonly)
            @required($required)
            {{ $attributes->merge(['class' => $controlClass . ' px-3 py-2']) }}
        >{{ $resolvedValue }}</textarea>
    @elseif ($type === 'select')
        <select
            id="{{ $inputId }}"
            name="{{ $name }}"
            @disabled($disabled)
            @required($required)
            {{ $attributes->merge(['class' => $controlClass . ' px-3 py-2']) }}
        >
            {{ $slot }}
        </select>
    @elseif ($type === 'file')
        <input
            id="{{ $inputId }}"
            type="file"
            name="{{ $name }}"
            @disabled($disabled)
            @required($required)
            {{ $attributes->merge(['class' => $controlClass . ' px-3 py-1.5 file:mr-3 file:py-1 file:px-3 file:rounded-md file:border-0 file:text-xs file:font-semibold file:bg-red-50 file:text-[#990000] hover:file:bg-red-100']) }}
        >
    @else
        <input
            id="{{ $inputId }}"
            type="{{ $type }}"
            name="{{ $name }}"
            value="{{ $resolvedValue }}"
            @disabled($disabled)
            @readonly($readonly)
            @required($required)
            {{ $attributes->merge(['class' => $controlClass . ' px-3 py-2']) }}
        >
    @endif

    @if ($help)
        <p class="mt-1 text-xs text-slate-500">{{ $help }}</p>
    @endif

    @error($dotKey)
        <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
    @enderror
</div>
