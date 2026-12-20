@props(['color' => 'slate'])
<span {{ $attributes->merge(['class' => 'badge-'.$color]) }}>{{ $slot }}</span>
