<?php

use HMsoft\Cms\Facades\BindingService;
use HMsoft\Cms\Http\Controllers\Api\PortfolioController;
use HMsoft\Cms\Routing\RouteRegistrar;

return [
    /**
     * Define the default controller for this route module.
     * This can be overridden by the ->controller() method in the Blueprint.
     */
    'controller' => PortfolioController::class,

    /**
     * Define the routes for this module.
     * The routes will be automatically wrapped in a group with the correct controller.
     */
    'routes' => function (RouteRegistrar $registrar) {
        $portfolioBindingName = BindingService::param('portfolio');
        $registrar->get('/', 'index')->name('index');
        $registrar->post('/', 'store')->name('store');
        $registrar->put('/update-all', 'updateAll')->name('updateAll');
        $registrar->get('/{' . $portfolioBindingName . '}', 'show')->name('show');
        $registrar->post('/{' . $portfolioBindingName . '}', 'update')->name('update');
        $registrar->delete('/{' . $portfolioBindingName . '}', 'destroy')->name('destroy');
        $registrar->post('/{' . $portfolioBindingName . '}/attach-downloads', 'attachDownloads')->name('attachDownloads');
    }
];
