@props([
    'title',
    'value',
    'href' => null,
    'subtitle' => null,
    'accent' => false,
])

@php
    $valueClass = $accent
        ? 'text-[#f53003] dark:text-[#FF4433]'
        : 'text-[#1b1b18] dark:text-[#EDEDEC]';
    $baseClass = 'rounded-lg p-4 sm:p-6 transition-opacity ' . ($href ? 'hover:opacity-90 block' : '');
    $cardClass = 'bg-white dark:bg-[#161615] shadow-[inset_0px_0px_0px_1px_rgba(26,26,0,0.16)] dark:shadow-[inset_0px_0px_0px_1px_#fffaed2d] ' . $baseClass;
@endphp

@if($href)
<a href="{{ $href }}" {{ $attributes->merge(['class' => $cardClass]) }}>
@else
<div {{ $attributes->merge(['class' => $cardClass]) }}>
@endif
    <p class="text-sm text-[#706f6c] dark:text-[#A1A09A] mb-1">{{ $title }}</p>
    <p class="text-2xl sm:text-3xl font-medium {{ $valueClass }}">{{ $value }}</p>
    @if($subtitle)
        <p class="text-xs text-[#706f6c] dark:text-[#A1A09A] mt-2">{{ $subtitle }}</p>
    @endif
@if($href)
</a>
@else
</div>
@endif
