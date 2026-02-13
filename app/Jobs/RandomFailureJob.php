<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Exception;

/**
 * RandomFailureJob
 *
 * A job that randomly fails to simulate real-world failure scenarios.
 * Useful for testing queue failure handling, retries, and observability.
 *
 * Failure probability can be configured via constructor parameter.
 */
class RandomFailureJob implements ShouldQueue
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
    public $backoff = 30;

    /**
     * Job identifier for tracking
     *
     * @var string
     */
    public string $jobIdentifier;

    /**
     * Failure probability (0.0 to 1.0)
     * 0.0 = never fails, 1.0 = always fails
     *
     * @var float
     */
    public float $failureProbability;

    /**
     * Simulated processing duration in seconds
     *
     * @var int
     */
    public int $processingTime;

    /**
     * Create a new job instance.
     *
     * @param string $jobIdentifier Unique identifier for this job instance
     * @param float $failureProbability Probability of failure (0.0 to 1.0, default: 0.3 = 30%)
     * @param int $processingTime Processing time in seconds before potential failure
     */
    public function __construct(
        string $jobIdentifier = null,
        float $failureProbability = 0.3,
        int $processingTime = 2
    ) {
        $this->jobIdentifier = $jobIdentifier ?? 'job_' . uniqid();
        $this->failureProbability = max(0.0, min(1.0, $failureProbability));
        $this->processingTime = $processingTime;
    }

    /**
     * Execute the job.
     *
     * @return void
     * @throws Exception
     */
    public function handle(): void
    {
        Log::info('RandomFailureJob: Starting job execution', [
            'job_id' => $this->job->getJobId(),
            'job_identifier' => $this->jobIdentifier,
            'failure_probability' => $this->failureProbability,
            'attempt' => $this->attempts(),
        ]);

        try {
            // Simulate some processing work
            $this->simulateProcessing();

            // Random failure check
            if ($this->shouldFail()) {
                $this->failWithError();
            }

            // If we get here, job succeeded
            Log::info('RandomFailureJob: Job completed successfully', [
                'job_id' => $this->job->getJobId(),
                'job_identifier' => $this->jobIdentifier,
                'attempt' => $this->attempts(),
            ]);
        } catch (Exception $e) {
            Log::warning('RandomFailureJob: Job failed (as expected)', [
                'job_id' => $this->job->getJobId(),
                'job_identifier' => $this->jobIdentifier,
                'error' => $e->getMessage(),
                'attempt' => $this->attempts(),
                'max_attempts' => $this->tries,
            ]);

            throw $e;
        }
    }

    /**
     * Simulate processing work.
     *
     * @return void
     */
    protected function simulateProcessing(): void
    {
        Log::debug('RandomFailureJob: Processing...', [
            'job_id' => $this->job->getJobId(),
            'job_identifier' => $this->jobIdentifier,
            'processing_time' => $this->processingTime . 's',
        ]);

        // Simulate work
        sleep($this->processingTime);

        Log::debug('RandomFailureJob: Processing completed', [
            'job_id' => $this->job->getJobId(),
            'job_identifier' => $this->jobIdentifier,
        ]);
    }

    /**
     * Determine if the job should fail based on probability.
     *
     * @return bool
     */
    protected function shouldFail(): bool
    {
        $random = mt_rand() / mt_getrandmax();
        $shouldFail = $random < $this->failureProbability;

        Log::debug('RandomFailureJob: Failure check', [
            'job_id' => $this->job->getJobId(),
            'job_identifier' => $this->jobIdentifier,
            'random_value' => round($random, 4),
            'failure_threshold' => $this->failureProbability,
            'will_fail' => $shouldFail,
        ]);

        return $shouldFail;
    }

    /**
     * Fail the job with a simulated error.
     *
     * @return void
     * @throws Exception
     */
    protected function failWithError(): void
    {
        $errorMessages = [
            'Simulated database connection timeout',
            'External API returned 500 error',
            'File system permission denied',
            'Memory limit exceeded',
            'Network request failed',
            'Invalid data format received',
        ];

        $errorMessage = $errorMessages[array_rand($errorMessages)];

        Log::error('RandomFailureJob: Simulated failure occurred', [
            'job_id' => $this->job->getJobId(),
            'job_identifier' => $this->jobIdentifier,
            'error_message' => $errorMessage,
            'attempt' => $this->attempts(),
        ]);

        throw new Exception($errorMessage);
    }

    /**
     * Handle a job failure.
     *
     * @param \Throwable $exception
     * @return void
     */
    public function failed(\Throwable $exception): void
    {
        Log::error('RandomFailureJob: Job failed permanently after all retries', [
            'job_id' => $this->job->getJobId(),
            'job_identifier' => $this->jobIdentifier,
            'error' => $exception->getMessage(),
            'attempts' => $this->attempts(),
            'max_attempts' => $this->tries,
        ]);
    }
}
