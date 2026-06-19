<?php

use HMsoft\Cms\Facades\BindingService;
use HMsoft\Cms\Http\Controllers\Api\SectorController;
use HMsoft\Cms\Routing\RouteRegistrar;

return [
    'controller' => SectorController::class,
    'routes' => function (RouteRegistrar $registrar) {
        $sectorBindingName = BindingService::param('sector');
        $registrar->put('/update-all', 'updateAll')->name('updateAll');
        $registrar->post('/{' . $sectorBindingName . '}/image', 'updateImage')->name('updateImage');
        $registrar->get('/', 'index')->name('index');
        $registrar->post('/', 'store')->name('store');
        $registrar->get('/{' . $sectorBindingName . '}', 'show')->name('show');
        $registrar->put('/{' . $sectorBindingName . '}', 'update')->name('update');
        $registrar->delete('/{' . $sectorBindingName . '}', 'destroy')->name('destroy');
    }
];
