<?php

namespace Tests;

use App\Models\Company;
use App\Services\CompanyContext;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function useCompany(Company|int $company): void
    {
        app(CompanyContext::class)->set($company);
    }

    protected function defaultCompany(): Company
    {
        return Company::query()->where('name', 'SMTM')->firstOrFail();
    }

    protected function useDefaultCompany(): Company
    {
        $company = $this->defaultCompany();
        $this->useCompany($company);

        return $company;
    }

    protected function clearCompanyContext(): void
    {
        app(CompanyContext::class)->clear();
    }

    protected function tearDown(): void
    {
        $this->clearCompanyContext();

        parent::tearDown();
    }
}
