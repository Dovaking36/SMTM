<!doctype html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'SMTM — Service Desk')</title>
    @vite(['resources/css/app.css'])
</head>
<body class="min-h-screen bg-slate-50 font-sans text-slate-900 antialiased">
<div class="min-h-screen">
    <header class="sticky top-0 z-30 border-b border-slate-200 bg-white/95 backdrop-blur">
        <div class="mx-auto flex min-h-16 max-w-7xl flex-wrap items-center justify-between gap-x-5 gap-y-2 px-4 py-3 sm:px-6 lg:px-8">
            <a href="{{ route('tickets.index') }}" class="flex shrink-0 items-center gap-3">
                <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-blue-600 text-white shadow-sm">
                    <svg aria-hidden="true" class="h-5 w-5" viewBox="0 0 24 24" fill="none">
                        <path d="M4.5 13.5v-2a7.5 7.5 0 0 1 15 0v2M4.5 13.5H7a2 2 0 0 1 2 2v2a2 2 0 0 1-2 2H6a3 3 0 0 1-3-3v-1a2 2 0 0 1 1.5-2ZM19.5 13.5H17a2 2 0 0 0-2 2v2a2 2 0 0 0 2 2h1a3 3 0 0 0 3-3v-1a2 2 0 0 0-1.5-2ZM19 19.5a4 4 0 0 1-4 2h-2" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                </span>
                <span>
                    <span class="block text-sm font-bold tracking-tight text-slate-950">SMTM</span>
                    <span class="block text-[10px] font-semibold uppercase tracking-[0.16em] text-slate-400">Service Desk</span>
                </span>
            </a>

            @auth
                @php
                    $companyTabActive = request()->routeIs(
                        'companies.show',
                        'companies.edit',
                        'companies.users',
                        'companies.departments',
                        'companies.statuses',
                        'companies.priorities',
                        'companies.categories',
                        'companies.sla',
                    );
                @endphp
                <nav aria-label="Основная навигация" class="order-3 flex w-full items-center gap-1 sm:order-none sm:w-auto">
                    <a href="{{ route('tickets.index') }}" @class([
                        'rounded-lg px-3 py-2 text-sm font-medium transition',
                        'bg-blue-50 text-blue-700' => request()->routeIs('tickets.*'),
                        'text-slate-600 hover:bg-slate-100 hover:text-slate-900' => ! request()->routeIs('tickets.*'),
                    ])>
                        Заявки
                    </a>
                    <a href="{{ route('kb.index') }}" @class([
                        'rounded-lg px-3 py-2 text-sm font-medium transition',
                        'bg-blue-50 text-blue-700' => request()->routeIs('kb.*'),
                        'text-slate-600 hover:bg-slate-100 hover:text-slate-900' => ! request()->routeIs('kb.*'),
                    ])>
                        База знаний
                    </a>
                    @if (auth()->user()->isAppAdmin())
                        <a href="{{ route('admin.tickets.index') }}" @class([
                            'rounded-lg px-3 py-2 text-sm font-medium transition',
                            'bg-blue-50 text-blue-700' => request()->routeIs('admin.*'),
                            'text-slate-600 hover:bg-slate-100 hover:text-slate-900' => ! request()->routeIs('admin.*'),
                        ])>
                            Админ-панель
                        </a>
                        <a href="{{ route('companies.index') }}" @class([
                            'rounded-lg px-3 py-2 text-sm font-medium transition',
                            'bg-blue-50 text-blue-700' => request()->routeIs('companies.*'),
                            'text-slate-600 hover:bg-slate-100 hover:text-slate-900' => ! request()->routeIs('companies.*'),
                        ])>
                            Компании
                        </a>
                    @elseif (auth()->user()->isCompanyAdmin())
                        <a href="{{ route('companies.show', auth()->user()->company_id) }}" @class([
                            'rounded-lg px-3 py-2 text-sm font-medium transition',
                            'bg-blue-50 text-blue-700' => $companyTabActive,
                            'text-slate-600 hover:bg-slate-100 hover:text-slate-900' => ! $companyTabActive,
                        ])>
                            Компания
                        </a>
                    @endif
                </nav>

                <div class="ml-auto flex items-center gap-3 sm:ml-0">
                    <div class="hidden text-right sm:block">
                        <p class="max-w-44 truncate text-sm font-semibold text-slate-800">{{ auth()->user()->name }}</p>
                        <p class="text-xs text-slate-500">{{ auth()->user()->role?->label() }}</p>
                        @if (auth()->user()->companies->count() > 1)
                            <p class="mt-0.5 text-xs text-slate-400">Компания: {{ auth()->user()->company?->name }}</p>
                        @endif
                    </div>
                    @if (auth()->user()->companies->count() > 1)
                        <form method="POST" action="{{ route('company.switch') }}" class="flex items-center">
                            @csrf
                            <select name="company_id" onchange="this.form.submit()" aria-label="Переключить компанию"
                                    class="rounded-lg border border-slate-200 bg-white px-2.5 py-2 text-sm font-medium text-slate-600 outline-none transition focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10">
                                @foreach (auth()->user()->companies as $memberCompany)
                                    <option value="{{ $memberCompany->id }}" @selected($memberCompany->id === auth()->user()->company_id)>{{ $memberCompany->name }}</option>
                                @endforeach
                            </select>
                        </form>
                    @endif
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="rounded-lg border border-slate-200 px-3 py-2 text-sm font-medium text-slate-600 transition hover:border-slate-300 hover:bg-slate-50 hover:text-slate-900 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2">
                            Выйти
                        </button>
                    </form>
                </div>
            @endauth
        </div>
    </header>

    <main class="mx-auto max-w-7xl px-4 py-8 sm:px-6 sm:py-10 lg:px-8">
        @if (session('status'))
            <div class="mx-auto mb-6 max-w-5xl">
                <div role="status" class="flex items-start gap-3 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                    <svg aria-hidden="true" class="mt-0.5 h-5 w-5 shrink-0" viewBox="0 0 20 20" fill="none">
                        <path d="m5 10 3.2 3.2L15.5 6" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                    <span>{{ session('status') }}</span>
                </div>
            </div>
        @endif

        @if ($errors->any())
            <div class="mx-auto mb-6 max-w-5xl">
                <div role="alert" class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                    <p class="font-semibold">Проверьте введённые данные</p>
                    <ul class="mt-2 list-inside list-disc space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            </div>
        @endif

        @yield('content')
    </main>
</div>
</body>
</html>
