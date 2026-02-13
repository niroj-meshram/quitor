@extends('layouts.dashboard')

@section('title', 'Dashboard - ' . config('app.name'))

@section('content')
<x-page-heading title="Queue Dashboard" />

{{-- Stat cards: Pending, Failed, Processed (responsive grid) --}}
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 sm:gap-6 mb-8">
    <x-stat-card
        title="Pending"
        :value="$stats['pending']"
    />
    <x-stat-card
        title="Processing"
        :value="$stats['processing']"
    />
    <x-stat-card
        title="Failed"
        :value="$stats['failed']"
        :href="route('failed-jobs.index')"
        subtitle="View & retry →"
        :accent="true"
    />
    <x-stat-card
        title="Processed (est.)"
        :value="$stats['processed_estimate']"
    />
</div>

{{-- Queues breakdown --}}
@if($stats['queues']->isNotEmpty())
<x-card title="By queue" class="mb-8">
    <ul class="space-y-3">
        @foreach($stats['queues'] as $row)
        <li class="flex flex-wrap items-center justify-between gap-2 text-sm text-[#1b1b18] dark:text-[#EDEDEC] py-2 border-b border-[#e3e3e0] dark:border-[#3E3E3A] last:border-0 last:pb-0 first:pt-0">
            <span class="font-medium">{{ $row->queue }}</span>
            <span class="text-[#706f6c] dark:text-[#A1A09A]">pending: {{ $row->pending }} · processing: {{ $row->processing }}</span>
        </li>
        @endforeach
    </ul>
</x-card>
@endif

{{-- Charts: Failed jobs over time, Success vs Failure --}}
<x-card title="Queue insights" class="mb-8">
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div>
            <h3 class="text-sm font-medium mb-2">Failed jobs (last 14 days)</h3>
            <div class="w-full h-72"> <!-- larger fixed height so Chart.js can size correctly -->
                <canvas id="failedOverTimeChart" style="width:100%;height:100%;display:block;"></canvas>
            </div>
        </div>
        <div>
            <h3 class="text-sm font-medium mb-2">Success vs Failure (total)</h3>
            <div class="w-full h-64 flex items-center justify-center"> <!-- larger center doughnut -->
                <canvas id="successFailureChart" style="width:100%;height:100%;max-width:420px;max-height:420px;display:block;"></canvas>
            </div>
        </div>
    </div>
</x-card>

@push('styles')
    {{-- small inline styles if needed for responsive canvas --}}
    <style>
        #failedOverTimeChart, #successFailureChart { max-width: 100%; }
    </style>
@endpush

@push('scripts')
    <script>
        (function () {
            // Chart data provided by DashboardService via $stats['charts']
            const charts = @json($stats['charts'] ?? []);

            // Wait for Chart global (registered in resources/js/app.js via Vite)
            const ensureChart = () => typeof window.Chart !== 'undefined';

            const init = () => {
                if (!ensureChart()) {
                    // If Chart not ready yet, try again shortly
                    return setTimeout(init, 150);
                }

                // Keep references so we can resize later
                let failedChart = null;
                let sfChart = null;

                // Failed over time line chart
                const failedCtx = document.getElementById('failedOverTimeChart');
                if (failedCtx && charts.failed_over_time) {
                    failedChart = new Chart(failedCtx, {
                        type: 'line',
                        data: {
                            labels: charts.failed_over_time.labels,
                            datasets: [{
                                label: 'Failed jobs',
                                data: charts.failed_over_time.data,
                                borderColor: '#ef4444',
                                backgroundColor: 'rgba(239,68,68,0.08)',
                                fill: true,
                                tension: 0.2,
                                pointRadius: 3,
                            }]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            scales: {
                                x: { display: true },
                                y: { beginAtZero: true, ticks: { precision:0 } }
                            }
                        }
                    });
                }

                // Success vs Failure doughnut chart
                const sfCtx = document.getElementById('successFailureChart');
                if (sfCtx && charts.success_failure) {
                    const data = [charts.success_failure.success || 0, charts.success_failure.failed || 0];
                    sfChart = new Chart(sfCtx, {
                        type: 'doughnut',
                        data: {
                            labels: ['Success (est.)', 'Failed'],
                            datasets: [{
                                data: data,
                                backgroundColor: ['#10b981', '#ef4444'],
                                hoverOffset: 6
                            }]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                        }
                    });
                }

                // Use ResizeObserver on chart containers to trigger chart.resize() when layout changes
                try {
                    const ro = new ResizeObserver(() => {
                        if (failedChart && typeof failedChart.resize === 'function') {
                            failedChart.resize();
                        }
                        if (sfChart && typeof sfChart.resize === 'function') {
                            sfChart.resize();
                        }
                    });

                    if (failedCtx && failedCtx.parentElement) ro.observe(failedCtx.parentElement);
                    if (sfCtx && sfCtx.parentElement) ro.observe(sfCtx.parentElement);
                } catch (e) {
                    // ResizeObserver not supported - fallback to window resize
                    window.addEventListener('resize', () => {
                        if (failedChart && typeof failedChart.resize === 'function') {
                            failedChart.resize();
                        }
                        if (sfChart && typeof sfChart.resize === 'function') {
                            sfChart.resize();
                        }
                    });
                }
            };

            init();
        })();
    </script>
@endpush
@endsection
