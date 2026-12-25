<?php

namespace App\Http\Middleware;

use App\Models\User;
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

        if ($user->isAppAdmin()) {
            return $this->handleAppAdmin($request, $user, $next);
        }

        if ($user->company_id === null) {
            if ($request->routeIs('account.no-company', 'companies.create', 'companies.store', 'profile.edit', 'profile.update', 'logout')) {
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

        return $this->withCompanyContext($request, $user, $next);
    }

    /**
     * App admins are unrestricted: they never need a company membership.
     * Cross-company pages work without a company context, while ordinary
     * company pages fall back to the admin panel when there is no company.
     */
    private function handleAppAdmin(Request $request, User $user, Closure $next): Response
    {
        if ($request->is('admin*') || $request->is('companies*') || $request->routeIs('company.switch') || $request->routeIs('profile.*') || $request->routeIs('kolya')) {
            return $next($request);
        }

        if ($user->company_id === null) {
            return redirect()->route('admin.tickets.index');
        }

        return $this->withCompanyContext($request, $user, $next);
    }

    private function withCompanyContext(Request $request, User $user, Closure $next): Response
    {
        $context = app(CompanyContext::class);
        $context->set($user->company_id);

        try {
            return $next($request);
        } finally {
            $context->clear();
        }
    }
}
