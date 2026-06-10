<?php

namespace App\Livewire\Auth;

use Livewire\Component;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Livewire\Attributes\Title;

#[Title('Login - My Indomaret')]
class Login extends Component
{
    public string $login = '';
    public string $password = '';
    public bool $remember = false;

    protected array $rules = [
        'login' => 'required|min:3',
        'password' => 'required|min:8',
    ];

    protected array $messages = [
        'password.min' => 'Password minimal 8 karakter.',
    ];

    /**
     * Throttle key based on login identifier + IP address.
     */
    protected function throttleKey(): string
    {
        return Str::transliterate(Str::lower($this->login) . '|' . request()->ip());
    }

    public function authenticate()
    {
        $this->validate();

        // Rate limiting: max 5 attempts per minute
        if (RateLimiter::tooManyAttempts($this->throttleKey(), 5)) {
            $seconds = RateLimiter::availableIn($this->throttleKey());
            $this->addError('login', "Terlalu banyak percobaan login. Coba lagi dalam {$seconds} detik.");
            return;
        }

        // Check if the input is an email or a username
        $fieldType = filter_var($this->login, FILTER_VALIDATE_EMAIL) ? 'email' : 'username';

        if ($fieldType === 'username') {
            $allowUsername = \App\Models\Setting::get('allow_username_login', true);
            if (!$allowUsername) {
                $this->addError('login', 'Login menggunakan Username telah dinonaktifkan oleh Owner.');
                return;
            }
        }

        if (Auth::attempt([$fieldType => $this->login, 'password' => $this->password], $this->remember)) {
            $user = Auth::user();

            if (!$user->isActive()) {
                Auth::logout();
                session()->flash('error', 'Akun Anda telah dinonaktifkan.');
                return;
            }

            RateLimiter::clear($this->throttleKey());
            session()->regenerate();

            // Redirect based on role
            return match ($user->role) {
                'admin' => redirect()->intended(route('admin.dashboard')),
                'manager' => redirect()->intended(route('manager.dashboard')),
                'kasir' => redirect()->intended(route('pos.console')),
                default => redirect()->route('login'),
            };
        }

        // Increment rate limiter on failure
        RateLimiter::hit($this->throttleKey(), 60);

        $remaining = RateLimiter::remaining($this->throttleKey(), 5);
        $message = 'Email/Username atau password yang Anda masukkan salah.';
        if ($remaining <= 2 && $remaining > 0) {
            $message .= " Sisa percobaan: {$remaining}.";
        }

        $this->addError('login', $message);
    }

    public function render()
    {
        return view('livewire.auth.login')->layout('layouts.auth');
    }
}
