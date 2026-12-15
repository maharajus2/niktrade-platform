<?php

namespace App\Services;

use App\Models\StorefrontSetting;

class StorefrontFeatures
{
    private ?StorefrontSetting $settings = null;

    public function settings(): StorefrontSetting
    {
        return $this->settings ??= StorefrontSetting::find(1) ?? new StorefrontSetting;
    }

    public function values(): array
    {
        $settings = $this->settings();

        return [
            'sales_enabled' => $settings->sales_enabled ?? false,
            'business_enabled' => $settings->business_enabled ?? false,
        ];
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
        $this->settings = StorefrontSetting::updateOrCreate(['id' => 1], [
            'sales_enabled' => $sales, 'business_enabled' => $business,
        ]);
    }

    public function updateBranding(?string $logo, ?string $favicon): void
    {
        StorefrontSetting::upsert(
            [[
                'id' => 1,
                'sales_enabled' => false,
                'business_enabled' => false,
                'logo_path' => $logo,
                'favicon_path' => $favicon,
            ]],
            ['id'],
            ['logo_path', 'favicon_path'],
        );
        $this->settings = null;
    }
}
