<?php

namespace App\Http\Middleware;

use App\Services\CompanyContext;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureCompanyContext
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user === null || ! $user->is_active) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()
                ->route('login')
                ->withErrors(['email' => 'Ваша учётная запись неактивна.']);
        }

        if ($user->company_id === null) {
            if ($request->routeIs('account.no-company')) {
                return $next($request);
            }

            return redirect()->route('account.no-company');
        }

        if (! $user->company?->is_active) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()
                ->route('login')
                ->withErrors(['email' => 'Ваша учётная запись или компания неактивны.']);
        }

        if (! $user->companies()->whereKey($user->company_id)->exists()) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()
                ->route('login')
                ->withErrors(['email' => 'У вас нет доступа к выбранной компании.']);
        }

        if ($user->isAppAdmin() && $request->is('admin*')) {
            return $next($request);
        }

        $context = app(CompanyContext::class);
        $context->set($user->company_id);

        try {
            return $next($request);
        } finally {
            $context->clear();
        }
    }
}
