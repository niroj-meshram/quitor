<?php

namespace App\Http\Controllers;

use App\Jobs\RandomFailureJob;
use App\Jobs\SendReportJob;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Validator;

/**
 * JobTestController
 *
 * Controller for dispatching test jobs to simulate queue activity.
 * Provides endpoints to dispatch SendReportJob and RandomFailureJob
 * for testing and demonstration purposes.
 */
class JobTestController extends Controller
{
    /**
     * Dispatch a SendReportJob.
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function dispatchReportJob(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'recipient' => ['sometimes', 'string', 'email', 'max:255'],
            'report_type' => ['sometimes', 'string', 'in:daily,weekly,monthly,custom'],
            'processing_time' => ['sometimes', 'integer', 'min:1', 'max:30'],
            'queue' => ['sometimes', 'string', 'max:255'],
            'delay' => ['sometimes', 'integer', 'min:0', 'max:3600'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors(),
            ], 422);
        }

        $recipient = $request->input('recipient', 'admin@example.com');
        $reportType = $request->input('report_type', 'daily');
        $processingTime = $request->input('processing_time');
        $queue = $request->input('queue', 'default');
        $delay = $request->input('delay', 0);

        try {
            $job = new SendReportJob($recipient, $reportType, $processingTime);

            if ($delay > 0) {
                $job->delay(now()->addSeconds($delay));
            }

            $job->onQueue($queue);

            $dispatchedJob = dispatch($job);

            Log::info('JobTestController: SendReportJob dispatched', [
                'job_id' => $dispatchedJob->getJobId(),
                'recipient' => $recipient,
                'report_type' => $reportType,
                'queue' => $queue,
                'delay' => $delay,
            ]);

            return response()->json([
                'success' => true,
                'message' => 'SendReportJob dispatched successfully',
                'data' => [
                    'job_id' => $dispatchedJob->getJobId(),
                    'recipient' => $recipient,
                    'report_type' => $reportType,
                    'queue' => $queue,
                    'delay_seconds' => $delay,
                ],
            ], 201);
        } catch (\Exception $e) {
            Log::error('JobTestController: Failed to dispatch SendReportJob', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to dispatch job',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Dispatch a RandomFailureJob.
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function dispatchFailureJob(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'job_identifier' => ['sometimes', 'string', 'max:255'],
            'failure_probability' => ['sometimes', 'numeric', 'min:0', 'max:1'],
            'processing_time' => ['sometimes', 'integer', 'min:1', 'max:30'],
            'queue' => ['sometimes', 'string', 'max:255'],
            'delay' => ['sometimes', 'integer', 'min:0', 'max:3600'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors(),
            ], 422);
        }

        $jobIdentifier = $request->input('job_identifier');
        $failureProbability = $request->input('failure_probability', 0.3);
        $processingTime = $request->input('processing_time', 2);
        $queue = $request->input('queue', 'default');
        $delay = $request->input('delay', 0);

        try {
            $job = new RandomFailureJob($jobIdentifier, $failureProbability, $processingTime);

            if ($delay > 0) {
                $job->delay(now()->addSeconds($delay));
            }

            $job->onQueue($queue);

            $dispatchedJob = dispatch($job);

            Log::info('JobTestController: RandomFailureJob dispatched', [
                'job_id' => $dispatchedJob->getJobId(),
                'job_identifier' => $jobIdentifier ?? 'auto-generated',
                'failure_probability' => $failureProbability,
                'queue' => $queue,
                'delay' => $delay,
            ]);

            return response()->json([
                'success' => true,
                'message' => 'RandomFailureJob dispatched successfully',
                'data' => [
                    'job_id' => $dispatchedJob->getJobId(),
                    'job_identifier' => $jobIdentifier ?? 'auto-generated',
                    'failure_probability' => $failureProbability,
                    'queue' => $queue,
                    'delay_seconds' => $delay,
                ],
            ], 201);
        } catch (\Exception $e) {
            Log::error('JobTestController: Failed to dispatch RandomFailureJob', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to dispatch job',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Dispatch multiple jobs for bulk testing.
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function dispatchBulk(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'report_jobs' => ['sometimes', 'integer', 'min:0', 'max:50'],
            'failure_jobs' => ['sometimes', 'integer', 'min:0', 'max:50'],
            'queue' => ['sometimes', 'string', 'max:255'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors(),
            ], 422);
        }

        $reportJobsCount = $request->input('report_jobs', 5);
        $failureJobsCount = $request->input('failure_jobs', 3);
        $queue = $request->input('queue', 'default');

        $dispatchedJobs = [];

        try {
            // Dispatch report jobs
            for ($i = 0; $i < $reportJobsCount; $i++) {
                $job = new SendReportJob(
                    'recipient' . ($i + 1) . '@example.com',
                    ['daily', 'weekly', 'monthly'][rand(0, 2)],
                    rand(2, 5)
                );
                $job->onQueue($queue);
                $dispatchedJobs[] = [
                    'type' => 'SendReportJob',
                    'job_id' => dispatch($job)->getJobId(),
                ];
            }

            // Dispatch failure jobs
            for ($i = 0; $i < $failureJobsCount; $i++) {
                $job = new RandomFailureJob(
                    'failure_job_' . ($i + 1),
                    rand(20, 50) / 100, // 20-50% failure probability
                    rand(1, 3)
                );
                $job->onQueue($queue);
                $dispatchedJobs[] = [
                    'type' => 'RandomFailureJob',
                    'job_id' => dispatch($job)->getJobId(),
                ];
            }

            Log::info('JobTestController: Bulk jobs dispatched', [
                'report_jobs' => $reportJobsCount,
                'failure_jobs' => $failureJobsCount,
                'total' => count($dispatchedJobs),
                'queue' => $queue,
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Bulk jobs dispatched successfully',
                'data' => [
                    'total_dispatched' => count($dispatchedJobs),
                    'report_jobs' => $reportJobsCount,
                    'failure_jobs' => $failureJobsCount,
                    'queue' => $queue,
                    'jobs' => $dispatchedJobs,
                ],
            ], 201);
        } catch (\Exception $e) {
            Log::error('JobTestController: Failed to dispatch bulk jobs', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to dispatch bulk jobs',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get queue statistics.
     *
     * @return JsonResponse
     */
    public function queueStats(): JsonResponse
    {
        try {
            $stats = [
                'pending' => DB::table('jobs')->whereNull('reserved_at')->count(),
                'processing' => DB::table('jobs')->whereNotNull('reserved_at')->count(),
                'failed' => DB::table('failed_jobs')->count(),
                'queues' => DB::table('jobs')
                    ->select('queue', DB::raw('count(*) as count'))
                    ->groupBy('queue')
                    ->get(),
            ];

            return response()->json([
                'success' => true,
                'data' => $stats,
            ]);
        } catch (\Exception $e) {
            Log::error('JobTestController: Failed to get queue stats', [
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve queue statistics',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}
