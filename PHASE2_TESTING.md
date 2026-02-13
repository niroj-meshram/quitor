# Phase 2: Demo Jobs Testing Guide

## Overview

Phase 2 includes demo jobs to simulate real queue activity for testing the Quitor dashboard. This guide provides instructions for testing the jobs and verifying they work correctly.

---

## Jobs Created

### 1. SendReportJob
Simulates a report generation and sending process with multiple steps:
- Collects data
- Generates report
- Sends report via email

**Features:**
- Configurable recipient email
- Multiple report types (daily, weekly, monthly, custom)
- Configurable processing time (2-5 seconds default)
- Comprehensive logging at each step
- 3 retry attempts with 60-second backoff

### 2. RandomFailureJob
A job that randomly fails to simulate real-world failure scenarios:
- Configurable failure probability (0.0 to 1.0)
- Useful for testing failure handling and retries
- Logs failure reasons
- 3 retry attempts with 30-second backoff

---

## API Endpoints

All endpoints are available under `/api/jobs`:

### Dispatch SendReportJob
```http
POST /api/jobs/dispatch-report
Content-Type: application/json

{
    "recipient": "admin@example.com",
    "report_type": "daily",
    "processing_time": 3,
    "queue": "default",
    "delay": 0
}
```

**Parameters:**
- `recipient` (optional): Email address (default: `admin@example.com`)
- `report_type` (optional): `daily`, `weekly`, `monthly`, `custom` (default: `daily`)
- `processing_time` (optional): Seconds (1-30, default: random 2-5)
- `queue` (optional): Queue name (default: `default`)
- `delay` (optional): Delay in seconds before processing (0-3600, default: 0)

**Response:**
```json
{
    "success": true,
    "message": "SendReportJob dispatched successfully",
    "data": {
        "job_id": "12345",
        "recipient": "admin@example.com",
        "report_type": "daily",
        "queue": "default",
        "delay_seconds": 0
    }
}
```

---

### Dispatch RandomFailureJob
```http
POST /api/jobs/dispatch-failure
Content-Type: application/json

{
    "job_identifier": "test_job_1",
    "failure_probability": 0.3,
    "processing_time": 2,
    "queue": "default",
    "delay": 0
}
```

**Parameters:**
- `job_identifier` (optional): Unique identifier (default: auto-generated)
- `failure_probability` (optional): 0.0 to 1.0 (default: 0.3 = 30%)
- `processing_time` (optional): Seconds (1-30, default: 2)
- `queue` (optional): Queue name (default: `default`)
- `delay` (optional): Delay in seconds (0-3600, default: 0)

**Response:**
```json
{
    "success": true,
    "message": "RandomFailureJob dispatched successfully",
    "data": {
        "job_id": "12346",
        "job_identifier": "test_job_1",
        "failure_probability": 0.3,
        "queue": "default",
        "delay_seconds": 0
    }
}
```

---

### Dispatch Bulk Jobs
```http
POST /api/jobs/dispatch-bulk
Content-Type: application/json

{
    "report_jobs": 5,
    "failure_jobs": 3,
    "queue": "default"
}
```

**Parameters:**
- `report_jobs` (optional): Number of SendReportJob instances (0-50, default: 5)
- `failure_jobs` (optional): Number of RandomFailureJob instances (0-50, default: 3)
- `queue` (optional): Queue name (default: `default`)

**Response:**
```json
{
    "success": true,
    "message": "Bulk jobs dispatched successfully",
    "data": {
        "total_dispatched": 8,
        "report_jobs": 5,
        "failure_jobs": 3,
        "queue": "default",
        "jobs": [
            {"type": "SendReportJob", "job_id": "12347"},
            {"type": "RandomFailureJob", "job_id": "12348"},
            ...
        ]
    }
}
```

---

### Get Queue Statistics
```http
GET /api/jobs/stats
```

**Response:**
```json
{
    "success": true,
    "data": {
        "pending": 10,
        "processing": 2,
        "failed": 1,
        "queues": [
            {"queue": "default", "count": 12}
        ]
    }
}
```

---

## Testing Instructions

### Prerequisites

1. **Queue worker must be running:**
   ```bash
   php artisan queue:work
   ```

   Or for development with auto-restart:
   ```bash
   php artisan queue:listen
   ```

2. **Ensure migrations are run:**
   ```bash
   php artisan migrate
   ```

---

### Test 1: Dispatch a Single Report Job

**Using cURL:**
```bash
curl -X POST http://localhost:8000/api/jobs/dispatch-report \
  -H "Content-Type: application/json" \
  -d '{
    "recipient": "test@example.com",
    "report_type": "daily",
    "processing_time": 3
  }'
```

**Using PHP Tinker:**
```bash
php artisan tinker
```
```php
use App\Jobs\SendReportJob;
dispatch(new SendReportJob('test@example.com', 'daily', 3));
```

**Expected Result:**
- Job appears in `jobs` table
- Queue worker processes the job
- Logs show processing steps
- Job completes successfully

**Verify:**
```bash
# Check logs
tail -f storage/logs/laravel.log

# Check jobs table
php artisan tinker
>>> DB::table('jobs')->count();
```

