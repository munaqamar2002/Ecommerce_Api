<?php

use HMsoft\Cms\Facades\BindingService;
use HMsoft\Cms\Http\Controllers\Api\PermissionController;
use HMsoft\Cms\Http\Controllers\Api\RoleController;
use HMsoft\Cms\Http\Controllers\Api\UserPermissionController;
use HMsoft\Cms\Routing\RouteRegistrar;
use Illuminate\Support\Facades\Route;


// Permission Management
Route::controller(PermissionController::class)->group(function (RouteRegistrar $registrar) {
    $permissionBindingName = BindingService::param('permission');

    $registrar->get('/', 'index')->name('index');
    $registrar->post('/', 'store')->name('store');
    $registrar->get('/{' . $permissionBindingName . '}', 'show')->name('show');
    $registrar->put('/{' . $permissionBindingName . '}', 'update')->name('update');
    $registrar->delete('/{' . $permissionBindingName . '}', 'destroy')->name('destroy');
    $registrar->get('/modules/list', 'getModules')->name('modules');
    $registrar->get('/modules/grouped', 'getByModule')->name('grouped');
    $registrar->post('/bulk-assign-role', 'bulkAssignToRole')->name('bulk-assign-role');
});

// Role Management
Route::controller(RoleController::class)->group(function (RouteRegistrar $registrar) {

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
});

// User Permission & Role Management
Route::controller(UserPermissionController::class)->group(function (RouteRegistrar $registrar) {
    $userBindingName = BindingService::param('user');
    $registrar->get('/{' . $userBindingName . '}/permissions', 'getUserPermissions')->name('permissions');
    $registrar->post('/{' . $userBindingName . '}/permissions/assign', 'assignPermission')->name('permissions.assign');
    $registrar->delete('/{' . $userBindingName . '}/permissions/revoke', 'revokePermission')->name('permissions.revoke');
    $registrar->put('/{' . $userBindingName . '}/permissions/sync', 'syncPermissions')->name('permissions.sync');
    $registrar->post('/{' . $userBindingName . '}/roles/assign', 'assignRole')->name('roles.assign');
    $registrar->delete('/{' . $userBindingName . '}/roles/remove', 'removeRole')->name('roles.remove');
    $registrar->put('/{' . $userBindingName . '}/roles/sync', 'syncRoles')->name('roles.sync');
    $registrar->get('/{' . $userBindingName . '}/authorization-profile', 'getAuthorizationProfile')->name('authorization-profile');
    $registrar->post('/bulk/permissions', 'bulkAssignPermissions')->name('bulk.permissions');
    $registrar->post('/bulk/roles', 'bulkAssignRoles')->name('bulk.roles');
});
