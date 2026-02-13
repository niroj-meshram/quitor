<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('Welcome') }} - {{ config('app.name') }}</title>
    <style>
        body { font-family: ui-sans-serif, system-ui, sans-serif; line-height: 1.6; color: #1b1b18; background: #FDFDFC; margin: 0; padding: 0; }
        .container { max-width: 600px; margin: 0 auto; padding: 24px; }
        .card { background: #fff; border: 1px solid rgba(26,26,0,0.16); border-radius: 8px; padding: 32px; }
        h1 { font-size: 1.5rem; margin: 0 0 16px; color: #1b1b18; }
        p { margin: 0 0 12px; color: #706f6c; }
        .accent { color: #f53003; }
        .footer { margin-top: 24px; font-size: 0.875rem; color: #706f6c; }
    </style>
</head>
<body>
    <div class="container">
        <div class="card">
            <h1>Welcome, {{ $user->name }}!</h1>
            <p>Thanks for registering with <strong>{{ config('app.name') }}</strong>.</p>
            <p>Your account has been created. You can now sign in using the email address you registered with.</p>
            <p>If you have any questions, just reply to this email.</p>
            <p class="footer">— The {{ config('app.name') }} team</p>
        </div>
        <p class="footer" style="margin-top: 16px;">You received this email because you registered at {{ config('app.url') }}.</p>
    </div>
</body>
</html>
