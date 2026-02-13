@extends('layouts.dashboard')

@section('title', 'Failed Jobs - ' . config('app.name'))

@section('content')
<div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
    <x-page-heading title="Failed Jobs" />
    <div class="flex flex-wrap gap-2 -mt-2 sm:mt-0">
        @if($failedJobs->isNotEmpty())
        <form action="{{ route('failed-jobs.retry-all') }}" method="POST" class="inline">
            @csrf
            <button type="submit" class="px-4 py-2 text-sm bg-[#1b1b18] dark:bg-[#eeeeec] dark:text-[#1C1C1A] text-white rounded-sm hover:opacity-90 transition-opacity">
                Retry all
            </button>
        </form>
        <form action="{{ route('failed-jobs.destroy-all') }}" method="POST" class="inline" onsubmit="return confirm('Delete all failed jobs?');">
            @csrf
            <button type="submit" class="px-4 py-2 text-sm border border-[#f53003] dark:border-[#FF4433] text-[#f53003] dark:text-[#FF4433] rounded-sm hover:bg-[#fff2f2] dark:hover:bg-[#1D0002] transition-colors">
                Delete all
            </button>
        </form>
        @endif
    </div>
</div>

@if(session('success'))
    <x-alert type="success" :message="session('success')" class="mb-6" />
@endif

@if(session('error'))
    <x-alert type="error" :message="session('error')" class="mb-6" />
@endif

@if($failedJobs->isEmpty())
<x-card class="text-center py-12 text-[#706f6c] dark:text-[#A1A09A]">
    No failed jobs.
</x-card>
@else
<x-card class="p-0 overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-sm text-left text-[#1b1b18] dark:text-[#EDEDEC]">
            <thead class="border-b border-[#e3e3e0] dark:border-[#3E3E3A] bg-[#FDFDFC] dark:bg-[#0a0a0a]">
                <tr>
                    <th class="px-4 py-3 font-medium">Queue</th>
                    <th class="px-4 py-3 font-medium">Connection</th>
                    <th class="px-4 py-3 font-medium">Failed at</th>
                    <th class="px-4 py-3 font-medium max-w-[12rem]">Exception</th>
                    <th class="px-4 py-3 font-medium text-right">Actions</th>
                </tr>
            </thead>
            <tbody>
                @foreach($failedJobs as $job)
                <tr class="border-b border-[#e3e3e0] dark:border-[#3E3E3A] last:border-0 hover:bg-[#FDFDFC] dark:hover:bg-[#0a0a0a]/50 transition-colors">
                    <td class="px-4 py-3">{{ $job->queue }}</td>
                    <td class="px-4 py-3">{{ $job->connection }}</td>
                    <td class="px-4 py-3 whitespace-nowrap">{{ \Carbon\Carbon::parse($job->failed_at)->format('Y-m-d H:i:s') }}</td>
                    <td class="px-4 py-3 max-w-[12rem] truncate text-[#706f6c] dark:text-[#A1A09A]" title="{{ Str::limit($job->exception, 200) }}">
                        {{ Str::limit($job->exception, 60) }}
                    </td>
                    <td class="px-4 py-3 text-right whitespace-nowrap">
                        <form action="{{ route('failed-jobs.retry') }}" method="POST" class="inline mr-2">
                            @csrf
                            <input type="hidden" name="uuid" value="{{ $job->uuid }}">
                            <button type="submit" class="text-[#f53003] dark:text-[#FF4433] hover:underline">
                                Retry
                            </button>
                        </form>
                        <form action="{{ route('failed-jobs.destroy') }}" method="POST" class="inline" onsubmit="return confirm('Delete this failed job?');">
                            @csrf
                            <input type="hidden" name="id" value="{{ $job->id }}">
                            <button type="submit" class="text-[#f53003] dark:text-[#FF4433] hover:underline">
                                Delete
                            </button>
                        </form>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</x-card>
@endif
@endsection