---

### Test 2: Dispatch a Failure Job

**Using cURL:**
```bash
curl -X POST http://localhost:8000/api/jobs/dispatch-failure \
  -H "Content-Type: application/json" \
  -d '{
    "job_identifier": "test_failure_1",
    "failure_probability": 0.5,
    "processing_time": 2
  }'
```

**Expected Result:**
- Job may succeed or fail based on probability
- If it fails, it will retry up to 3 times
- After 3 failures, it moves to `failed_jobs` table

**Verify:**
```bash
# Check failed jobs
php artisan tinker
>>> DB::table('failed_jobs')->count();
```

---

### Test 3: Dispatch Bulk Jobs

**Using cURL:**
```bash
curl -X POST http://localhost:8000/api/jobs/dispatch-bulk \
  -H "Content-Type: application/json" \
  -d '{
    "report_jobs": 10,
    "failure_jobs": 5,
    "queue": "default"
  }'
```

**Expected Result:**
- 15 jobs dispatched
- Queue worker processes them sequentially
- Some failure jobs may fail and retry
- Check queue stats to monitor progress

**Verify:**
```bash
# Get queue stats
curl http://localhost:8000/api/jobs/stats
```

---

### Test 4: Monitor Queue Activity

**Watch logs in real-time:**
```bash
tail -f storage/logs/laravel.log | grep -E "(SendReportJob|RandomFailureJob)"
```

**Check queue statistics:**
```bash
curl http://localhost:8000/api/jobs/stats | jq
```

**Monitor jobs table:**
```bash
php artisan tinker
>>> DB::table('jobs')->select('id', 'queue', 'attempts', 'reserved_at', 'created_at')->get();
```

---

## Testing Scenarios

### Scenario 1: Normal Processing Flow
1. Dispatch 5 report jobs
2. Verify all jobs process successfully
3. Check logs for completion messages

### Scenario 2: Failure and Retry Flow
1. Dispatch 10 failure jobs with 50% failure probability
2. Monitor retry attempts
3. Verify failed jobs move to `failed_jobs` table after max attempts

### Scenario 3: High Volume Testing
1. Dispatch 50 jobs using bulk endpoint
2. Monitor queue worker performance
3. Verify all jobs are processed

### Scenario 4: Different Queues
1. Dispatch jobs to different queues (`high`, `low`, `default`)
2. Verify jobs are queued correctly
3. Process queues separately if needed

---

## Logging

All jobs log activity at different levels:

- **INFO**: Job start/completion, dispatch events
- **DEBUG**: Processing steps, intermediate states
- **ERROR**: Failures, exceptions, permanent failures

**View logs:**
```bash
# All logs
tail -f storage/logs/laravel.log

# Filter by job type
tail -f storage/logs/laravel.log | grep SendReportJob
tail -f storage/logs/laravel.log | grep RandomFailureJob

# Filter by level
tail -f storage/logs/laravel.log | grep ERROR
```

---

## Troubleshooting

### Issue: Jobs not processing

**Check queue worker:**
```bash
ps aux | grep "queue:work"
```

**Restart queue worker:**
```bash
php artisan queue:restart
php artisan queue:work
```

### Issue: Jobs stuck in reserved state

**Clear reserved jobs:**
```bash
php artisan tinker
>>> DB::table('jobs')->whereNotNull('reserved_at')->update(['reserved_at' => null]);
```

### Issue: Failed jobs not appearing

**Verify failed jobs table:**
```bash
php artisan tinker
>>> Schema::hasTable('failed_jobs')
>>> DB::table('failed_jobs')->count();
```

**Check failed jobs driver:**
```bash
php artisan config:show queue.failed
```

---

## Next Steps

After testing Phase 2:

1. ✅ Jobs dispatch successfully
2. ✅ Jobs process correctly
3. ✅ Failures are handled properly
4. ✅ Logs provide visibility
5. ✅ Ready for Phase 3: Dashboard Implementation

---

## API Testing Examples

### Using Postman/Insomnia

Import these requests:

1. **Dispatch Report Job**
   - Method: POST
   - URL: `http://localhost:8000/api/jobs/dispatch-report`
   - Body (JSON):
     ```json
     {
       "recipient": "admin@example.com",
       "report_type": "weekly",
       "processing_time": 4
     }
     ```

2. **Dispatch Failure Job**
   - Method: POST
   - URL: `http://localhost:8000/api/jobs/dispatch-failure`
   - Body (JSON):
     ```json
     {
       "failure_probability": 0.4,
       "processing_time": 2
     }
     ```

3. **Get Stats**
   - Method: GET
   - URL: `http://localhost:8000/api/jobs/stats`

---

## Color Theme: Laravel Nightwatch

The jobs and dashboard will use Laravel Nightwatch color scheme:
- **Dark background**: `#0a0a0a`
- **Light background**: `#FDFDFC`
- **Text colors**: `#1b1b18`, `#EDEDEC`, `#A1A09A`
- **Accent colors**: `#F53003`, `#FF4433`
- **Borders**: `#3E3E3A`

This theme will be applied in Phase 3 when building the dashboard UI.
