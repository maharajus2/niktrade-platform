<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('brands', function (Blueprint $table): void {
            $table->boolean('homepage_enabled')->default(false);
            $table->string('homepage_title')->nullable();
            $table->string('homepage_description')->nullable();
            $table->string('homepage_button_label')->nullable();
            $table->string('homepage_url', 2048)->nullable();
            $table->string('homepage_image_path')->nullable();
            $table->boolean('homepage_show_text')->default(true);
            $table->string('homepage_theme')->default('blue');
            $table->unsignedInteger('homepage_sort_order')->default(0);
        });

        // Preserve the two cards previously rendered directly by the homepage template.
        foreach (['hiberg' => ['Качество на каждый день', 'blue', 10], 'arvetera' => ['Доступно и эффективно', 'green', 20]] as $name => [$description, $theme, $order]) {
            DB::table('brands')->whereRaw('LOWER(name) LIKE ?', ['%'.$name.'%'])->update([
                'homepage_enabled' => true,
                'homepage_description' => $description,
                'homepage_theme' => $theme,
                'homepage_sort_order' => $order,
            ]);
        }
    }

    public function down(): void
    {
        Schema::table('brands', function (Blueprint $table): void {
            $table->dropColumn(['homepage_enabled', 'homepage_title', 'homepage_description', 'homepage_button_label', 'homepage_url', 'homepage_image_path', 'homepage_show_text', 'homepage_theme', 'homepage_sort_order']);
        });
    }
};
