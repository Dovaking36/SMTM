<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\Role;
use App\Models\Scopes\CompanyScope;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CompanyUserController extends Controller
{
    public function index(Request $request, Company $company): View
    {
        $this->authorizeAccess($request->user(), $company);

        $members = $company->members()
            ->withoutGlobalScope(CompanyScope::class)
            ->with('role')
            ->orderBy('name')
            ->get();

        $roles = Role::query()
            ->whereIn('name', [Role::ADMIN, Role::EMPLOYEE, Role::USER])
            ->orderBy('id')
            ->get();

        return view('companies.users', compact('company', 'members', 'roles'));
    }

    public function store(Request $request, Company $company): RedirectResponse
    {
        $this->authorizeAccess($request->user(), $company);

        $data = $request->validate([
            'email' => ['required', 'string', 'email'],
            'role_id' => ['required', Rule::exists('roles', 'id')->where(fn ($query) => $query->whereIn('name', [Role::EMPLOYEE, Role::USER]))],
        ]);

        $target = User::query()
            ->withoutGlobalScope(CompanyScope::class)
            ->where('email', $data['email'])
            ->first();

        if ($target === null) {
            throw ValidationException::withMessages([
                'email' => 'Пользователь с таким email не найден. Сначала он должен зарегистрироваться.',
            ]);
        }

        if ($target->isAppAdmin()) {
            throw ValidationException::withMessages([
                'email' => 'Нельзя добавить администратора приложения как участника компании.',
            ]);
        }

        if ($target->companies()->whereKey($company->id)->exists()) {
            throw ValidationException::withMessages([
                'email' => 'Пользователь уже состоит в этой компании.',
            ]);
        }

        $target->companies()->attach($company->id);

        DB::table('users')->where('id', $target->id)->update([
            'company_id' => $company->id,
            'role_id' => $data['role_id'],
        ]);

        return redirect()
            ->route('companies.users', $company)
            ->with('status', "Пользователь {$target->email} добавлен в компанию.");
    }

    public function switchCompany(Request $request): RedirectResponse
    {
        $user = $request->user();

        $data = $request->validate([
            'company_id' => ['required', 'integer'],
        ]);

        $company = $user->companies()->whereKey($data['company_id'])->first();

        if ($company === null || ! $company->is_active) {
            throw ValidationException::withMessages([
                'company_id' => 'Недоступная компания.',
            ]);
        }

        DB::table('users')->where('id', $user->id)->update(['company_id' => $company->id]);

        return redirect()
            ->route('tickets.index')
            ->with('status', "Компания переключена на «{$company->name}».");
    }

    public function updateRole(Request $request, Company $company, int $userId): RedirectResponse
    {
        $this->authorizeAccess($request->user(), $company);

        $user = $this->memberOfCompany($company, $userId);

        if ($user->is($request->user())) {
            throw ValidationException::withMessages([
                'role_id' => 'Нельзя менять собственную роль.',
            ]);
        }

        if ($user->isAppAdmin()) {
            abort(403);
        }

        $data = $request->validate([
            'role_id' => ['required', Rule::exists('roles', 'id')->where(fn ($query) => $query->whereIn('name', [Role::ADMIN, Role::EMPLOYEE, Role::USER]))],
        ]);

        $user->update(['role_id' => $data['role_id']]);

        return redirect()
            ->route('companies.users', $company)
            ->with('status', "Роль пользователя {$user->email} обновлена.");
    }

    public function toggleActive(Request $request, Company $company, int $userId): RedirectResponse
    {
        $this->authorizeAccess($request->user(), $company);

        $user = $this->memberOfCompany($company, $userId);

        if ($user->is($request->user())) {
            throw ValidationException::withMessages([
                'is_active' => 'Нельзя деактивировать самого себя.',
            ]);
        }

        if ($user->isAppAdmin()) {
            abort(403);
        }

        $data = $request->validate([
            'is_active' => ['required', 'boolean'],
        ]);

        $user->update(['is_active' => $data['is_active']]);

        return redirect()
            ->route('companies.users', $company)
            ->with('status', $data['is_active'] ? "Пользователь {$user->email} активирован." : "Пользователь {$user->email} деактивирован.");
    }

    public function destroy(Request $request, Company $company, int $userId): RedirectResponse
    {
        $this->authorizeAccess($request->user(), $company);

        $user = $this->memberOfCompany($company, $userId);

        if ($user->is($request->user())) {
            throw ValidationException::withMessages([
                'user' => 'Нельзя исключить самого себя.',
            ]);
        }

        if ($user->isAppAdmin()) {
            abort(403);
        }

        $user->companies()->detach($company->id);

        if ((int) $user->company_id === (int) $company->id) {
            $nextCompanyId = $user->companies()->first()?->id;

            DB::table('users')->where('id', $user->id)->update(['company_id' => $nextCompanyId]);
        }

        return redirect()
            ->route('companies.users', $company)
            ->with('status', "Пользователь {$user->email} исключён из компании.");
    }

    private function memberOfCompany(Company $company, int $userId): User
    {
        $user = User::query()
            ->withoutGlobalScope(CompanyScope::class)
            ->whereKey($userId)
            ->firstOrFail();

        if (! $user->companies()->whereKey($company->id)->exists()) {
            abort(404);
        }

        return $user;
    }

    private function authorizeAccess(User $user, Company $company): void
    {
        if ($user->isAppAdmin()) {
            return;
        }

        if ($user->isCompanyAdmin()
            && (int) $user->company_id === (int) $company->id
            && $user->companies()->whereKey($company->id)->exists()) {
            return;
        }

        abort(403);
    }
}
