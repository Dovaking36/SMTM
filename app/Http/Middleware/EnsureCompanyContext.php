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
        $context = app(CompanyContext::class);

        if ($user === null || ! $user->is_active) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()
                ->route('login')
                ->withErrors(['email' => 'Ваша учётная запись неактивна.']);
        }

        if ($user->company_id === null) {
            $context->clear();

            return redirect()->route('companies.create');
        }

        if (! $user->company?->is_active) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()
                ->route('login')
                ->withErrors(['email' => 'Ваша компания неактивна.']);
        }

        $context->set($user->company_id);

        try {
            return $next($request);
        } finally {
            $context->clear();
        }
    }
}
