<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Jobs\SendWelcomeEmailJob;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

/**
 * Handles user registration. On success, dispatches SendWelcomeEmailJob
 * so the welcome email is sent via the queue.
 */
class RegisterController extends Controller
{
    /**
     * Show the registration form.
     */
    public function showRegistrationForm(): View
    {
        return view('auth.register');
    }

    /**
     * Register a new user and queue the welcome email.
     */
    public function register(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users'],
            'password' => ['required', 'confirmed', Password::defaults()],
        ], [
            'name.required' => 'Please enter your name.',
            'email.required' => 'Please enter your email address.',
            'email.email' => 'Please enter a valid email address.',
            'email.unique' => 'This email is already registered.',
            'password.required' => 'Please enter a password.',
            'password.confirmed' => 'The password confirmation does not match.',
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
        ]);

        // Send welcome email via queue (non-blocking)
        SendWelcomeEmailJob::dispatch($user);

        Log::info('User registered, welcome email queued', [
            'user_id' => $user->id,
            'email' => $user->email,
        ]);

        return redirect()
            ->route('register.success')
            ->with('success', 'Your account has been created. We\'ve sent a welcome email to ' . $user->email . '. It may take a moment to arrive.');
    }

    /**
     * Show the registration success page.
     */
    public function success(Request $request): View|RedirectResponse
    {
        if (!$request->session()->has('success')) {
            return redirect()->route('register');
        }

        return view('auth.register-success');
    }
}
