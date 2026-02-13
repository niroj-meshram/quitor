# Phase 3: Dashboard statistics backend

## Overview

The dashboard backend exposes queue statistics via a **DashboardService** and **DashboardController**, using the database queue tables. Data is returned in a shape suitable for Blade (e.g. `dashboard.index`).

---

## 1. DashboardService (`app/Services/DashboardService.php`)

- Reads table names from `config('queue.connections.database.table')` and `config('queue.failed.table')` (defaults: `jobs`, `failed_jobs`).
- **`getStats(): array`**  
  Returns a single array used by the dashboard:
  - `pending` (int)
  - `processing` (int)
  - `failed` (int)
  - `processed_estimate` (int)
  - `queues` (Collection of `{ queue, pending, processing }`)

### Queries used

| Metric | Method | Query / logic |
|--------|--------|----------------|
| **Pending** | `getPendingCount()` | `SELECT COUNT(*) FROM jobs WHERE reserved_at IS NULL` |
| **Processing** | `getProcessingCount()` | `SELECT COUNT(*) FROM jobs WHERE reserved_at IS NOT NULL` |
| **Failed** | `getFailedCount()` | `SELECT COUNT(*) FROM failed_jobs` |
| **Processed (estimate)** | `getProcessedEstimate()` | `SELECT SUM(total_jobs - pending_jobs) FROM job_batches WHERE finished_at IS NOT NULL` |
| **By queue** | `getCountByQueue()` | Two grouped counts: `jobs` by `queue` for `reserved_at IS NULL` and `reserved_at IS NOT NULL`, then merged by queue name |

- **Pending**: Jobs not yet picked by a worker. `reserved_at` is set when a worker reserves the job; `NULL` means waiting.
- **Processing**: Jobs currently reserved (worker has them). `WHERE reserved_at IS NOT NULL`.
- **Failed**: Exact count from `failed_jobs`.
- **Processed estimate**: Laravel does not store a global “processed” count. The only persistent “completed” data is in **job_batches**: for finished batches, `total_jobs - pending_jobs` is the number of jobs that finished (success or failure). The service sums this for batches with `finished_at IS NOT NULL`. Non-batch jobs are not included in this estimate; without a custom counter table, this is the only DB-backed approximation.
- **By queue**: Two lightweight `GROUP BY queue` count queries on `jobs`, then combined so each queue has `pending` and `processing`.

All of these are simple aggregates with no N+1 and minimal data read.

---

## 2. DashboardController (`app/Http/Controllers/DashboardController.php`)

- Injects `DashboardService`.
- **`index()`**: Calls `$this->dashboardService->getStats()`, passes the result as `$stats` to `view('dashboard.index', compact('stats'))`, and returns the view.

So the controller only fetches stats and passes them to Blade.

---

## 3. Routes

In `routes/web.php`:

```php
Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
```

- **URL**: `/dashboard`
- **Name**: `dashboard` (e.g. `route('dashboard')`)

---

## 4. Blade view

- **View**: `resources/views/dashboard/index.blade.php`
- **Layout**: `layouts.app`
- **Variables**: `$stats` with keys `pending`, `processing`, `failed`, `processed_estimate`, `queues`.
- Renders four stat cards (pending, processing, failed, processed estimate) and, if present, a “By queue” list using `$stats['queues']`.

---

## 5. Summary

| Deliverable | Location |
|------------|----------|
| Controller | `app/Http/Controllers/DashboardController.php` |
| Service | `app/Services/DashboardService.php` |
| Route | `GET /dashboard` → `DashboardController@index` |
| View | `resources/views/dashboard/index.blade.php` |

Queries are minimal (counts and one sum/grouped counts), use the configured queue/failed table names, and return data in one `getStats()` call suitable for Blade rendering.
