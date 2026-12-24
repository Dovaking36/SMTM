<?php

namespace App\Http\Controllers;

use App\Http\Requests\Company\StoreCompanyUserRequest;
use App\Models\Company;
use App\Models\Role;
use App\Services\UserService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class CompanyUserController extends Controller
{
    public function __construct(private readonly UserService $users) {}

    public function index(Request $request): View
    {
        $company = $this->manageableCompany($request);

        return view('companies.show', [
            'company' => $company,
            'users' => $company->users()->with('role')->orderBy('name')->get(['id', 'name', 'email', 'role_id', 'is_active']),
        ]);
    }

    public function create(Request $request): View
    {
        $this->manageableCompany($request);

        return view('companies.users.create');
    }

    public function store(StoreCompanyUserRequest $request): RedirectResponse
    {
        $this->manageableCompany($request);
        $data = $request->validated();

        $this->users->create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => $data['password'],
            'phone' => $data['phone'] ?? null,
            'role_id' => Role::query()->where('name', $data['role'])->value('id'),
        ]);

        return redirect()->route('company.show')->with('status', 'Пользователь добавлен в компанию.');
    }

    private function manageableCompany(Request $request): Company
    {
        $company = $request->user()->company;
        abort_if($company === null, 403);
        Gate::authorize('manage', $company);

        return $company;
    }
}
