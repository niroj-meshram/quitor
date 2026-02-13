@props([
    'title' => null,
])

<div {{ $attributes->merge(['class' => 'bg-white dark:bg-[#161615] shadow-[inset_0px_0px_0px_1px_rgba(26,26,0,0.16)] dark:shadow-[inset_0px_0px_0px_1px_#fffaed2d] rounded-lg p-4 sm:p-6']) }}>
    @if($title)
        <h2 class="text-lg font-medium text-[#1b1b18] dark:text-[#EDEDEC] mb-4">{{ $title }}</h2>
    @endif
    {{ $slot }}
</div>
