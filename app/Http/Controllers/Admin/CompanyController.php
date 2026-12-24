<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CompanyController extends Controller
{
    public function index(): View
    {
        $companies = Company::query()
            ->with('owner:id,name,email')
            ->withCount('users', 'tickets')
            ->orderBy('id')
            ->paginate(25);

        return view('admin.companies.index', compact('companies'));
    }

    public function show(Company $company): View
    {
        return view('admin.companies.show', [
            'company' => $company->load('owner:id,name,email'),
            'users' => $company->users()->with('role')->orderBy('name')->get(['id', 'name', 'email', 'role_id', 'is_active', 'is_platform_admin', 'last_login_at']),
            'tickets' => $company->tickets()
                ->with(['status', 'priority', 'requester'])
                ->latest()
                ->paginate(25),
        ]);
    }

    public function updateStatus(Request $request, Company $company): RedirectResponse
    {
        $data = $request->validate([
            'is_active' => ['required', 'boolean'],
        ]);

        $company->update(['is_active' => $data['is_active']]);

        return redirect()->route('admin.companies.show', $company);
    }

    public function updateUser(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate([
            'is_active' => ['required', 'boolean'],
        ]);

        $user->update(['is_active' => $data['is_active']]);

        return $user->company_id !== null
            ? redirect()->route('admin.companies.show', $user->company_id)
            : redirect()->route('admin.companies.index');
    }
}
