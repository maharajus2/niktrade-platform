<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StorefrontSetting extends Model
{
    protected $fillable = ['id', 'sales_enabled', 'business_enabled'];

    public static function companyProduction(): array
    {
        $settings = static::find(1);

        return [
            'production_title' => $settings?->production_title ?? config('company.production.title'),
            'production_description' => $settings?->production_description ?? config('company.production.description'),
        ];
    }

    protected function casts(): array
    {
        return ['sales_enabled' => 'boolean', 'business_enabled' => 'boolean'];
    }
}
