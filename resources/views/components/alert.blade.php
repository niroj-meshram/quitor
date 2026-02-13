@props([
    'type' => 'success',
    'message',
])

@php
    $classes = match($type) {
        'success' => 'bg-green-50 dark:bg-green-900/20 border-green-200 dark:border-green-800 text-green-800 dark:text-green-200',
        'error' => 'bg-[#fff2f2] dark:bg-[#1D0002] border-[#f53003]/30 dark:border-[#FF4433]/30 text-[#f53003] dark:text-[#FF4433]',
        default => 'bg-[#e3e3e0] dark:bg-[#3E3E3A] border-[#19140035] dark:border-[#3E3E3A] text-[#1b1b18] dark:text-[#EDEDEC]',
    };
@endphp

<div {{ $attributes->merge(['class' => "rounded-sm border p-4 text-sm {$classes}", 'role' => 'alert']) }}>
    {{ $message }}
</div>
