{{-- Coloured dot with a text label (colour is never the only signal).
     pulse: animate the dot (e.g. for active items) --}}
@props(['color' => 'bg-green-500', 'pulse' => false, 'label' => null])

<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-1.5']) }}>
    <span class="relative flex h-2.5 w-2.5" aria-hidden="true">
        @if($pulse)
            <span class="absolute inline-flex h-full w-full animate-ping rounded-full opacity-75 {{ $color }}"></span>
        @endif
        <span class="relative inline-flex h-2.5 w-2.5 rounded-full {{ $color }}"></span>
    </span>
    @if($label)
        <span>{{ $label }}</span>
    @endif
</span>
