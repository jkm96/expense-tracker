@props(['amount'])

<span {{ $attributes->merge(['class' => 'tabular-nums']) }}>{{ money($amount) }}</span>
