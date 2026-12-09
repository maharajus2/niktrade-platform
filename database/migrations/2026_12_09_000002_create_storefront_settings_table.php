<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('storefront_settings', function (Blueprint $table): void {
            $table->id();
            $table->boolean('sales_enabled')->default(true);
            $table->boolean('business_enabled')->default(true);
            $table->timestamps();
        });
        DB::table('storefront_settings')->insert([
            'sales_enabled' => true, 'business_enabled' => true,
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('storefront_settings');
    }
};
