<?php

use HMsoft\Cms\Facades\BindingService;
use HMsoft\Cms\Http\Controllers\Api\LanguageController;
use HMsoft\Cms\Routing\RouteRegistrar;

return [
    'controller' => LanguageController::class,
    'routes' => function (RouteRegistrar $registrar) {
        $languageBindingName = BindingService::param('language');
        $registrar->get('/', 'index')->name('index');
        $registrar->post('/', 'store')->name('store');
        $registrar->get('/{' . $languageBindingName . '}', 'show')->name('show');
        $registrar->put('/{' . $languageBindingName . '}', 'update')->name('update');
        $registrar->delete('/{' . $languageBindingName . '}', 'destroy')->name('destroy');
    }
];
