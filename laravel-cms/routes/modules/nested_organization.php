<?php

use HMsoft\Cms\Facades\BindingService;
use HMsoft\Cms\Http\Controllers\Api\NestedOrganizationController;
use HMsoft\Cms\Routing\RouteRegistrar;

return [
    'controller' => NestedOrganizationController::class,
    'routes' => function (RouteRegistrar $route) {
        $organizationBindingName = BindingService::param('organization');
        // GET parent/{id}/[type] -> Index (List sponsors/partners)
        $route->get('/', 'index')->name('index');

        // POST parent/{id}/[type] -> Store (Attach organization as [type])
        $route->post('/', 'store')->name('store');

        // DELETE parent/{id}/[type]/{org_id} -> Destroy (Detach)
        $route->delete('/{' . $organizationBindingName . '}', 'destroy')->name('destroy');
    },
];