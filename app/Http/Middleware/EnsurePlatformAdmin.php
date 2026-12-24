<?php

namespace App\Http\Middleware;

use App\Services\CompanyContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePlatformAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user === null || ! $user->is_active || ! $user->isPlatformAdmin()) {
            abort(403);
        }

        $context = app(CompanyContext::class);
        $context->clear();

        try {
            return $next($request);
        } finally {
            $context->clear();
        }
    }
}
