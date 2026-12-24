<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\Scopes\CompanyScope;
use App\Models\TicketCategory;
use App\Models\TicketPriority;
use App\Models\TicketStatus;
use App\Services\CompanyContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CompanyDictionaryController extends Controller
{
    public function __construct(private readonly CompanyContext $context) {}

    public function statuses(Request $request, Company $company): View
    {
        Gate::authorize('manageDictionaries', $company);

        $statuses = TicketStatus::query()
            ->withoutGlobalScope(CompanyScope::class)
            ->where('company_id', $company->id)
            ->withCount(['tickets' => fn ($query) => $query->withoutGlobalScope(CompanyScope::class)])
            ->orderBy('sort_order')
            ->get();

        return view('companies.statuses', compact('company', 'statuses'));
    }

    public function storeStatus(Request $request, Company $company): RedirectResponse
    {
        Gate::authorize('manageDictionaries', $company);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:150', Rule::unique('ticket_statuses', 'name')->where(fn ($query) => $query->where('company_id', $company->id))],
            'sort_order' => ['required', 'integer', 'min:1', 'max:99'],
            'is_closed' => ['sometimes', 'boolean'],
        ]);

        $status = $this->context->run($company, fn (): TicketStatus => TicketStatus::query()->create([
            'name' => $data['name'],
            'sort_order' => $data['sort_order'],
            'is_closed' => (bool) ($data['is_closed'] ?? false),
        ]));

        return redirect()
            ->route('companies.statuses', $company)
            ->with('status', "Статус «{$status->name}» добавлен.");
    }

    public function updateStatus(Request $request, Company $company, TicketStatus $status): RedirectResponse
    {
        Gate::authorize('manageDictionaries', $company);
        $this->ensureBelongsToCompany($status, $company);

        $data = $request->validate([
            'is_active' => ['required', 'boolean'],
        ]);

        $status->update(['is_active' => $data['is_active']]);

        return redirect()
            ->route('companies.statuses', $company)
            ->with('status', $data['is_active'] ? "Статус «{$status->name}» активирован." : "Статус «{$status->name}» деактивирован.");
    }

    public function priorities(Request $request, Company $company): View
    {
        Gate::authorize('manageDictionaries', $company);

        $priorities = TicketPriority::query()
            ->withoutGlobalScope(CompanyScope::class)
            ->where('company_id', $company->id)
            ->withCount(['tickets' => fn ($query) => $query->withoutGlobalScope(CompanyScope::class)])
            ->orderBy('level')
            ->get();

        return view('companies.priorities', compact('company', 'priorities'));
    }

    public function storePriority(Request $request, Company $company): RedirectResponse
    {
        Gate::authorize('manageDictionaries', $company);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:150', Rule::unique('ticket_priorities', 'name')->where(fn ($query) => $query->where('company_id', $company->id))],
            'level' => ['required', 'integer', 'min:1', 'max:99', Rule::unique('ticket_priorities', 'level')->where(fn ($query) => $query->where('company_id', $company->id))],
        ]);

        $priority = $this->context->run($company, fn (): TicketPriority => TicketPriority::query()->create([
            'name' => $data['name'],
            'level' => $data['level'],
        ]));

        return redirect()
            ->route('companies.priorities', $company)
            ->with('status', "Приоритет «{$priority->name}» добавлен.");
    }

    public function updatePriority(Request $request, Company $company, TicketPriority $priority): RedirectResponse
    {
        Gate::authorize('manageDictionaries', $company);
        $this->ensureBelongsToCompany($priority, $company);

        $data = $request->validate([
            'is_active' => ['required', 'boolean'],
        ]);

        $priority->update(['is_active' => $data['is_active']]);

        return redirect()
            ->route('companies.priorities', $company)
            ->with('status', $data['is_active'] ? "Приоритет «{$priority->name}» активирован." : "Приоритет «{$priority->name}» деактивирован.");
    }

    public function categories(Request $request, Company $company): View
    {
        Gate::authorize('manageDictionaries', $company);

        $categories = TicketCategory::query()
            ->withoutGlobalScope(CompanyScope::class)
            ->where('company_id', $company->id)
            ->with('parent')
            ->withCount([
                'tickets' => fn ($query) => $query->withoutGlobalScope(CompanyScope::class),
                'knowledgeBaseArticles' => fn ($query) => $query->withoutGlobalScope(CompanyScope::class),
            ])
            ->orderBy('name')
            ->get();

        return view('companies.categories', compact('company', 'categories'));
    }

    public function storeCategory(Request $request, Company $company): RedirectResponse
    {
        Gate::authorize('manageDictionaries', $company);

        $parentId = $request->input('parent_id');

        $data = $request->validate([
            'name' => [
                'required',
                'string',
                'max:150',
                Rule::unique('ticket_categories', 'name')->where(function ($query) use ($company, $parentId): void {
                    $query->where('company_id', $company->id);

                    if ($parentId === null) {
                        $query->whereNull('parent_id');
                    } else {
                        $query->where('parent_id', $parentId);
                    }
                }),
            ],
            'parent_id' => ['nullable', Rule::exists('ticket_categories', 'id')->where(fn ($query) => $query->where('company_id', $company->id)->where('is_active', true))],
            'description' => ['nullable', 'string', 'max:500'],
        ]);

        $category = $this->context->run($company, fn (): TicketCategory => TicketCategory::query()->create([
            'name' => $data['name'],
            'parent_id' => $data['parent_id'] ?? null,
            'description' => $data['description'] ?? null,
        ]));

        return redirect()
            ->route('companies.categories', $company)
            ->with('status', "Категория «{$category->name}» добавлена.");
    }

    public function updateCategory(Request $request, Company $company, TicketCategory $category): RedirectResponse
    {
        Gate::authorize('manageDictionaries', $company);
        $this->ensureBelongsToCompany($category, $company);

        $data = $request->validate([
            'is_active' => ['required', 'boolean'],
        ]);

        $category->update(['is_active' => $data['is_active']]);

        return redirect()
            ->route('companies.categories', $company)
            ->with('status', $data['is_active'] ? "Категория «{$category->name}» активирована." : "Категория «{$category->name}» деактивирована.");
    }

    private function ensureBelongsToCompany(TicketStatus|TicketPriority|TicketCategory $model, Company $company): void
    {
        if ((int) $model->company_id !== (int) $company->id) {
            abort(404);
        }
    }
}
