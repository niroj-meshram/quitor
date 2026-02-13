<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

/**
 * Lists failed queue jobs and handles retry/delete via POST.
 * Retry uses Laravel's queue:retry Artisan command; delete removes the record.
 */
class FailedJobController extends Controller
{
    private string $failedTable;

    public function __construct()
    {
        $this->failedTable = config('queue.failed.table', 'failed_jobs');
    }

    /**
     * List all failed jobs (for Blade).
     */
    public function index(): View
    {
        $failedJobs = DB::table($this->failedTable)
            ->orderByDesc('failed_at')
            ->get();

        return view('dashboard.failed-jobs', compact('failedJobs'));
    }

    /**
     * Retry a single failed job by UUID (uses queue:retry Artisan command).
     * POST only; protected by CSRF.
     */
    public function retry(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'uuid' => ['required', 'string', 'max:255'],
        ]);

        $uuid = $validated['uuid'];

        // Ensure the job exists in our table before calling Artisan
        $exists = DB::table($this->failedTable)->where('uuid', $uuid)->exists();
        if (!$exists) {
            return back()->with('error', 'Failed job not found or already retried.');
        }

        try {
            $exitCode = Artisan::call('queue:retry', ['id' => [$uuid]]);

            if ($exitCode !== 0) {
                Log::warning('FailedJobController: queue:retry returned non-zero', [
                    'uuid' => $uuid,
                    'exitCode' => $exitCode,
                ]);
                return back()->with('error', 'Retry command failed. Check logs.');
            }

            return back()->with('success', 'Job has been pushed back onto the queue.');
        } catch (\Throwable $e) {
            Log::error('FailedJobController: retry exception', [
                'uuid' => $uuid,
                'message' => $e->getMessage(),
            ]);
            return back()->with('error', 'Unable to retry job: ' . $e->getMessage());
        }
    }

    /**
     * Delete a single failed job by id (primary key).
     * POST only; protected by CSRF.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'id' => ['required', 'integer', 'min:1'],
        ]);

        $id = $validated['id'];

        $deleted = DB::table($this->failedTable)->where('id', $id)->delete();

        if ($deleted === 0) {
            return back()->with('error', 'Failed job not found or already deleted.');
        }

        return back()->with('success', 'Failed job has been deleted.');
    }

    /**
     * Retry all failed jobs (uses queue:retry all).
     * POST only; protected by CSRF.
     */
    public function retryAll(Request $request): RedirectResponse
    {
        try {
            $exitCode = Artisan::call('queue:retry', ['id' => ['all']]);

            if ($exitCode !== 0) {
                return back()->with('error', 'Retry all command failed. Check logs.');
            }

            return back()->with('success', 'All failed jobs have been pushed back onto the queue.');
        } catch (\Throwable $e) {
            Log::error('FailedJobController: retryAll exception', [
                'message' => $e->getMessage(),
            ]);
            return back()->with('error', 'Unable to retry all: ' . $e->getMessage());
        }
    }

    /**
     * Delete all failed jobs.
     * POST only; protected by CSRF.
     */
    public function destroyAll(Request $request): RedirectResponse
    {
        $count = DB::table($this->failedTable)->count();
        DB::table($this->failedTable)->delete();

        return back()->with('success', $count > 0
            ? "{$count} failed job(s) have been deleted."
            : 'No failed jobs to delete.');
    }
}
