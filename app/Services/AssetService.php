<?php

namespace App\Services;

use App\Models\Asset;
use App\Models\User;
use Illuminate\Support\Arr;

class AssetService
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): Asset
    {
        return Asset::query()->create(Arr::only($data, $this->fillableFields()));
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Asset $asset, array $data): Asset
    {
        $asset->update(Arr::only($data, $this->fillableFields()));

        return $asset->refresh();
    }

    public function assignTo(Asset $asset, ?User $user): Asset
    {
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
}
