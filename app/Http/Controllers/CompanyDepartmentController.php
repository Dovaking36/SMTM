<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\Department;
use App\Models\Scopes\CompanyScope;
use App\Services\CompanyContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CompanyDepartmentController extends Controller
{
    public function __construct(private readonly CompanyContext $context) {}

    public function index(Request $request, Company $company): View
    {
        Gate::authorize('manageDepartments', $company);

        $departments = Department::query()
            ->withoutGlobalScope(CompanyScope::class)
            ->where('company_id', $company->id)
            ->withCount([
                'users' => fn ($query) => $query->withoutGlobalScope(CompanyScope::class),
                'tickets' => fn ($query) => $query->withoutGlobalScope(CompanyScope::class),
            ])
            ->orderBy('name')
            ->get();

        return view('companies.departments', compact('company', 'departments'));
    }

    public function store(Request $request, Company $company): RedirectResponse
    {
        Gate::authorize('manageDepartments', $company);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:150', Rule::unique('departments', 'name')->where(fn ($query) => $query->where('company_id', $company->id))],
            'description' => ['nullable', 'string'],
        ]);

        $department = $this->context->run($company, fn (): Department => Department::query()->create([
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
        ]));

        return redirect()
            ->route('companies.departments', $company)
            ->with('status', "Отдел «{$department->name}» добавлен.");
    }

    public function update(Request $request, Company $company, Department $department): RedirectResponse
    {
        Gate::authorize('manageDepartments', $company);

        if ((int) $department->company_id !== (int) $company->id) {
            abort(404);
        }

        $data = $request->validate([
            'is_active' => ['required', 'boolean'],
        ]);

        $department->update(['is_active' => $data['is_active']]);

        $message = $data['is_active']
            ? "Отдел «{$department->name}» активирован."
            : "Отдел «{$department->name}» деактивирован.";

        return redirect()
            ->route('companies.departments', $company)
            ->with('status', $message);
    }
}
