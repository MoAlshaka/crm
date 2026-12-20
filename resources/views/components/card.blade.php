@props(['title' => null])
<div {{ $attributes->merge(['class' => 'card']) }}>
    @if ($title || ! $headerSlot ?? false)
        @if ($title)
            <div class="card-header">
                <h2 class="card-title">{{ $title }}</h2>
                @isset($actions){{ $actions }}@endisset
            </div>
        @endif
    @endif
    {{ $slot }}
</div>
