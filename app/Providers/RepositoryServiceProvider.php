<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class RepositoryServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {

        $this->app->bind(
            \App\Repositories\Contracts\OrderRepositoryInterface::class,
            \App\Repositories\Eloquent\OrderRepository::class
        );

        $this->app->bind(
            \App\Repositories\Contracts\NotificationRepositoryInterface::class,
            \App\Repositories\Eloquent\NotificationRepository::class
        );

        $this->app->bind(
            \App\Repositories\Contracts\RatingRepositoryInterface::class,
            \App\Repositories\Eloquent\RatingRepository::class
        );

        $this->app->bind(
            \App\Repositories\Contracts\ItemRepositoryInterface::class,
            \App\Repositories\Eloquent\ItemRepository::class
        );

        $this->app->bind(
            \App\Repositories\Contracts\ItemAddonRepositoryInterface::class,
            \App\Repositories\Eloquent\ItemAddonRepository::class
        );

        $this->app->bind(
            \App\Repositories\Contracts\ItemVariationRepositoryInterface::class,
            \App\Repositories\Eloquent\ItemVariationRepository::class
        );

        $this->app->bind(
            \App\Repositories\Contracts\BrandRepositoryInterface::class,
            \App\Repositories\Eloquent\BrandRepository::class
        );
        $this->app->bind(
            \App\Repositories\Contracts\ShippingCompanyRepositoryInterface::class,
            \App\Repositories\Eloquent\ShippingCompanyRepository::class
        );

        $this->app->bind(
            \App\Repositories\Contracts\FavoriteRepositoryInterface::class,
            \App\Repositories\Eloquent\FavoriteRepository::class
        );
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
