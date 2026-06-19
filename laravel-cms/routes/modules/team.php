<?php

use HMsoft\Cms\Facades\BindingService;
use HMsoft\Cms\Http\Controllers\Api\TeamController;
use HMsoft\Cms\Routing\RouteRegistrar;

return [
    'controller' => TeamController::class,
    'routes' => function (RouteRegistrar $registrar     ) {
        $teamBindingName = BindingService::param('team');
        $registrar->post('/{' . $teamBindingName . '}/image', 'updateImage')->name('updateImage');
        $registrar->post('/', 'store')->name('store');
        $registrar->get('/', 'index')->name('index');
        $registrar->get('/{' . $teamBindingName . '}', 'show')->name('show');
        $registrar->put('/{' . $teamBindingName . '}', 'update')->name('update');
        $registrar->delete('/{' . $teamBindingName . '}', 'destroy')->name('destroy');
    }
];
