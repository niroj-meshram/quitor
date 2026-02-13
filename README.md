# Quitor — Queue Observability Dashboard

> Quitor is a lightweight, production-focused dashboard to observe and manage Laravel queue activity. It provides real-time queue metrics, failed job inspection, retry/delete controls, and visual insights (charts) for trends and ratios.

This repository contains a small Laravel application intended to monitor queue health in staging and production environments and help operators spot regressions, spikes in failures, and queue backlogs.

---

## Key features

- Overview metrics: pending, processing, failed, and an estimated processed count.
- Queue breakdown: pending/processing counts per queue.
- Failed jobs listing with retry/delete controls.
- Charts and visualizations:
  - Failed jobs over time (last 14 days).
  - Success vs Failure (estimated) doughnut chart.
- Lightweight service layer (`app/Services/DashboardService.php`) that provides optimized queries for dashboard rendering.
- Seeders for demo data (`database/seeders/QueueChartsSeeder.php`).

---

## Architecture & data flow

- Laravel (MVC) application. Controllers render blade views and call `DashboardService` for aggregated metrics.
- Queue data comes from the database queue tables: `jobs`, `job_batches`, and `failed_jobs` (migrations are included in `database/migrations`).
- Chart data is prepared server-side (time-series aggregation of `failed_jobs` and totals from `job_batches`) and embedded into blade for immediate render by Chart.js.

Key files
- `app/Services/DashboardService.php` — collects and prepares stats & chart payloads.
- `app/Http/Controllers/DashboardController.php` — serves the dashboard view.
- `resources/views/dashboard/index.blade.php` — dashboard UI and chart initialization.
- `resources/js/app.js` — loads and registers Chart.js (via Vite).
- `database/seeders/QueueChartsSeeder.php` — seeds demo `failed_jobs` and `job_batches`.

---

## Requirements

- PHP 8.1+ (matching your Laravel version)
- Composer
- Node.js (16+) and npm
- MySQL / MariaDB (or other DB supported by Laravel configured in `.env`)
- Optional: MAMP, Docker, or another local server for PHP setup

---

## Getting started (local development)

1. Clone the repository

```bash
git clone <repo-url> quitor
cd quitor
```

2. Install PHP dependencies

```bash
composer install --no-interaction --prefer-dist
cp .env.example .env
php artisan key:generate
```

3. Configure your `.env`

Set at minimum:

```
APP_NAME=Quitor
APP_URL=http://localhost
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=quitor
DB_USERNAME=root
DB_PASSWORD=
QUEUE_CONNECTION=database
```

4. Run migrations and seed demo data

```bash
php artisan migrate
php artisan db:seed --class="Database\\Seeders\\QueueChartsSeeder"
```

The seeder will insert sample `failed_jobs` across the last 14 days and a few `job_batches` so charts show meaningful values.

5. Install frontend deps and run Vite

```bash
npm install
# dev server with hot reload
npm run dev
# or for production build
npm run build
```

6. Serve the app

```bash
php artisan serve
# then open http://127.0.0.1:8000
```

---

## Production considerations

- Assets: Run `npm run build` and deploy the generated files (Vite build output) to `public/build` (or configure your deployment pipeline to run the build step).
- Environment: Keep `.env` values out of source control. Use your host's secret store or environment configuration.
- Queue driver: In production you will normally run workers with `php artisan queue:work` or supervisor-managed processes. Set `QUEUE_CONNECTION` and queue worker configuration accordingly.
- Monitoring: For long-term observability, push metrics to a time-series system (Prometheus, Datadog) in addition to these UI charts.

Security & hardening
- Protect the dashboard route with authentication and role checks before deploying to production. This project ships without enforced auth on the dashboard for simplicity — add middleware (e.g., `auth`, `can:view-dashboard`) in `routes/web.php`.
- CSRF: All state-changing routes (retry/delete) are POST and use Laravel's CSRF protection by default.
- Sanitize job payload display if you expose payloads or exception stacks publicly.

