<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Brand extends Model
{
    protected $fillable = [
        'name',
        'country',
        'is_active',
        'homepage_enabled',
        'homepage_title',
        'homepage_description',
        'homepage_button_label',
        'homepage_url',
        'homepage_image_path',
        'homepage_show_text',
        'homepage_theme',
        'homepage_sort_order',
    ];

    protected function casts(): array
    {
        return [
            'homepage_enabled' => 'boolean',
            'homepage_show_text' => 'boolean',
            'homepage_sort_order' => 'integer',
        ];
    }
}
