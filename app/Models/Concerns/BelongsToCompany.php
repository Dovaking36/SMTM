<?php

namespace App\Models\Concerns;

use App\Models\Company;
use App\Models\Scopes\CompanyScope;
use App\Services\CompanyContext;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

trait BelongsToCompany
{
    protected function companyIsOptional(): bool
    {
        return false;
    }

    public static function bootBelongsToCompany(): void
    {
        static::addGlobalScope(new CompanyScope);

        static::creating(function (Model $model): void {
            $contextId = app(CompanyContext::class)->id();
            $companyId = $model->getAttribute('company_id');

            if ($companyId === null) {
                if ($contextId === null) {
                    if (! $model->companyIsOptional()) {
                        throw new LogicException('Cannot create a company-scoped model without a company context.');
                    }

                    return;
                }

                $model->setAttribute('company_id', $contextId);

                return;
            }

            if ($contextId !== null && (int) $companyId !== $contextId) {
                throw new LogicException('Cannot create a model for a different company.');
            }
        });

        static::updating(function (Model $model): void {
            if ($model->isDirty('company_id') && $model->getOriginal('company_id') !== null) {
                throw new LogicException('A company-scoped model cannot be moved to another company.');
            }
        });
    }

    #[Scope]
    protected function forCompany(Builder $query, Company|int $company): void
    {
        $query->where(
            $query->getModel()->qualifyColumn('company_id'),
            $company instanceof Company ? $company->getKey() : $company,
        );
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }
}
