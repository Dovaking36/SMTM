<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\User;
use App\Services\UserService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function create(): View
    {
        return view('auth.login');
    }

    public function store(LoginRequest $request, UserService $users): RedirectResponse
    {
        $credentials = $request->validated();
        $throttleKey = Str::transliterate(Str::lower($credentials['email']).'|'.$request->ip());

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            throw ValidationException::withMessages([
                'email' => "Слишком много попыток входа. Попробуйте через {$seconds} сек.",
            ]);
        }

        $remember = (bool) ($credentials['remember'] ?? false);

        if (! Auth::attempt([
            'email' => $credentials['email'],
            'password' => $credentials['password'],
            'is_active' => true,
        ], $remember)) {
            RateLimiter::hit($throttleKey, 60);

            throw ValidationException::withMessages([
                'email' => 'Неверный email или пароль.',
            ]);
        }

        $user = $request->user();

        if ($user === null || ($user->company_id !== null && ! $user->company?->is_active)) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            RateLimiter::hit($throttleKey, 60);

            throw ValidationException::withMessages([
                'email' => 'Учётная запись или компания неактивны.',
            ]);
        }

        RateLimiter::clear($throttleKey);
        $request->session()->regenerate();
        $users->recordLogin($user);

        return redirect()->intended($this->redirectTarget($user));
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    private function redirectTarget(User $user): string
    {
        return match (true) {
            $user->isPlatformAdmin() => route('admin.companies.index'),
            $user->company_id === null => route('companies.create'),
            default => route('tickets.index'),
        };
    }
}
