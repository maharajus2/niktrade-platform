<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StorefrontSetting extends Model
{
    protected $fillable = ['id', 'sales_enabled', 'business_enabled'];

    public function companyProduction(): array
    {
        return [
            'production_title' => $this->production_title ?? config('company.production.title'),
            'production_description' => $this->production_description ?? config('company.production.description'),
            'production_description_html' => $this->production_description_html,
        ];
    }

    public function companyPage(): array
    {
        return array_replace(config('company.page'), $this->company_page_content ?? []);
    }

    protected function casts(): array
    {
        return ['sales_enabled' => 'boolean', 'business_enabled' => 'boolean', 'company_page_content' => 'array'];
    }
}
