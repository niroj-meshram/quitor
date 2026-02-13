@extends('layouts.app')

@section('title', 'Registration complete - ' . config('app.name'))

@section('content')
<div class="w-full max-w-md">
    <div class="bg-white dark:bg-[#161615] shadow-[inset_0px_0px_0px_1px_rgba(26,26,0,0.16)] dark:shadow-[inset_0px_0px_0px_1px_#fffaed2d] rounded-lg p-8 text-center">
        <div class="inline-flex items-center justify-center w-12 h-12 rounded-full bg-green-100 dark:bg-green-900/30 text-green-600 dark:text-green-400 mb-4">
            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
            </svg>
        </div>
        <h1 class="text-xl font-medium text-[#1b1b18] dark:text-[#EDEDEC] mb-2">You're all set</h1>
        <p class="text-sm text-[#706f6c] dark:text-[#A1A09A] mb-6">
            {{ session('success') }}
        </p>
        <p class="text-xs text-[#706f6c] dark:text-[#A1A09A] mb-6">
            The welcome email is sent by a queue job. If the worker is running, it will arrive shortly. With <code class="bg-[#e3e3e0] dark:bg-[#3E3E3A] px-1 rounded">MAIL_MAILER=log</code> you can see it in <code class="bg-[#e3e3e0] dark:bg-[#3E3E3A] px-1 rounded">storage/logs/laravel.log</code>.
        </p>
        <a href="{{ url('/') }}" class="inline-block px-5 py-2.5 rounded-sm font-medium text-white bg-[#1b1b18] dark:bg-[#eeeeec] dark:text-[#1C1C1A] border border-[#1b1b18] dark:border-[#eeeeec] hover:bg-black dark:hover:bg-white dark:hover:border-white transition-colors">
            Back to home
        </a>
    </div>
</div>
@endsection