---

## Charts and data contract

- The dashboard receives a `charts` payload from `DashboardService::getStats()`:

```php
[
  'failed_over_time' => ['labels' => [..."YYYY-mm-dd"...], 'data' => [...counts...] ],
  'success_failure' => ['success' => int, 'failed' => int]
]
```

- Chart.js renders the above payload with a line chart and a doughnut chart. If you prefer dynamic refresh, consider exposing an API endpoint that returns this payload and update charts via AJAX.

---

## Tests

- PHPUnit is configured. To run unit/feature tests:

```bash
composer test
# or
./vendor/bin/phpunit
```

Consider adding tests for `DashboardService` methods (time-series shape, totals) to lock behavior.

---

## Troubleshooting

- Chart import issues (Vite): If Vite reports it cannot resolve `chart.js`, run `npm install` in the project root and restart the Vite dev server (`npm run dev`).
- Empty charts: Ensure `failed_jobs` and `job_batches` tables exist and are populated. Run the seeder above to generate demo data.
- Layout/stretching: Blade includes ResizeObserver logic to call `chart.resize()` when containers change. If your browser doesn't support ResizeObserver, charts fall back to `window.resize` handling.

---

## Contributing

Contributions are welcome. Please follow these guidelines:

- Open an issue first for large changes or design discussions.
- Add meaningful tests for new behavior.
- Keep PRs small and focused.

---

## License

This project is MIT licensed.

---

If you need help deploying, adding authentication, or exposing chart APIs for realtime refresh, open an issue or ping the maintainers.
<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

<p align="center">
<a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

## About Laravel

Laravel is a web application framework with expressive, elegant syntax. We believe development must be an enjoyable and creative experience to be truly fulfilling. Laravel takes the pain out of development by easing common tasks used in many web projects, such as:

- [Simple, fast routing engine](https://laravel.com/docs/routing).
- [Powerful dependency injection container](https://laravel.com/docs/container).
- Multiple back-ends for [session](https://laravel.com/docs/session) and [cache](https://laravel.com/docs/cache) storage.
- Expressive, intuitive [database ORM](https://laravel.com/docs/eloquent).
- Database agnostic [schema migrations](https://laravel.com/docs/migrations).
- [Robust background job processing](https://laravel.com/docs/queues).
- [Real-time event broadcasting](https://laravel.com/docs/broadcasting).

Laravel is accessible, powerful, and provides tools required for large, robust applications.

## Learning Laravel

Laravel has the most extensive and thorough [documentation](https://laravel.com/docs) and video tutorial library of all modern web application frameworks, making it a breeze to get started with the framework. You can also check out [Laravel Learn](https://laravel.com/learn), where you will be guided through building a modern Laravel application.

If you don't feel like reading, [Laracasts](https://laracasts.com) can help. Laracasts contains thousands of video tutorials on a range of topics including Laravel, modern PHP, unit testing, and JavaScript. Boost your skills by digging into our comprehensive video library.

## Laravel Sponsors

We would like to extend our thanks to the following sponsors for funding Laravel development. If you are interested in becoming a sponsor, please visit the [Laravel Partners program](https://partners.laravel.com).

### Premium Partners

- **[Vehikl](https://vehikl.com)**
- **[Tighten Co.](https://tighten.co)**
- **[Kirschbaum Development Group](https://kirschbaumdevelopment.com)**
- **[64 Robots](https://64robots.com)**
- **[Curotec](https://www.curotec.com/services/technologies/laravel)**
- **[DevSquad](https://devsquad.com/hire-laravel-developers)**
- **[Redberry](https://redberry.international/laravel-development)**
- **[Active Logic](https://activelogic.com)**

## Contributing

Thank you for considering contributing to the Laravel framework! The contribution guide can be found in the [Laravel documentation](https://laravel.com/docs/contributions).

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).
