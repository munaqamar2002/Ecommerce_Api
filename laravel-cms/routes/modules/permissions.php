<?php

use HMsoft\Cms\Facades\BindingService;
use HMsoft\Cms\Http\Controllers\Api\PermissionController;
use HMsoft\Cms\Routing\RouteRegistrar;

return [
    'controller' => PermissionController::class,
    'routes' => function (RouteRegistrar $registrar) {
        $permissionBindingName = BindingService::param('permission');
        $registrar->get('/', 'index')->name('index');
        $registrar->post('/', 'store')->name('store');
        $registrar->get('/{' . $permissionBindingName . '}', 'show')->name('show');
        $registrar->put('/{' . $permissionBindingName . '}', 'update')->name('update');
        $registrar->delete('/{' . $permissionBindingName . '}', 'destroy')->name('destroy');
        $registrar->get('/modules/list', 'getModules')->name('modules');
        $registrar->get('/modules/grouped', 'getByModule')->name('grouped');
        $registrar->post('/bulk-assign-role', 'bulkAssignToRole')->name('bulk-assign-role');
    }
];
