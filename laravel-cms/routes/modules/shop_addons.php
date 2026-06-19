<?php

use HMsoft\Cms\Facades\BindingService;
use HMsoft\Cms\Http\Controllers\Api\Shop\ItemAddonController;
use HMsoft\Cms\Routing\RouteRegistrar;

return [
    'controller' => ItemAddonController::class,
    'routes' => function (RouteRegistrar $registrar) {
        // سيتم دمج هذا الملف تحت بادئة: items/{item}/addons
        $addonBindingName = BindingService::param('addon');
        $registrar->get('/', 'index')->name('index');
        $registrar->post('/', 'store')->name('store');
        $registrar->get('/{' . $addonBindingName . '}', 'show')->name('show');
        $registrar->put('/{' . $addonBindingName . '}', 'update')->name('update');
        $registrar->delete('/{' . $addonBindingName . '}', 'destroy')->name('destroy');

        // مسار إضافي لترتيب العناصر إذا احتجت له مستقبلاً
        $registrar->put('/reorder', 'reorder')->name('reorder');
    }
];
