<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

/**
 * SendReportJob
 *
 * Simulates a report generation and sending job.
 * This job processes data, generates a report, and logs activity at each step.
 * Used for testing queue functionality and observability.
 */
class SendReportJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * The number of times the job may be attempted.
     *
     * @var int
     */
    public $tries = 3;

    /**
     * The number of seconds to wait before retrying the job.
     *
     * @var int
     */
    public $backoff = 60;

    /**
     * Report recipient email
     *
     * @var string
     */
    public string $recipient;

    /**
     * Report type
     *
     * @var string
     */
    public string $reportType;

    /**
     * Simulated processing duration in seconds
     *
     * @var int
     */
    public int $processingTime;

    /**
     * Create a new job instance.
     *
     * @param string $recipient
     * @param string $reportType
     * @param int $processingTime Processing time in seconds (default: 2-5 seconds)
     */
    public function __construct(
        string $recipient = 'admin@example.com',
        string $reportType = 'daily',
        int $processingTime = null
    ) {
        $this->recipient = $recipient;
        $this->reportType = $reportType;
        $this->processingTime = $processingTime ?? rand(2, 5);
    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle(): void
    {
        Log::info('SendReportJob: Starting report generation', [
            'job_id' => $this->job->getJobId(),
            'recipient' => $this->recipient,
            'report_type' => $this->reportType,
            'attempt' => $this->attempts(),
        ]);

        try {
            // Step 1: Collect data
            $this->collectData();

            // Step 2: Generate report
            $this->generateReport();

            // Step 3: Send report
            $this->sendReport();

            Log::info('SendReportJob: Report sent successfully', [
                'job_id' => $this->job->getJobId(),
                'recipient' => $this->recipient,
                'report_type' => $this->reportType,
            ]);
        } catch (\Exception $e) {
            Log::error('SendReportJob: Failed to process report', [
                'job_id' => $this->job->getJobId(),
                'recipient' => $this->recipient,
                'report_type' => $this->reportType,
                'error' => $e->getMessage(),
                'attempt' => $this->attempts(),
            ]);

            throw $e;
        }
    }

    /**
     * Simulate data collection step.
     *
     * @return void
     */
    protected function collectData(): void
    {
        Log::debug('SendReportJob: Collecting data', [
            'job_id' => $this->job->getJobId(),
            'step' => 'data_collection',
        ]);

        // Simulate processing time
        sleep(1);

        Log::debug('SendReportJob: Data collection completed', [
            'job_id' => $this->job->getJobId(),
            'records_collected' => rand(100, 1000),
        ]);
    }

    /**
     * Simulate report generation step.
     *
     * @return void
     */
    protected function generateReport(): void
    {
        Log::debug('SendReportJob: Generating report', [
            'job_id' => $this->job->getJobId(),
            'step' => 'report_generation',
            'report_type' => $this->reportType,
        ]);

        // Simulate processing time (most of the job time)
        $remainingTime = max(1, $this->processingTime - 1);
        sleep($remainingTime);

        Log::debug('SendReportJob: Report generated', [
            'job_id' => $this->job->getJobId(),
            'report_size' => rand(500, 5000) . ' KB',
        ]);
    }

    /**
     * Simulate sending report step.
     *
     * @return void
     */
    protected function sendReport(): void
    {
        Log::debug('SendReportJob: Sending report', [
            'job_id' => $this->job->getJobId(),
            'step' => 'sending',
            'recipient' => $this->recipient,
        ]);

        // Simulate network delay
        usleep(500000); // 0.5 seconds

        Log::info('SendReportJob: Report delivered', [
            'job_id' => $this->job->getJobId(),
            'recipient' => $this->recipient,
        ]);
    }

    /**
     * Handle a job failure.
     *
     * @param \Throwable $exception
     * @return void
     */
    public function failed(\Throwable $exception): void
    {
        Log::error('SendReportJob: Job failed permanently', [
            'job_id' => $this->job->getJobId(),
            'recipient' => $this->recipient,
            'report_type' => $this->reportType,
            'error' => $exception->getMessage(),
            'attempts' => $this->attempts(),
        ]);
    }
}
