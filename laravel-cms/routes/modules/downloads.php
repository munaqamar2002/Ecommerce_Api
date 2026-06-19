<?php

use HMsoft\Cms\Facades\BindingService;
use HMsoft\Cms\Http\Controllers\Api\DownloadController;
use HMsoft\Cms\Routing\RouteRegistrar;

return [
    /**
     * Controller for this module's routes.
     */
    'controller' => DownloadController::class,

    /**
     * Routes for this module.
     * The prefix (e.g., 'portfolios/{owner}/downloads') is applied by the CmsRouteManager.
     */
    'routes' => function (RouteRegistrar $registrar) {
        $downloadBindingName = BindingService::param('download');
        $registrar->get('/', 'index')->name('index');
        $registrar->post('/', 'store')->name('store');
        $registrar->put('/update-all', 'updateAll')->name('updateAll');
        $registrar->get('/{' . $downloadBindingName . '}', 'show')->name('show');
        $registrar->put('/{' . $downloadBindingName . '}', 'update')->name('update');
        $registrar->delete('/{' . $downloadBindingName . '}', 'destroy')->name('destroy');
    }
];
