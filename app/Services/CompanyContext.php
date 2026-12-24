<?php

namespace App\Services;

use App\Models\Company;
use Closure;

class CompanyContext
{
    private ?int $companyId = null;

    public function set(Company|int|null $company): void
    {
        $this->companyId = match (true) {
            $company instanceof Company => (int) $company->getKey(),
            $company === null => null,
            default => $company,
        };
    }

    public function id(): ?int
    {
        return $this->companyId;
    }

    public function has(): bool
    {
        return $this->companyId !== null;
    }

    public function clear(): void
    {
        $this->companyId = null;
    }

    /**
     * @template TReturn
     *
     * @param  Closure(): TReturn  $callback
     * @return TReturn
     */
    public function run(Company|int $company, Closure $callback): mixed
    {
        $previous = $this->companyId;

        $this->set($company);

        try {
            return $callback();
        } finally {
            $this->companyId = $previous;
        }
    }
}
