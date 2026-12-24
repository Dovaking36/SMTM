<?php

namespace App\Http\Controllers;

use App\Http\Requests\Company\StoreCompanyUserRequest;
use App\Models\Company;
use App\Services\CompanyService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use InvalidArgumentException;

class CompanyUserController extends Controller
{
    public function __construct(private readonly CompanyService $companies) {}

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
        $company = $this->manageableCompany($request);
        $data = $request->validated();

        try {
            $member = $this->companies->addMemberByEmail($company, $data['email'], $data['role']);
        } catch (InvalidArgumentException $exception) {
            return back()->withErrors(['email' => $exception->getMessage()])->withInput();
        }

        return redirect()->route('company.show')
            ->with('status', $member->name.' добавлен(а) в компанию.');
    }

    private function manageableCompany(Request $request): Company
    {
        $company = $request->user()->company;
        abort_if($company === null, 403);
        Gate::authorize('manage', $company);

        return $company;
    }
}
