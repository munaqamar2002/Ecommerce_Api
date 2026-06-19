<?php

namespace App\Providers;

use HMsoft\Cms\Facades\Cms;
use HMsoft\Cms\Facades\CmsAuth;
use HMsoft\Cms\Repositories\Eloquent\BusinessSettingRepository;
use Illuminate\Support\ServiceProvider;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {

        BusinessSettingRepository::registerImageSettings([
            'sham_cach_qr' => 'payments/sham_cash',
        ]);

        Request::macro('isDashboardAndAdmin', function () {
            return $this->isDashboard() && $this->user()?->type == 'admin';
        });

        Request::macro('appType', function () {
            return $this->header('X-Application-Type', 'client');
        });

        Request::macro('isDashboard', function () {
            return $this->appType() === 'dashboard';
        });

        Request::macro('isMobile', function () {
            return in_array($this->appType(), ['ios', 'android', 'mobile', 'client']);
        });

        CmsAuth::useFlexibleAuth()
            ->statefulDomains(['localhost:3000', 'my-site.test'])
            ->statelessClients(['Mobile-App', 'hPanel-React']);

        Cms::extend(function ($core) {

            // replace model with custom model
            $core->replace(
                \HMsoft\Cms\Models\Slider\Slider::class,
                \App\Models\Slider::class
            );

            $core->replace(
                \HMsoft\Cms\Models\Shared\Attribute::class,
                \App\Models\Attribute::class
            );

            $core->replace(
                \HMsoft\Cms\Models\Shared\Category::class,
                \App\Models\Category::class
            );


            $core->replace(
                \HMsoft\Cms\Http\Resources\Api\CategoryResource::class,
                \App\Http\Resources\CategoryResource::class
            );

            $core->replace(
                \HMsoft\Cms\Http\Controllers\Api\CategoryController::class,
                \App\Http\Controllers\CategoryController::class
            );

            $core->replace(
                \HMsoft\Cms\Http\Controllers\Api\SliderController::class,
                \App\Http\Controllers\SliderController::class
            );


            $core->replace(
                \HMsoft\Cms\Models\Shared\AttributeOption::class,
                \App\Models\AttributeOption::class
            );

            $core->replace(
                \HMsoft\Cms\Models\OurValue\OurValue::class,
                \App\Models\OurValue::class
            );

            $core->replace(
                \HMsoft\Cms\Models\Lang::class,
                \App\Models\Lang::class
            );

            $core->replace(
                \HMsoft\Cms\Models\Shared\Feature::class,
                \App\Models\Feature::class
            );

            // bind
        });

        $this->app->bind(
            \App\Repositories\Contracts\AuthRepositoryInterface::class,
            \App\Repositories\Eloquent\AuthRepository::class
        );

        $this->app->bind(
            \App\Repositories\Contracts\UserAddressRepositoryInterface::class,
            \App\Repositories\Eloquent\UserAddressRepository::class
        );

        $this->app->bind(
            \App\Repositories\Contracts\UserRepositoryInterface::class,
            \App\Repositories\Eloquent\UserRepository::class
        );

        $this->app->bind(
            \App\Repositories\Contracts\PromotionRuleRepositoryInterface::class,
            \App\Repositories\Eloquent\PromotionRuleRepository::class
        );



        // route bindings...
        Route::bind('user', function ($value) {
            return \App\Models\User::findOrFail($value);
        });
    }
}
