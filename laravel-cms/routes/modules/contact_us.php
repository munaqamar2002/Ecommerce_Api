<?php

use HMsoft\Cms\Facades\BindingService;
use HMsoft\Cms\Http\Controllers\Api\ContactUsController;
use HMsoft\Cms\Routing\RouteRegistrar;

return [
    'controller' => ContactUsController::class,
    'routes' => function (RouteRegistrar $registrar) {

        $messageBindingName = BindingService::param('message');

        $registrar->post('/', 'store')->name('store');
        $registrar->get('/conversations', 'conversations')->name('conversations');
        $registrar->post('/messages-delete-all', 'destroyAll')->name('messages.destroyAll');
        $registrar->post('messages/{' . $messageBindingName . '}/reply', 'reply')->name('messages.reply');
        $registrar->get('/messages', 'index')->name('messages.index');
        $registrar->put('/messages/{' . $messageBindingName . '}', 'update')->name('messages.update')->parameters(['messages' => 'message']);
        // $registrar->apiResource('/messages', 'messages')->parameters(['messages' => 'message']);
    }
];
