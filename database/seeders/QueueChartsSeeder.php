<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Carbon\Carbon;

class QueueChartsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Seed failed_jobs for the last 14 days with random small counts
        $days = 14;

        for ($i = 0; $i < $days; $i++) {
            $date = Carbon::now()->subDays($i)->setTime(12, 0, 0);
            $count = rand(0, 5);

            for ($j = 0; $j < $count; $j++) {
                DB::table('failed_jobs')->insert([
                    'uuid' => Str::uuid()->toString(),
                    'connection' => 'database',
                    'queue' => 'default',
                    'payload' => json_encode(['displayName' => 'TestJob', 'job' => 'App\\Jobs\\RandomFailureJob']),
                    'exception' => "Simulated failure for seeding",
                    'failed_at' => $date->toDateTimeString(),
                ]);
            }
        }

        // Seed a few finished job_batches to provide a processed estimate
        $batches = [
            ['id' => 'seed-batch-1', 'name' => 'Seed Batch 1', 'total' => 50, 'pending' => 0, 'failed' => 3, 'daysAgo' => 10],
            ['id' => 'seed-batch-2', 'name' => 'Seed Batch 2', 'total' => 30, 'pending' => 2, 'failed' => 1, 'daysAgo' => 5],
            ['id' => 'seed-batch-3', 'name' => 'Seed Batch 3', 'total' => 20, 'pending' => 0, 'failed' => 0, 'daysAgo' => 2],
        ];

        foreach ($batches as $b) {
            $created = Carbon::now()->subDays($b['daysAgo'])->timestamp;
            $finished = Carbon::now()->subDays($b['daysAgo'])->addHours(1)->timestamp;

            DB::table('job_batches')->insert([
                'id' => $b['id'],
                'name' => $b['name'],
                'total_jobs' => $b['total'],
                'pending_jobs' => $b['pending'],
                'failed_jobs' => $b['failed'],
                'failed_job_ids' => '',
                'options' => null,
                'cancelled_at' => null,
                'created_at' => $created,
                'finished_at' => $finished,
            ]);
        }
    }
}
