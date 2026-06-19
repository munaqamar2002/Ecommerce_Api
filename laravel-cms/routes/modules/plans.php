<?php

use HMsoft\Cms\Facades\BindingService;
use HMsoft\Cms\Http\Controllers\Api\PlanController;
use HMsoft\Cms\Routing\RouteRegistrar;

return [
    /**
     * Controller for this module's routes.
     */
    'controller' => PlanController::class,

    /**
     * Routes for this module.
     * The prefix (e.g., 'portfolios/{owner}/plans') is applied by the CmsRouteManager.
     */
    'routes' => function (RouteRegistrar $registrar) {
        $planBindingName = BindingService::param('plan');
        $registrar->get('/', 'index')->name('index');
        $registrar->post('/', 'store')->name('store');
        $registrar->put('/update-all', 'updateAll')->name('updateAll');
        $registrar->get('/{' . $planBindingName . '}', 'show')->name('show');
        $registrar->put('/{' . $planBindingName . '}', 'update')->name('update');
        $registrar->delete('/{' . $planBindingName . '}', 'destroy')->name('destroy');
    }
];
