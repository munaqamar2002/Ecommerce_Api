<?php

namespace HMsoft\Cms\Routing;

/**
 * @method $this prefix(string $prefix)
 * @method $this name(string $name)
 * @method $this middleware(array|string $middleware)
 * @method $this addMiddleware(array|string $middleware)
 * @method $this controller(string $controllerClass)
 * @method $this only(array|string $routes)
 * @method $this except(array|string $routes)
 * @method $this bindTo(string $modelClass)
 * @method $this ownerBinding(string $name)
 * @method $this permission(string $permission)
 * @method $this withoutMiddlewareFor(array $routeNames, array|string $middleware)
 * @method $this middlewareFor(string $routeName, array|string $middleware)
 * @method $this addMiddlewareToRoute(string $routeName, array|string $middleware)
 * @method $this nameFor(string $routeName, string $newName)
 * @method $this actionFor(string $routeName, array|string|\Closure $action)
 * @method $this addRoute(string $method, string $uri, string $action, string $name)
 * @method $this tap(string $routeName, \Closure $callback)
 * @method $this docs(array $docs)
 * @method $this docsFor(string $routeName, array $docs)
 * @method $this defaults(array $defaults)
 * @method $this bindWith(array $bindings)
 * @method $this optionalAuth(array $guards = ['sanctum', 'web'])
 * * @mixin \HMsoft\Cms\Routing\CmsRouteBlueprint
 */
class PendingModuleRegistration
{
    /**
     * The blueprint containing the configuration.
     */
    protected CmsRouteBlueprint $blueprint;

    /**
     * The manager instance responsible for registration.
     */
    protected CmsRouteManager $manager;

    /**
     * Flag to prevent multiple registrations.
     */
    protected bool $registered = false;

    /**
     * Create a new pending registration instance.
     */
    public function __construct(CmsRouteManager $manager, CmsRouteBlueprint $blueprint)
    {
        $this->manager = $manager;
        $this->blueprint = $blueprint;
    }

    /**
     * Handle dynamic method calls and proxy them to the blueprint.
     * هذا الميثود هو سر الـ Chaining؛ يقوم بتمرير الاستدعاءات للـ Blueprint
     * ويعيد الكائن الحالي $this للمحافظة على السلسلة.
     */
    public function __call($method, $parameters)
    {
        $result = $this->blueprint->{$method}(...$parameters);

        // إذا أعاد الـ Blueprint نفسه (وهذا ما يفعله في أغلب التوابع)، 
        // نعيد Proxy الـ Pending للمحافظة على واجهة الاستخدام.
        if ($result instanceof CmsRouteBlueprint) {
            return $this;
        }

        return $result;
    }

    /**
     * Explicitly register the module.
     */
    public function register(): void
    {
        if ($this->registered) {
            return;
        }

        $this->manager->finalizeRouteRegistration($this->blueprint);
        $this->registered = true;
    }

    /**
     * Get the underlying blueprint.
     */
    public function getBlueprint(): CmsRouteBlueprint
    {
        return $this->blueprint;
    }

    /**
     * Handle the object destruction.
     * هذا الميثود "سحري"؛ عندما ينتهي المبرمج من كتابة السطر في ملف المسارات،
     * يتم تدمير الكائن تلقائياً، وهنا نقوم بتنفيذ التسجيل في لارافيل.
     */
    public function __destruct()
    {
        $this->register();
    }
}
