<?php

namespace App\Providers;

use App\Http\Controllers\LivewireFileUploadController;
use App\Models\Order;
use App\Observers\OrderObserver;
use App\Services\StorefrontFeatures;
use App\Services\Uploads\UploadStorage;
use App\View\Composers\BusinessLayoutComposer;
use App\View\Composers\ShopLayoutComposer;
use Filament\Forms\Components\FileUpload;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Livewire\Features\SupportFileUploads\FileUploadController;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(FileUploadController::class, LivewireFileUploadController::class);
        $this->app->scoped(StorefrontFeatures::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Carbon::setLocale(config('app.locale'));

        FileUpload::configureUsing(fn (FileUpload $component) => $component
            ->saveUploadedFileUsing(fn (FileUpload $component, TemporaryUploadedFile $file): string => app(UploadStorage::class)->storeFilament($component, $file)));

        Order::observe(OrderObserver::class);

        View::composer('layouts.shop', ShopLayoutComposer::class);
        View::composer('layouts.business', BusinessLayoutComposer::class);
        View::composer(['layouts.shop', 'layouts.business'], function ($view): void {
            $settings = app(StorefrontFeatures::class)->settings();
            $disk = Storage::disk('public');

            $view->with([
                'storefrontLogoUrl' => $settings->logo_path ? $disk->url($settings->logo_path) : asset('images/logont.png'),
                'storefrontFaviconUrl' => $settings->favicon_path ? $disk->url($settings->favicon_path) : null,
            ]);
        });
        View::composer(['layouts.*', 'catalog3.*', 'catalog.*', 'business.*', 'shop.partials.product-card'], function ($view): void {
            $features = app(StorefrontFeatures::class);
            $view->with(['salesEnabled' => $features->salesEnabled(), 'businessEnabled' => $features->businessEnabled()]);
        });
    }
}
