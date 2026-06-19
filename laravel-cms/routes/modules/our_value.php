<?php

use HMsoft\Cms\Facades\BindingService;
use HMsoft\Cms\Http\Controllers\Api\OurValueController;
use HMsoft\Cms\Routing\RouteRegistrar;

return [
    'controller' => OurValueController::class,
    'routes' => function (RouteRegistrar $registrar) {
        $ourValueBindingName = BindingService::param('ourValue');
        $registrar->get('/', 'index')->name('index');
        $registrar->post('/', 'store')->name('store');
        $registrar->post('/update-all', 'updateAll')->name('updateAll');
        $registrar->post('/{' . $ourValueBindingName . '}/image', 'updateImage')->name('updateImage');
        $registrar->post('/{' . $ourValueBindingName . '}', 'update')->name('update');
        $registrar->get('/{' . $ourValueBindingName . '}', 'show')->name('show');
        $registrar->delete('/{' . $ourValueBindingName . '}', 'destroy')->name('destroy');
    }
];
