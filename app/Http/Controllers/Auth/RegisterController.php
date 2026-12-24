<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class RegisterController extends Controller
{
    public function create(): View
    {
        return view('auth.register');
    }

    public function store(RegisterRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $userRoleId = Role::query()->where('name', Role::USER)->value('id');

        $user = User::query()->create([
            'company_id' => null,
            'role_id' => $userRoleId,
            'name' => $data['name'],
            'email' => $data['email'],
            'password_hash' => $data['password'],
            'is_active' => true,
            'is_platform_admin' => false,
        ]);

        Auth::login($user->refresh());
        $request->session()->regenerate();

        return redirect()->route('companies.create');
    }
}
