<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StorefrontSetting extends Model
{
    protected $fillable = ['id', 'sales_enabled', 'business_enabled'];

    protected function casts(): array
    {
        return ['sales_enabled' => 'boolean', 'business_enabled' => 'boolean'];
    }
}
