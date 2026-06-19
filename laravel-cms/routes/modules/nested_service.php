<?php

use HMsoft\Cms\Facades\BindingService;
use HMsoft\Cms\Http\Controllers\Api\NestedServiceController;
use HMsoft\Cms\Routing\RouteRegistrar;

/*
|--------------------------------------------------------------------------
| Nested Service CRUD Routes
|--------------------------------------------------------------------------
*/

return [
    /**
     * Controller for this module's routes.
     */
    'controller' => NestedServiceController::class,

    /**
     * Routes for this module.
     */
    'routes' => function (RouteRegistrar $registrar) {
        $serviceBindingName = BindingService::param('service');
        $registrar->get('/', 'index')->name('index');
        $registrar->post('/', 'store')->name('store');
        $registrar->put('/update-all', 'updateAll')->name('updateAll');
        $registrar->get('/{' . $serviceBindingName . '}', 'show')->name('show');
        $registrar->put('/{' . $serviceBindingName . '}', 'update')->name('update');
        $registrar->delete('/{' . $serviceBindingName . '}', 'destroy')->name('destroy');
    }
];
