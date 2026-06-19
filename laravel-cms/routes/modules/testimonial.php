<?php

use HMsoft\Cms\Facades\BindingService;
use HMsoft\Cms\Http\Controllers\Api\TestimonialController;
use HMsoft\Cms\Routing\RouteRegistrar;

return [
    'controller' => TestimonialController::class,
    'routes' => function (RouteRegistrar $registrar) {
        $testimonialBindingName = BindingService::param('testimonial');
        $registrar->put('/update-all', 'updateAll')->name('updateAll');
        $registrar->post('/{' . $testimonialBindingName . '}/image', 'updateImage')->name('updateImage');
        $registrar->get('/', 'index')->name('index');
        $registrar->post('/', 'store')->name('store');
        $registrar->get('/{' . $testimonialBindingName . '}', 'show')->name('show');
        $registrar->put('/{' . $testimonialBindingName . '}', 'update')->name('update');
        $registrar->delete('/{' . $testimonialBindingName . '}', 'destroy')->name('destroy');
    }
];
