<?php

use HMsoft\Cms\Facades\BindingService;
use HMsoft\Cms\Http\Controllers\Api\PagesMetaController;
use HMsoft\Cms\Routing\RouteRegistrar;

return [
    'controller' => PagesMetaController::class,
    'routes' => function (RouteRegistrar $registrar) {
        $pageMetaBindingName = BindingService::param('pageMeta');
        $registrar->get('/', 'index')->name('index');
        $registrar->post('/', 'store')->name('store');
        $registrar->put("/", 'updateAll')->name('updateAll');
        $registrar->get('/{' . $pageMetaBindingName . '}', 'show')->name('show');
        $registrar->put('/{' . $pageMetaBindingName . '}', 'update')->name('update');
        $registrar->delete('/{' . $pageMetaBindingName . '}', 'destroy')->name('destroy');
    }
];
