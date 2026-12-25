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
                    <a href="{{ route('profile.edit') }}" class="hidden rounded-lg text-right transition hover:opacity-80 sm:block">
                        <p class="max-w-44 truncate text-sm font-semibold text-slate-800">{{ auth()->user()->name }}</p>
                        <p class="text-xs text-slate-500">{{ auth()->user()->role?->label() }}</p>
                        @if (auth()->user()->companies->count() > 1)
                            <p class="mt-0.5 text-xs text-slate-400">Компания: {{ auth()->user()->company?->name }}</p>
                        @endif
                    </a>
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
        @if (session('status') || $errors->any())
            <div class="pointer-events-none fixed top-36 right-4 z-50 flex w-[calc(100%-2rem)] max-w-sm flex-col gap-3 sm:w-full lg:top-24">
                @if (session('status'))
                    <div data-toast data-toast-delay="5000" role="status" aria-live="polite" aria-atomic="true"
                         class="toast toast-enter pointer-events-auto flex items-start gap-3 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800 shadow-lg shadow-emerald-900/5">
                        <svg aria-hidden="true" class="mt-0.5 h-5 w-5 shrink-0 text-emerald-600" viewBox="0 0 20 20" fill="none">
                            <path d="m5 10 3.2 3.2L15.5 6" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                        <p class="min-w-0 flex-1 break-words">{{ session('status') }}</p>
                        <button type="button" data-toast-close aria-label="Закрыть уведомление"
                                class="-mt-1 -mr-1 shrink-0 rounded-md p-1 text-emerald-700 transition hover:bg-emerald-100 hover:text-emerald-900 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:ring-offset-2">
                            <svg aria-hidden="true" class="h-4 w-4" viewBox="0 0 20 20" fill="none">
                                <path d="m5.5 5.5 9 9m0-9-9 9" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/>
                            </svg>
                        </button>
                    </div>
                @endif

                @if ($errors->any())
                    <div data-toast data-toast-delay="8000" role="alert" aria-live="assertive" aria-atomic="true"
                         class="toast toast-enter pointer-events-auto flex max-h-[calc(100vh-10rem)] items-start gap-3 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800 shadow-lg shadow-rose-900/5 lg:max-h-[calc(100vh-7rem)]">
                        <svg aria-hidden="true" class="mt-0.5 h-5 w-5 shrink-0 text-rose-600" viewBox="0 0 20 20" fill="none">
                            <path d="M10 6.5v4.25M10 13.75h.01M10 3.5 2.75 16h14.5L10 3.5Z" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                        <div class="min-w-0 flex-1">
                            <p class="font-semibold">Проверьте введённые данные</p>
                            <ul class="mt-2 max-h-48 list-inside list-disc space-y-1 overflow-y-auto pr-1">
                                @foreach ($errors->all() as $error)
                                    <li class="break-words">{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                        <button type="button" data-toast-close aria-label="Закрыть уведомление"
                                class="-mt-1 -mr-1 shrink-0 rounded-md p-1 text-rose-700 transition hover:bg-rose-100 hover:text-rose-900 focus:outline-none focus:ring-2 focus:ring-rose-500 focus:ring-offset-2">
                            <svg aria-hidden="true" class="h-4 w-4" viewBox="0 0 20 20" fill="none">
                                <path d="m5.5 5.5 9 9m0-9-9 9" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/>
                            </svg>
                        </button>
                    </div>
                @endif
            </div>

            <style>
                @keyframes toast-in {
                    from { opacity: 0; transform: translateX(1rem); }
                    to { opacity: 1; transform: translateX(0); }
                }
                .toast {
                    transition: opacity 0.3s ease, transform 0.3s ease;
                }
                .toast-enter {
                    animation: toast-in 0.25s ease-out both;
                }
                .toast-leave {
                    opacity: 0;
                    transform: translateX(1rem);
                    pointer-events: none;
                }
                @media (prefers-reduced-motion: reduce) {
                    .toast-enter { animation: none; }
                    .toast { transition: none; }
                }
            </style>

            <script>
                (function () {
                    var toasts = document.querySelectorAll('[data-toast]');
                    if (!toasts.length) {
                        return;
                    }

                    toasts.forEach(function (toast) {
                        var remaining = parseInt(toast.getAttribute('data-toast-delay') || '0', 10);
                        var timer = null;
                        var startedAt = null;
                        var hiding = false;

                        function pause() {
                            if (timer === null) {
                                return;
                            }
                            clearTimeout(timer);
                            timer = null;
                            if (startedAt !== null) {
                                remaining -= Date.now() - startedAt;
                                startedAt = null;
                            }
                        }

                        function dismiss() {
                            if (hiding) {
                                return;
                            }
                            hiding = true;
                            pause();

                            toast.classList.add('toast-leave');

                            var removed = false;
                            function remove() {
                                if (removed) {
                                    return;
                                }
                                removed = true;
                                if (toast.parentNode) {
                                    toast.parentNode.removeChild(toast);
                                }
                            }

                            toast.addEventListener('transitionend', function (event) {
                                if (event.target === toast) {
                                    remove();
                                }
                            });
                            setTimeout(remove, 400);
                        }

                        function schedule() {
                            if (hiding || remaining <= 0) {
                                return;
                            }
                            startedAt = Date.now();
                            timer = setTimeout(dismiss, remaining);
                        }

                        function resume() {
                            if (hiding || timer !== null) {
                                return;
                            }
                            if (remaining <= 0) {
                                dismiss();
                            } else {
                                schedule();
                            }
                        }

                        var close = toast.querySelector('[data-toast-close]');
                        if (close) {
                            close.addEventListener('click', dismiss);
                        }

                        toast.addEventListener('mouseenter', pause);
                        toast.addEventListener('mouseleave', resume);
                        toast.addEventListener('focusin', pause);
                        toast.addEventListener('focusout', function (event) {
                            if (!toast.contains(event.relatedTarget)) {
                                resume();
                            }
                        });

                        schedule();
                    });
                })();
            </script>
        @endif

        @yield('content')
    </main>
</div>

@auth
    <form method="POST" action="{{ route('payment.create') }}" class="fixed bottom-5 right-5 z-40">
        @csrf
        <button type="submit" class="inline-flex items-center gap-2 rounded-full bg-emerald-600 px-4 py-3 text-sm font-semibold text-white shadow-lg shadow-emerald-900/20 transition hover:bg-emerald-700 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:ring-offset-2" title="Оплатить через ЮKassa">
            <svg aria-hidden="true" class="h-4 w-4" viewBox="0 0 20 20" fill="none">
                <path d="M3.5 6.5h13v7h-13v-7Zm0 3h13M6 11h2.5" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
            Оплатить
        </button>
    </form>
@endauth
</body>
</html>
