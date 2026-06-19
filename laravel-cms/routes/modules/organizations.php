<?php

use HMsoft\Cms\Facades\BindingService;
use HMsoft\Cms\Http\Controllers\Api\OrganizationController;
use HMsoft\Cms\Routing\RouteRegistrar;

return [
    /**
     * Controller for this module's routes.
     */
    'controller' => OrganizationController::class,

    /**
     * Routes for this module.
     * The prefix ('sponsors' or 'partners') is applied by the CmsRouteManager.
     */
    'routes' => function (RouteRegistrar $registrar) {
        $organizationBindingName = BindingService::param('organization');
        $registrar->get('/', 'index')->name('index');
        $registrar->post('/', 'store')->name('store');
        $registrar->put('/update-all', 'updateAll')->name('updateAll');
        $registrar->get('/{' . $organizationBindingName . '}', 'show')->name('show');
        $registrar->put('/{' . $organizationBindingName . '}', 'update')->name('update');
        $registrar->delete('/{' . $organizationBindingName . '}', 'destroy')->name('destroy');
        $registrar->post('/{' . $organizationBindingName . '}/image', 'updateImage')->name('updateImage');
    }
];
