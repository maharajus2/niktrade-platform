<?php

namespace App\Services;

use App\Models\StorefrontSetting;

class StorefrontFeatures
{
    private ?array $values = null;

    public function values(): array
    {
        if ($this->values === null) {
            $settings = StorefrontSetting::find(1);
            $this->values = [
                'sales_enabled' => $settings?->sales_enabled ?? false,
                'business_enabled' => $settings?->business_enabled ?? false,
            ];
        }

        return $this->values;
    }

    public function salesEnabled(): bool
    {
        return $this->values()['sales_enabled'];
    }

    public function businessEnabled(): bool
    {
        return $this->values()['business_enabled'];
    }

    public function update(bool $sales, bool $business): void
    {
        $settings = StorefrontSetting::updateOrCreate(['id' => 1], [
            'sales_enabled' => $sales, 'business_enabled' => $business,
        ]);
        $this->values = ['sales_enabled' => $settings->sales_enabled, 'business_enabled' => $settings->business_enabled];
    }
}
