# Registration flow with queued welcome email

## Overview

When a user registers via the form at **/register**, their account is created and a **welcome email** is sent using the queue. This gives you a real flow to test the database queue and later the Quitor dashboard.

## Flow

1. User visits **/register** (or clicks "Register" on the home page).
2. User submits the form (name, email, password, password confirmation).
3. `RegisterController` validates input, creates the user, and dispatches `SendWelcomeEmailJob`.
4. User is redirected to **/register/success** with a success message.
5. The queue worker picks up `SendWelcomeEmailJob` and sends the welcome email (via `WelcomeEmail` mailable).

## Requirements

- **Queue connection**: `QUEUE_CONNECTION=database` in `.env`.
- **Queue worker**: run `php artisan queue:work` so jobs are processed.
- **Mail**: With `MAIL_MAILER=log`, the email is written to `storage/logs/laravel.log` (no SMTP needed).

## Files involved

| File | Purpose |
|------|--------|
| `app/Http/Controllers/Auth/RegisterController.php` | Registration form, validation, user creation, dispatch job |
| `app/Jobs/SendWelcomeEmailJob.php` | Queued job that sends the welcome email |
| `app/Mail/WelcomeEmail.php` | Mailable for the welcome email |
| `resources/views/emails/welcome.blade.php` | Email HTML template |
| `resources/views/auth/register.blade.php` | Registration form (Laravel Nightwatch theme) |
| `resources/views/auth/register-success.blade.php` | Success page after registration |

## Routes

- `GET /register` – Registration form
- `POST /register` – Process registration (create user + queue email)
- `GET /register/success` – Success page (after redirect)

## How to test

1. Start the queue worker:  
   `php artisan queue:work`

2. Open **http://your-app/register** and submit the form.

3. Confirm:
   - User exists in `users` table.
   - A job appears in `jobs` table (then disappears after processing).
   - With `MAIL_MAILER=log`, the email content appears in `storage/logs/laravel.log`.

4. Optional: check logs for `SendWelcomeEmailJob` and `Welcome email sent`.

## Queue observability

This flow creates real queue activity:

- One `SendWelcomeEmailJob` per registration.
- Jobs are stored in the `jobs` table (database driver).
- Failed jobs (e.g. mail failure) go to `failed_jobs`.

You can use this to test and demo the Quitor dashboard (pending/failed jobs, etc.).
