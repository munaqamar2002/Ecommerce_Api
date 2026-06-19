<?php

use HMsoft\Cms\Facades\BindingService;
use HMsoft\Cms\Http\Controllers\Api\MediaController;
use HMsoft\Cms\Routing\RouteRegistrar;

return [
    /**
     * Controller for standard polymorphic media resources.
     */
    'controller' => MediaController::class,

    /**
     * Routes for media attached to a parent model (e.g., a portfolio or blog).
     * The prefix (e.g., 'portfolios/{owner}/media') is applied by the CmsRouteManager.
     */
    'routes' => function (RouteRegistrar $registrar) {
        $mediumBindingName = BindingService::param('medium');
        $mainPrefix = '{' . BindingService::param('owner') . '}/media';
        $registrar->get($mainPrefix, 'index')->name('index');
        $registrar->post($mainPrefix, 'store')->name('store');
        $registrar->post($mainPrefix . '/bulk-upload-files', 'bulkUpload')->name('bulk-upload-files');
        $registrar->post($mainPrefix . '/update-all', 'updateAll')->name('updateAll');
        $registrar->get($mainPrefix . '/{' . $mediumBindingName . '}', 'show')->name('show');
        $registrar->post($mainPrefix . '/{' . $mediumBindingName . '}', 'update')->name('update');
        $registrar->delete($mainPrefix . '/{' . $mediumBindingName . '}', 'destroy')->name('destroy');

        // $registrar->get('/', 'index')->name('index');
        // $registrar->post('/', 'store')->name('store');
        // $registrar->post('/bulk-upload-files', 'bulkUpload')->name('bulk-upload-files');
        // $registrar->post('/update-all', 'updateAll')->name('updateAll');
        // $registrar->get('/{' . $mediumBindingName . '}', 'show')->name('show');
        // $registrar->post('/{' . $mediumBindingName . '}', 'update')->name('update');
        // $registrar->delete('/{' . $mediumBindingName . '}', 'destroy')->name('destroy');
    }
];
