<?php

namespace App\Http\Controllers;

use App\Http\Requests\Company\StoreCompanyRequest;
use App\Models\Company;
use App\Services\CompanyService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class CompanyController extends Controller
{
    public function __construct(private readonly CompanyService $companies) {}

    public function create(Request $request): View|RedirectResponse
    {
        $user = $request->user();

        if ($user->isPlatformAdmin()) {
            return redirect()->route('admin.companies.index');
        }

        if ($user->company_id !== null) {
            return redirect()->route('company.show');
        }

        return view('companies.create');
    }

    public function store(StoreCompanyRequest $request): RedirectResponse
    {
        Gate::authorize('create', Company::class);

        $company = $this->companies->createForOwner($request->user(), $request->validated('name'));

        return redirect()->route('company.show')->with('status', 'Компания «'.$company->name.'» создана.');
    }
}
