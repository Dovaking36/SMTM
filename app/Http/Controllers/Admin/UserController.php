<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\Role;
use App\Models\Scopes\CompanyScope;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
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

        $companies = Company::query()->orderBy('name')->get(['id', 'name', 'is_active']);

        return view('admin.users.index', compact('users', 'roles', 'companies'));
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

    public function updateCompany(Request $request, User $user): RedirectResponse
    {
        Gate::authorize('updateCompany', $user);

        $data = $request->validate([
            'company_id' => [
                'nullable',
                Rule::exists('companies', 'id')->where(fn ($query) => $query->where('is_active', true)),
            ],
        ]);

        $companyId = $data['company_id'] ?? null;

        DB::table('users')->where('id', $user->id)->update(['company_id' => $companyId]);

        if ($companyId !== null) {
            $user->companies()->syncWithoutDetaching([(int) $companyId]);
        }

        $companyName = $companyId === null
            ? '—'
            : Company::query()->whereKey($companyId)->value('name');

        return redirect()
            ->route('admin.users.index')
            ->with('status', "Компания пользователя {$user->email} изменена на «{$companyName}».");
    }
}
