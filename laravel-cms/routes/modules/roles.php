<?php

use HMsoft\Cms\Facades\BindingService;
use HMsoft\Cms\Http\Controllers\Api\RoleController;
use HMsoft\Cms\Routing\RouteRegistrar;

return [
    'controller' => RoleController::class,
    'routes' => function (RouteRegistrar $registrar) {
        $roleBindingName = BindingService::param('role');
        $registrar->get('/', 'index')->name('index');
        $registrar->post('/', 'store')->name('store');
        $registrar->get('/tree', 'tree')->name('tree');
        $registrar->get('/{' . $roleBindingName . '}', 'show')->name('show');
        $registrar->put('/{' . $roleBindingName . '}', 'update')->name('update');
        $registrar->delete('/{' . $roleBindingName . '}', 'destroy')->name('destroy');
        $registrar->post('/{' . $roleBindingName . '}/permissions', 'assignPermissions')->name('assign-permissions');
        $registrar->delete('/{' . $roleBindingName . '}/permissions', 'removePermissions')->name('remove-permissions');
        $registrar->get('/available-parents/{' . $roleBindingName . '?}', 'availableParents')->name('available-parents');
    }
];
