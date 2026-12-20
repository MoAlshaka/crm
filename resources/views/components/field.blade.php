@props(['label' => null, 'name' => null, 'error' => null, 'hint' => null, 'required' => false])
<div class="space-y-1">
    @if ($label)
        <label @if ($name) for="{{ $name }}" @endif class="label">
            {{ $label }}@if ($required)<span class="text-rose-500"> *</span>@endif
        </label>
    @endif
    {{ $slot }}
    @if ($error)
        <p class="error-text">{{ $error }}</p>
    @elseif ($hint)
        <p class="hint">{{ $hint }}</p>
    @endif
</div>
