<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Models\Scopes\CompanyScope;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(): View
    {
        Gate::authorize('viewAnyRoles', User::class);

        $users = User::query()
            ->withoutGlobalScope(CompanyScope::class)
            ->with(['role', 'company'])
            ->orderBy('name')
            ->get();

        $roles = Role::query()
            ->whereIn('name', [Role::APP_ADMIN, Role::ADMIN, Role::EMPLOYEE, Role::USER])
            ->orderBy('id')
            ->get();

        return view('admin.users.index', compact('users', 'roles'));
    }

    public function updateRole(Request $request, User $user): RedirectResponse
    {
        Gate::authorize('updateRole', $user);

        $data = $request->validate([
            'role_id' => ['required', Rule::exists('roles', 'id')],
        ]);

        if ($user->is($request->user())) {
            throw ValidationException::withMessages([
                'role_id' => 'Нельзя менять собственную роль.',
            ]);
        }

        $user->update(['role_id' => $data['role_id']]);

        return redirect()
            ->route('admin.users.index')
            ->with('status', "Роль пользователя {$user->email} обновлена.");
    }
}
