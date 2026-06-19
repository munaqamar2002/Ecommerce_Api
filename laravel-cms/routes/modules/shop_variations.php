<?php

use HMsoft\Cms\Facades\BindingService;
use HMsoft\Cms\Http\Controllers\Api\Shop\ItemVariationController;
use HMsoft\Cms\Routing\RouteRegistrar;

return [
    'controller' => ItemVariationController::class,
    'routes' => function (RouteRegistrar $registrar) {
        // المسار سيكون: api/items/{item}/variations
        $variationBindingName = BindingService::param('variation');
        $registrar->get('/', 'index')->name('index');
        $registrar->post('/', 'store')->name('store');
        $registrar->get('/{' . $variationBindingName . '}', 'show')->name('show');
        $registrar->put('/{' . $variationBindingName . '}', 'update')->name('update');
        $registrar->delete('/{' . $variationBindingName . '}', 'destroy')->name('destroy');
    }
];
