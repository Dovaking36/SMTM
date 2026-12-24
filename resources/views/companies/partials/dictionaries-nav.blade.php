<nav aria-label="Справочники компании" class="mb-6 flex items-center gap-1 overflow-x-auto border-b border-slate-200">
    <a href="{{ route('companies.statuses', $company) }}" @class([
        '-mb-px shrink-0 border-b-2 px-4 py-2.5 text-sm font-medium transition',
        'border-blue-600 text-blue-700' => request()->routeIs('companies.statuses'),
        'border-transparent text-slate-500 hover:border-slate-300 hover:text-slate-800' => ! request()->routeIs('companies.statuses'),
    ])>
        Статусы
    </a>
    <a href="{{ route('companies.priorities', $company) }}" @class([
        '-mb-px shrink-0 border-b-2 px-4 py-2.5 text-sm font-medium transition',
        'border-blue-600 text-blue-700' => request()->routeIs('companies.priorities'),
        'border-transparent text-slate-500 hover:border-slate-300 hover:text-slate-800' => ! request()->routeIs('companies.priorities'),
    ])>
        Приоритеты
    </a>
    <a href="{{ route('companies.categories', $company) }}" @class([
        '-mb-px shrink-0 border-b-2 px-4 py-2.5 text-sm font-medium transition',
        'border-blue-600 text-blue-700' => request()->routeIs('companies.categories'),
        'border-transparent text-slate-500 hover:border-slate-300 hover:text-slate-800' => ! request()->routeIs('companies.categories'),
    ])>
        Категории
    </a>
    <a href="{{ route('companies.sla', $company) }}" @class([
        '-mb-px shrink-0 border-b-2 px-4 py-2.5 text-sm font-medium transition',
        'border-blue-600 text-blue-700' => request()->routeIs('companies.sla'),
        'border-transparent text-slate-500 hover:border-slate-300 hover:text-slate-800' => ! request()->routeIs('companies.sla'),
    ])>
        SLA
    </a>
</nav>
