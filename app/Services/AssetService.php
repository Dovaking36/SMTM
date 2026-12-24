<?php

namespace App\Services;

use App\Models\Asset;
use App\Models\Department;
use App\Models\User;
use App\Services\Concerns\InteractsWithCompanyContext;
use Illuminate\Support\Arr;

class AssetService
{
    use InteractsWithCompanyContext;

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): Asset
    {
        $this->companyId();
        $this->validateReferences($data);

        return Asset::query()->create(Arr::only($data, $this->fillableFields()));
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Asset $asset, array $data): Asset
    {
        $this->ensureSameCompany($asset);
        $this->validateReferences($data);

        $asset->update(Arr::only($data, $this->fillableFields()));

        return $asset->refresh();
    }

    public function assignTo(Asset $asset, ?User $user): Asset
    {
        $this->ensureSameCompany($asset);

        if ($user !== null) {
            $user = User::query()->findOrFail($user->id);
        }

        $asset->update(['user_id' => $user?->id]);

        return $asset->refresh();
    }

    /**
     * @return list<string>
     */
    private function fillableFields(): array
    {
        return [
            'asset_tag',
            'type',
            'name',
            'serial_number',
            'manufacturer',
            'model',
            'user_id',
            'department_id',
            'status',
            'purchase_date',
            'warranty_until',
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function validateReferences(array $data): void
    {
        if (($data['user_id'] ?? null) !== null) {
            User::query()->findOrFail($data['user_id']);
        }

        if (($data['department_id'] ?? null) !== null) {
            Department::query()->findOrFail($data['department_id']);
        }
    }
}
