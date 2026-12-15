<?php

namespace App\Http\Controllers;

use App\Models\StorefrontSetting;
use Illuminate\View\View;

class CompanyController extends Controller
{
    public function __invoke(): View
    {
        return view('shop.company', ['production' => StorefrontSetting::companyProduction()]);
    }
}
