<?php

use HMsoft\Cms\Facades\BindingService;
use HMsoft\Cms\Http\Controllers\Api\BlogController;
use HMsoft\Cms\Routing\RouteRegistrar;

return [
    /**
     * Define the default controller for this route module.
     * This can be overridden by the ->controller() method in the Blueprint.
     */
    'controller' => BlogController::class,

    /**
     * Define the routes for this module.
     * The routes will be automatically wrapped in a group with the correct controller.
     */
    'routes' => function (RouteRegistrar $registrar) {

        $blogBindingName = BindingService::param('blog');

        $registrar->get('/', 'index')->name('index');
        $registrar->post('/', 'store')->name('store');
        $registrar->put('/update-all', 'updateAll')->name('updateAll');
        $registrar->get('/{' . $blogBindingName . '}', 'show')->name('show');
        $registrar->post('/{' . $blogBindingName . '}', 'update')->name('update');
        $registrar->delete('/{' . $blogBindingName . '}', 'destroy')->name('destroy');
        $registrar->post('/{id}/attach-downloads', 'attachDownloads')->name('attachDownloads');
    }
];
