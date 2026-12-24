<?php

namespace App\Services\Concerns;

use App\Services\CompanyContext;
use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;
use LogicException;

trait InteractsWithCompanyContext
{
    protected function companyId(): int
    {
        $companyId = app(CompanyContext::class)->id();

        if ($companyId === null) {
            throw new LogicException('Company context is not set.');
        }

        return $companyId;
    }

    protected function ensureSameCompany(Model $model): void
    {
        if ((int) $model->getAttribute('company_id') !== $this->companyId()) {
            throw new InvalidArgumentException('The record does not belong to the current company.');
        }
    }
}
