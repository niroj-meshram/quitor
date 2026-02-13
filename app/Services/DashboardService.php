<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

/**
 * Provides queue statistics for the Quitor dashboard.
 * Uses the database queue tables (jobs, job_batches, failed_jobs).
 */
class DashboardService
{
    /** @var string */
    private string $jobsTable;

    /** @var string */
    private string $failedTable;

    public function __construct()
    {
        $this->jobsTable = config('queue.connections.database.table', 'jobs');
        $this->failedTable = config('queue.failed.table', 'failed_jobs');
    }

    /**
     * Get all dashboard statistics in one place (efficient for Blade).
     *
     * @return array{pending: int, processing: int, failed: int, processed_estimate: int, queues: \Illuminate\Support\Collection}
     */
    public function getStats(): array
    {
        return [
            'pending' => $this->getPendingCount(),
            'processing' => $this->getProcessingCount(),
            'failed' => $this->getFailedCount(),
            'processed_estimate' => $this->getProcessedEstimate(),
            'queues' => $this->getCountByQueue(),
            // Charts data added for Phase 7
            'charts' => [
                'failed_over_time' => $this->getFailedJobsOverTime(14),
                'success_failure' => $this->getSuccessFailureTotals(),
            ],
        ];
    }

    /**
     * Total jobs waiting to be processed (reserved_at IS NULL).
     * Single COUNT query, uses index on queue (reserved_at not indexed by default).
     */
    public function getPendingCount(): int
    {
        return (int) DB::table($this->jobsTable)
            ->whereNull('reserved_at')
            ->count();
    }

    /**
     * Total jobs currently being processed (reserved_at IS NOT NULL).
     * Single COUNT query.
     */
    public function getProcessingCount(): int
    {
        return (int) DB::table($this->jobsTable)
            ->whereNotNull('reserved_at')
            ->count();
    }

    /**
     * Total failed jobs (from failed_jobs table).
     * Single COUNT query.
     */
    public function getFailedCount(): int
    {
        return (int) DB::table($this->failedTable)->count();
    }

    /**
     * Approximation of total processed jobs.
     * - From job_batches: sum of (total_jobs - pending_jobs) for finished batches.
     * - Non-batch jobs are not tracked after completion; this is an estimate.
     */
    public function getProcessedEstimate(): int
    {
        $fromBatches = (int) DB::table('job_batches')
            ->whereNotNull('finished_at')
            ->sum(DB::raw('total_jobs - pending_jobs'));

        return $fromBatches;
    }

    /**
     * Job counts grouped by queue name (for breakdown).
     * Single grouped query.
     *
     * @return \Illuminate\Support\Collection<int, object{queue: string, pending: int, processing: int}>
     */
    public function getCountByQueue(): \Illuminate\Support\Collection
    {
        $pendingByQueue = DB::table($this->jobsTable)
            ->whereNull('reserved_at')
            ->select('queue', DB::raw('COUNT(*) as pending'))
            ->groupBy('queue')
            ->pluck('pending', 'queue');

        $processingByQueue = DB::table($this->jobsTable)
            ->whereNotNull('reserved_at')
            ->select('queue', DB::raw('COUNT(*) as processing'))
            ->groupBy('queue')
            ->pluck('processing', 'queue');

        $allQueues = $pendingByQueue->keys()->merge($processingByQueue->keys())->unique()->values();

        return $allQueues->map(function (string $queue) use ($pendingByQueue, $processingByQueue) {
            return (object) [
                'queue' => $queue,
                'pending' => (int) ($pendingByQueue[$queue] ?? 0),
                'processing' => (int) ($processingByQueue[$queue] ?? 0),
            ];
        });
    }

    /**
     * Return failed jobs per day for the last N days.
     * Returns an array with 'labels' (Y-m-d) and 'data' (int counts) for Chart.js.
     *
     * @param int $days
     * @return array{labels: array<int, string>, data: array<int, int>}
     */
    public function getFailedJobsOverTime(int $days = 14): array
    {
        if ($days < 1) {
            $days = 14;
        }

        // Query counts grouped by date (uses failed_at timestamp column)
        $rows = DB::table($this->failedTable)
            ->select(DB::raw("DATE(failed_at) as day"), DB::raw('COUNT(*) as failures'))
            ->where('failed_at', '>=', DB::raw("DATE_SUB(CURDATE(), INTERVAL {$days} DAY)"))
            ->groupBy('day')
            ->orderBy('day')
            ->pluck('failures', 'day')
            ->toArray();

        $labels = [];
        $data = [];

        for ($i = $days - 1; $i >= 0; $i--) {
            $date = date('Y-m-d', strtotime("-{$i} days"));
            $labels[] = $date;
            $data[] = isset($rows[$date]) ? (int) $rows[$date] : 0;
        }

        return ['labels' => $labels, 'data' => $data];
    }

    /**
     * Return simple success vs failure totals.
     * Success is estimated from job_batches (processed_estimate), failure from failed_jobs count.
     *
     * @return array{success: int, failed: int}
     */
    public function getSuccessFailureTotals(): array
    {
        $failed = $this->getFailedCount();
        $success = $this->getProcessedEstimate();

        return ['success' => (int) $success, 'failed' => (int) $failed];
    }
}
