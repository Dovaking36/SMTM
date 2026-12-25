<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\Scopes\CompanyScope;
use App\Models\Ticket;
use App\Services\CompanyService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CompanyController extends Controller
{
    public function __construct(private readonly CompanyService $companies) {}

    public function index(): View
    {
        Gate::authorize('viewAny', Company::class);

        $companies = Company::query()
            ->withCount(['users' => fn ($query) => $query->withoutGlobalScope(CompanyScope::class)])
            ->withCount(['tickets' => fn ($query) => $query->withoutGlobalScope(CompanyScope::class)])
            ->orderBy('name')
            ->get();

        return view('companies.index', compact('companies'));
    }

    public function show(Company $company): View
    {
        Gate::authorize('view', $company);

        $company->loadCount([
            'members' => fn ($query) => $query->withoutGlobalScope(CompanyScope::class),
            'tickets' => fn ($query) => $query->withoutGlobalScope(CompanyScope::class),
        ]);

        $openTicketsCount = Ticket::query()
            ->withoutGlobalScope(CompanyScope::class)
            ->where('company_id', $company->id)
            ->whereHas('status', fn ($query) => $query->withoutGlobalScope(CompanyScope::class)->where('is_closed', false))
            ->count();

        return view('companies.show', compact('company', 'openTicketsCount'));
    }

    public function create(): View
    {
        Gate::authorize('create', Company::class);

        return view('companies.create');
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', Company::class);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:150', Rule::unique('companies', 'name')],
        ]);

        $user = $request->user();
        $owner = $user->isAppAdmin() ? null : $user;
        $company = $this->companies->create($data, $owner);

        if ($owner !== null) {
            $user->refresh();
            $request->session()->forget('url.intended');

            return redirect()->route('companies.show', $company)->with('status', 'Компания создана. Вы назначены администратором.');
        }

        return redirect()->route('companies.index')->with('status', 'Компания создана.');
    }

    public function edit(Company $company): View
    {
        Gate::authorize('update', $company);

        return view('companies.edit', compact('company'));
    }

    public function update(Request $request, Company $company): RedirectResponse
    {
        Gate::authorize('update', $company);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:150', Rule::unique('companies', 'name')->ignore($company->id)],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $isActive = $data['is_active'] ?? $company->is_active;

        if ($company->is_active && ! $isActive && (int) $company->id === (int) $request->user()->company_id) {
            throw ValidationException::withMessages([
                'is_active' => 'Нельзя деактивировать свою компанию.',
            ]);
        }

        $this->companies->update($company, [
            'name' => $data['name'],
            'is_active' => $isActive,
        ]);

        $target = $request->user()->isAppAdmin()
            ? route('companies.index')
            : route('companies.show', $company);

        return redirect()->to($target)->with('status', 'Компания обновлена.');
    }
}
