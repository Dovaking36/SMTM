<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\Scopes\CompanyScope;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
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

        return view('companies.users', compact('company', 'members'));
    }

    public function store(Request $request, Company $company): RedirectResponse
    {
        $this->authorizeAccess($request->user(), $company);

        $data = $request->validate([
            'email' => ['required', 'string', 'email'],
        ]);

        $target = User::query()
            ->withoutGlobalScope(CompanyScope::class)
            ->where('email', $data['email'])
            ->first();

        if ($target === null) {
            throw ValidationException::withMessages([
                'email' => 'Пользователь с таким email не найден.',
            ]);
        }

        if ($target->companies()->whereKey($company->id)->exists()) {
            throw ValidationException::withMessages([
                'email' => 'Пользователь уже состоит в этой компании.',
            ]);
        }

        $target->companies()->attach($company->id);

        if ((int) $target->company_id !== (int) $company->id) {
            DB::table('users')->where('id', $target->id)->update(['company_id' => $company->id]);
        }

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
