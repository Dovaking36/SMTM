<?php

namespace App\Providers;

use App\Models\Company;
use App\Models\KnowledgeBaseArticle;
use App\Models\Ticket;
use App\Models\User;
use App\Policies\CompanyPolicy;
use App\Policies\KnowledgeBasePolicy;
use App\Policies\TicketPolicy;
use App\Policies\UserPolicy;
use App\Services\CompanyContext;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(CompanyContext::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::policy(Ticket::class, TicketPolicy::class);
        Gate::policy(Company::class, CompanyPolicy::class);
        Gate::policy(User::class, UserPolicy::class);
        Gate::policy(KnowledgeBaseArticle::class, KnowledgeBasePolicy::class);
    }
}
