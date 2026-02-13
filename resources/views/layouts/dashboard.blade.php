<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Dashboard - ' . config('app.name'))</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=instrument-sans:400,500,600" rel="stylesheet" />
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @endif
    @stack('styles')
</head>
<body class="bg-[#FDFDFC] dark:bg-[#0a0a0a] text-[#1b1b18] dark:text-[#EDEDEC] min-h-screen flex flex-col antialiased">
    {{-- Dashboard header --}}
    <header class="sticky top-0 z-10 border-b border-[#e3e3e0] dark:border-[#3E3E3A] bg-[#FDFDFC] dark:bg-[#0a0a0a]/95 backdrop-blur supports-[backdrop-filter]:bg-[#FDFDFC]/90 dark:supports-[backdrop-filter]:bg-[#0a0a0a]/90">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex items-center justify-between h-14 sm:h-16">
                <a href="{{ route('dashboard') }}" class="font-medium text-[#1b1b18] dark:text-[#EDEDEC] hover:opacity-80 transition-opacity">
                    {{ config('app.name') }}
                </a>
                <nav class="flex items-center gap-2 sm:gap-4">
                    <a href="{{ route('dashboard') }}" class="text-sm px-3 py-2 rounded-sm text-[#706f6c] dark:text-[#A1A09A] hover:text-[#1b1b18] dark:hover:text-[#EDEDEC] hover:bg-[#e3e3e0]/50 dark:hover:bg-[#3E3E3A]/50 transition-colors {{ request()->routeIs('dashboard') ? 'font-medium text-[#1b1b18] dark:text-[#EDEDEC] bg-[#e3e3e0]/30 dark:bg-[#3E3E3A]/30' : '' }}">
                        Dashboard
                    </a>
                    <a href="{{ route('failed-jobs.index') }}" class="text-sm px-3 py-2 rounded-sm text-[#706f6c] dark:text-[#A1A09A] hover:text-[#1b1b18] dark:hover:text-[#EDEDEC] hover:bg-[#e3e3e0]/50 dark:hover:bg-[#3E3E3A]/50 transition-colors {{ request()->routeIs('failed-jobs.*') ? 'font-medium text-[#1b1b18] dark:text-[#EDEDEC] bg-[#e3e3e0]/30 dark:bg-[#3E3E3A]/30' : '' }}">
                        Failed jobs
                    </a>
                    <a href="{{ url('/register') }}" class="text-sm px-3 py-2 rounded-sm border border-[#19140035] dark:border-[#3E3E3A] hover:border-[#1915014a] dark:hover:border-[#62605b] transition-colors">
                        Register
                    </a>
                </nav>
            </div>
        </div>
    </header>

    {{-- Main content --}}
    <main class="flex-1 w-full max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-8">
        @yield('content')
    </main>
    @stack('scripts')
</body>
</html>
