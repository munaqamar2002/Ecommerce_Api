<?php

namespace HMsoft\Cms\Facades;

use Illuminate\Support\Facades\Facade;

/**
 * @method static \HMsoft\Cms\Routing\CmsRouteBlueprint module(string $moduleName)
 * @method static \HMsoft\Cms\Routing\CmsRouteBlueprint blog(?string $type = null)
 * @method static \HMsoft\Cms\Routing\CmsRouteBlueprint portfolio(?string $type = null)
 * @method static \HMsoft\Cms\Routing\CmsRouteBlueprint service(?string $type = null)
 * @method static \HMsoft\Cms\Routing\CmsRouteBlueprint category(string $type)
 * @method static \HMsoft\Cms\Routing\CmsRouteBlueprint attribute(string $scope)
 * @method static \HMsoft\Cms\Routing\CmsRouteBlueprint media(string $ownerType)
 * @method static \HMsoft\Cms\Routing\CmsRouteBlueprint sliders()
 * @method static \HMsoft\Cms\Routing\CmsRouteBlueprint ourValues()
 * @method static \HMsoft\Cms\Routing\CmsRouteBlueprint userAuthorizations()
 * @method static \HMsoft\Cms\Routing\CmsRouteBlueprint authorization()
 * @method static void version(string $version, \Closure $routes)
 * @method static \HMsoft\Cms\Routing\CmsRouteBlueprint legal(string $type)
 * @see \HMsoft\Cms\Routing\CmsRouteManager
 * @see \HMsoft\Cms\Routing\CmsRouteBlueprint
 */
class CmsRoute extends Facade
{
    /**
     * Get the registered name of the component.
     *
     * @return string
     */
    protected static function getFacadeAccessor()
    {
        return 'cms-route';
    }
}
