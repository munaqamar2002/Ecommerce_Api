<?php

use HMsoft\Cms\Facades\BindingService;
use HMsoft\Cms\Http\Controllers\Api\DownloadItemController;
use HMsoft\Cms\Routing\RouteRegistrar;

return [
    /**
     * Controller for this module's routes.
     */
    'controller' => DownloadItemController::class,

    /**
     * Routes for this module.
     * The prefix (e.g., 'portfolios/{owner}/downloads') is applied by the CmsRouteManager.
     */
    'routes' => function (RouteRegistrar $registrar) {

        $downloadItemBindingName = BindingService::param('downloadItem');

        $registrar->get('/', 'index')->name('index');
        $registrar->post('/', 'store')->name('store');
        $registrar->put('/update-all', 'updateAll')->name('updateAll');
        $registrar->get('/{' . $downloadItemBindingName . '}', 'show')->name('show');
        $registrar->put('/{' . $downloadItemBindingName . '}', 'update')->name('update');
        $registrar->delete('/{' . $downloadItemBindingName . '}', 'destroy')->name('destroy');
        $registrar->post('/{' . $downloadItemBindingName . '}/image', 'updateImage')->name('updateImage');
    }
];
