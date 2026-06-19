<?php

namespace HMsoft\Cms\Providers;

use HMsoft\Cms\Console\Commands\CmsInstallCommand;
use HMsoft\Cms\Services\BindingService;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\ServiceProvider;
use Illuminate\Foundation\AliasLoader;
use HMsoft\Cms\Cms;
use HMsoft\Cms\Services\Auth\CmsTotpService;
use HMsoft\Cms\Services\Auth\CmsTwoFactorService;
use HMsoft\Cms\Services\Auth\CmsPasswordResetService;

class CmsServiceProvider extends ServiceProvider
{

    /**
     * The providers to register.
     *
     * @var array
     */
    protected $providers = [
        RepositoryServiceProvider::class,
        RouteServiceProvider::class,
        MiddlewareServiceProvider::class,
    ];


    /**
     * Register any application services.
     */
    public function register(): void
    {

        try {
            if (defined('PUBLIC_PATH_OVERRIDE') && PUBLIC_PATH_OVERRIDE) {
                $this->app->usePublicPath(PUBLIC_PATH_OVERRIDE);
            }
        } catch (\Throwable $th) {
            // صامت لضمان عدم توقف الإقلاع
        }

        // register support classes
        $this->app->singleton(\HMsoft\Cms\Support\CmsModel::class);
        $this->app->singleton(\HMsoft\Cms\Support\CmsConfig::class);
        $this->app->singleton(\HMsoft\Cms\Support\CmsStr::class);
        $this->app->singleton(\HMsoft\Cms\Support\CmsResponse::class);
        $this->app->singleton(\HMsoft\Cms\Support\CmsLang::class);
        $this->app->singleton(\HMsoft\Cms\Support\CmsPaginator::class);
        $this->app->singleton(\HMsoft\Cms\Support\CmsFile::class);
        $this->app->singleton(\HMsoft\Cms\Support\CmsAuth::class);
        $this->app->singleton(\HMsoft\Cms\Support\CmsUrl::class);
        $this->app->singleton(\HMsoft\Cms\Support\CmsNumber::class);

        $this->app->singleton(CmsTotpService::class, fn() => new CmsTotpService());

        $this->app->singleton(CmsTwoFactorService::class, function ($app) {
            return new CmsTwoFactorService($app->make(CmsTotpService::class));
        });
        $this->app->singleton(CmsPasswordResetService::class, function ($app) {
            return new CmsPasswordResetService();
        });


        $configs = [
            'cms' => '/../../config/cms.php',
            'cms_settings_schema' => '/../../config/cms_settings_schema.php',
            'cms_constants' => '/../../config/cms_constants.php'
        ];

        foreach ($configs as $key => $path) {
            $this->mergeConfigFrom(__DIR__ . $path, $key);
        }


        $this->app->singleton(Cms::class, function () {
            return new Cms();
        });

        $this->app->singleton('cms-route', function ($app) {
            return new \HMsoft\Cms\Routing\CmsRouteManager();
        });

        $this->app->singleton('cms.binding-service', function () {
            return new BindingService();
        });

        $this->app->singleton('cms-auth', function ($app) {
            return new \HMsoft\Cms\Services\Auth\CmsAuthManager(
                $app->make(\HMsoft\Cms\Services\Auth\CmsTwoFactorService::class),
                $app->make(\HMsoft\Cms\Services\Auth\CmsPasswordResetService::class)
            );
        });

        $this->app->singleton('cms-media', function ($app) {
            return new \HMsoft\Cms\Services\MediaService();
        });

        $loader = AliasLoader::getInstance();
        $loader->alias('CmsRoute', \HMsoft\Cms\Facades\CmsRoute::class);
        $loader->alias('BindingService', \HMsoft\Cms\Facades\BindingService::class);
        $loader->alias('CmsAuth', \HMsoft\Cms\Facades\CmsAuth::class);


        foreach ($this->providers as $provider) {
            $this->app->register($provider);
        }

        if ($this->app->runningInConsole()) {
            $this->commands([
                CmsInstallCommand::class,
            ]);
        }
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {

        $this->app['router']->aliasMiddleware('cms-context', \HMsoft\Cms\Http\Middleware\InjectCmsContext::class);

        $this->loadViewsFrom(__DIR__ . '/../../resources/views', 'cms');
        $this->loadMigrationsFrom(__DIR__ . '/../../database/migrations');
        $this->loadTranslationsFrom(__DIR__ . '/../../resources/lang', 'cms');

        // publish migrations
        // php artisan vendor:publish --tag=cms-migrations  
        // php artisan migrate --path=database/migrations
        $this->publishes([
            __DIR__ . '/../database/migrations' => database_path('migrations'),
        ], 'cms-migrations');

        // php artisan vendor:publish --tag=cms-categories-migrations
        // php artisan migrate --path=database/migrations/create_cms_categories_tables.php
        $this->publishes([
            __DIR__ . '/../../database/migrations/create_cms_categories_tables.php' => database_path('migrations/create_cms_categories_tables.php'),
        ], 'cms-categories-migrations');

        // php artisan vendor:publish --tag=cms-attributes-migrations
        // php artisan migrate --path=database/migrations/create_cms_attributes_tables.php
        $this->publishes([
            __DIR__ . '/../../database/migrations/create_cms_attributes_tables.php' => database_path('migrations/create_cms_attributes_tables.php'),
        ], 'cms-attributes-migrations');

        // php artisan vendor:publish --tag=cms-media-table
        // php artisan migrate --path=database/migrations/create_cms_media_tables.php
        $this->publishes([
            __DIR__ . '/../../database/migrations/create_cms_media_tables.php' => database_path('migrations/create_cms_media_tables.php'),
        ], 'cms-media-table');

        // php artisan vendor:publish --tag=cms-sliders-table
        // php artisan migrate --path=database/migrations/create_cms_sliders_tables.php
        $this->publishes([
            __DIR__ . '/../../database/migrations/create_cms_sliders_tables.php' => database_path('migrations/create_cms_sliders_tables.php'),
        ], 'cms-sliders-table');

        // php artisan vendor:publish --tag=cms-our-values-table
        // php artisan migrate --path=database/migrations/create_cms_our_values_tables.php
        $this->publishes([
            __DIR__ . '/../../database/migrations/create_cms_our_values_tables.php' => database_path('migrations/create_cms_our_values_tables.php'),
        ], 'cms-our-values-table');

        // php artisan vendor:publish --tag=cms-features-table
        // php artisan migrate --path=database/migrations/create_cms_features_tables.php
        $this->publishes([
            __DIR__ . '/../../database/migrations/create_cms_features_tables.php' => database_path('migrations/create_cms_features_tables.php'),
        ], 'cms-features-table');

        // php artisan vendor:publish --tag=cms-business-settings-table
        // php artisan migrate --path=database/migrations/create_cms_business_settings_table.php
        $this->publishes([
            __DIR__ . '/../../database/migrations/create_cms_business_settings_table.php' => database_path('migrations/create_cms_business_settings_table.php'),
        ], 'cms-business-settings-table');

        // php artisan migrate --path=database/migrations/create_cms_langs_tables.php
        $this->publishes([
            __DIR__ . '/../../database/migrations/create_cms_langs_tables.php' => database_path('migrations/create_cms_langs_tables.php'),
        ], 'cms-langs-table');

        // publish config
        $this->publishes([
            __DIR__ . '/../../config/cms.php' => config_path('cms.php'),
        ], 'cms-config');
        //  php artisan vendor:publish --tag=cms-sliders-table
        //  php artisan migrate --path=database/migrations/create_cms_sliders_tables.php
        // auth views
        $this->publishes([
            __DIR__ . '/../resources/views/emails/two_factor_code.blade.php' => resource_path('views/vendor/cms/emails/two_factor_code.blade.php'),
        ], 'cms_two_fa_email');

        $this->publishes([
            __DIR__ . '/../resources/views/emails/reset_code.blade.php' => resource_path('views/vendor/cms/emails/reset_code.blade.php'),
        ], 'cms_reset_code_email');

        $this->publishes([
            __DIR__ . '/../resources/views' => resource_path('views/vendor/cms'),
        ], 'cms-views');


        $this->publishes([
            __DIR__ . '/../../resources/lang' => lang_path('vendor/cms'),
        ], 'cms-lang');

        Relation::morphMap(config('cms.morph_map', []));
    }
}
