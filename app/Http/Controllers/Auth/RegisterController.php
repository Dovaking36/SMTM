<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class RegisterController extends Controller
{
    public function create(): View
    {
        return view('auth.register');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $roleId = Role::query()->where('name', Role::USER)->value('id');
        $isExampleEmail = Str::endsWith(Str::lower($data['email']), '@example.com');

        $user = User::query()->create([
            'company_id' => null,
            'role_id' => $roleId,
            'name' => Str::before($data['email'], '@'),
            'email' => $data['email'],
            'password_hash' => $data['password'],
            'is_active' => true,
            'email_verified_at' => $isExampleEmail ? now() : null,
        ]);

        if (! $isExampleEmail) {
            $user->sendEmailVerificationNotification();
            event(new Registered($user));
        }

        Auth::login($user);
        $request->session()->regenerate();

        if ($isExampleEmail) {
            return redirect()->route('account.no-company');
        }

        return redirect()->route('verification.notice');
    }
}
