<?php

use HMsoft\Cms\Facades\BindingService;
use HMsoft\Cms\Http\Controllers\Api\FeatureController;
use HMsoft\Cms\Routing\RouteRegistrar;

return [
    /**
     * Controller for this module's routes.
     */
    'controller' => FeatureController::class,

    /**
     * Routes for this module.
     * The prefix (e.g., 'portfolios/{owner}/features') is applied by the CmsRouteManager.
     */
    'routes' => function (RouteRegistrar $registrar) {
        $featureBindingName = BindingService::param('feature');

        $mainPrefix = '{' . BindingService::param('owner') . '}/features';
        $registrar->get($mainPrefix, 'index')->name('index');
        $registrar->post($mainPrefix, 'store')->name('store');
        $registrar->post($mainPrefix . '/update-all', 'updateAll')->name('updateAll');
        $registrar->get($mainPrefix . '/{' . $featureBindingName . '}', 'show')->name('show');
        $registrar->post($mainPrefix . '/{' . $featureBindingName . '}', 'update')->name('update');
        $registrar->delete($mainPrefix . '/{' . $featureBindingName . '}', 'destroy')->name('destroy');


        // $registrar->get('/', 'index')->name('index');
        // $registrar->post('/', 'store')->name('store');
        // $registrar->post('/update-all', 'updateAll')->name('updateAll');
        // $registrar->put('/update-all', 'updateAll')->name('updateAll');
        // $registrar->get('/{' . $featureBindingName . '}', 'show')->name('show');
        // $registrar->put('/{' . $featureBindingName . '}', 'update')->name('update');
        // $registrar->delete('/{' . $featureBindingName . '}', 'destroy')->name('destroy');
        // $registrar->post('/{' . $featureBindingName . '}/image', 'updateImage')->name('updateImage');
    }
];
