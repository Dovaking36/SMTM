<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\Scopes\CompanyScope;
use App\Models\SlaPolicy;
use App\Services\CompanyContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CompanySlaController extends Controller
{
    public function __construct(private readonly CompanyContext $context) {}

    public function index(Request $request, Company $company): View
    {
        Gate::authorize('manageDictionaries', $company);

        $policies = SlaPolicy::query()
            ->withoutGlobalScope(CompanyScope::class)
            ->where('company_id', $company->id)
            ->withCount(['tickets' => fn ($query) => $query->withoutGlobalScope(CompanyScope::class)])
            ->orderBy('name')
            ->get();

        return view('companies.sla', compact('company', 'policies'));
    }

    public function store(Request $request, Company $company): RedirectResponse
    {
        Gate::authorize('manageDictionaries', $company);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:150', Rule::unique('sla_policies', 'name')->where(fn ($query) => $query->where('company_id', $company->id))],
            'description' => ['nullable', 'string', 'max:500'],
            'response_time_minutes' => ['required', 'integer', 'min:1', 'max:44640'],
            'resolution_time_minutes' => ['required', 'integer', 'min:1', 'max:44640'],
        ]);

        $policy = $this->context->run($company, fn (): SlaPolicy => SlaPolicy::query()->create([
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
            'response_time_minutes' => $data['response_time_minutes'],
            'resolution_time_minutes' => $data['resolution_time_minutes'],
        ]));

        return redirect()
            ->route('companies.sla', $company)
            ->with('status', "SLA-политика «{$policy->name}» добавлена.");
    }

    public function update(Request $request, Company $company, SlaPolicy $slaPolicy): RedirectResponse
    {
        Gate::authorize('manageDictionaries', $company);

        if ((int) $slaPolicy->company_id !== (int) $company->id) {
            abort(404);
        }

        $data = $request->validate([
            'is_active' => ['required', 'boolean'],
        ]);

        $slaPolicy->update(['is_active' => $data['is_active']]);

        return redirect()
            ->route('companies.sla', $company)
            ->with('status', $data['is_active'] ? "SLA-политика «{$slaPolicy->name}» активирована." : "SLA-политика «{$slaPolicy->name}» деактивирована.");
    }
}
