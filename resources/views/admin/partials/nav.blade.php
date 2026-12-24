<nav aria-label="Разделы администрирования" class="flex items-center gap-1 overflow-x-auto border-b border-slate-200">
    <a href="{{ route('admin.tickets.index') }}" @class([
        '-mb-px shrink-0 border-b-2 px-4 py-2.5 text-sm font-medium transition',
        'border-blue-600 text-blue-700' => request()->routeIs('admin.tickets.*'),
        'border-transparent text-slate-500 hover:border-slate-300 hover:text-slate-800' => ! request()->routeIs('admin.tickets.*'),
    ])>
        Заявки
    </a>
    <a href="{{ route('admin.users.index') }}" @class([
        '-mb-px shrink-0 border-b-2 px-4 py-2.5 text-sm font-medium transition',
        'border-blue-600 text-blue-700' => request()->routeIs('admin.users.*'),
        'border-transparent text-slate-500 hover:border-slate-300 hover:text-slate-800' => ! request()->routeIs('admin.users.*'),
    ])>
        Пользователи
    </a>
</nav>
