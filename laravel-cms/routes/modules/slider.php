<?php

use HMsoft\Cms\Facades\BindingService;
use HMsoft\Cms\Http\Controllers\Api\SliderController;
use HMsoft\Cms\Routing\RouteRegistrar;

return [
    /**
     * The controller for slider-related actions.
     */
    'controller' => SliderController::class,

    /**
     * Routes for this module.
     * The prefix and name prefix are applied by the CmsRouteManager.
     */
    'routes' => function (RouteRegistrar $registrar, array $config) {

        // استخراج النوع من الإعدادات (مثلاً: header, popup, footer)
        $type = $config['options']['type'] ?? null;

        $sliderBindingName = BindingService::param('slider');

        $registrar->get('/', 'index')->name('index')->defaults('type', $type);
        $registrar->post('/', 'store')->name('store')->defaults('type', $type);
        $registrar->post('/updateAll', 'updateAll')->name('updateAll')->defaults('type', $type);
        $registrar->delete('/bulk-delete', 'bulkDelete')->name('bulkDelete')->defaults('type', $type);

        $registrar->get('/{' . $sliderBindingName . '}', 'show')->name('show')->defaults('type', $type);
        $registrar->post('/{' . $sliderBindingName . '}', 'update')->name('update')->defaults('type', $type);
        $registrar->delete('/{' . $sliderBindingName . '}', 'destroy')->name('destroy')->defaults('type', $type);

        // مسار خاص لتحديث الصورة فقط
        $registrar->post('/{' . $sliderBindingName . '}/media', 'updateMedia')->name('updateMedia')->defaults('type', $type);
    }
];
