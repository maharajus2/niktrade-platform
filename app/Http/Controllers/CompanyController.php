<?php

namespace App\Http\Controllers;

use App\Models\StorefrontSetting;
use Illuminate\View\View;

class CompanyController extends Controller
{
    public function __invoke(): View
    {
        $settings = StorefrontSetting::find(1) ?? new StorefrontSetting;

        return view('shop.company', [
            'company' => $settings->companyPage(),
            'production' => $settings->companyProduction(),
        ]);
    }
}
