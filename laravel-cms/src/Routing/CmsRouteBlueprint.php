<?php

namespace HMsoft\Cms\Routing;

use Closure;

/**
 * Represents a configurable blueprint for a route group with fluent interface support.
 * يمثل مخططاً قابلاً للتعديل لمجموعة مسارات مع دعم واجهة البرمجة المتسلسلة.
 */
class CmsRouteBlueprint
{
    public bool $enabled = true;
    public array $config = [];
    public array $parameters = [];
    public ?string $controller = null;

    // Properties for advanced control (Original features)
    protected array $only = [];
    protected array $except = [];
    protected array $routeMiddleware = [];
    protected array $routeNames = [];
    protected array $routeActions = [];
    protected array $routePermissions = [];
    protected array $routeDocs = [];
    public array $addedRoutes = [];
    public array $taps = [];
    protected array $customDefaults = [];

    // Properties for contextual binding (New surgical brain)
    protected ?string $moduleName = null;
    protected ?string $bindingModel = null;
    protected ?string $ownerBindingName = null;

    protected array $customBindings = [];

    protected bool $useOptionalAuth = false;
    protected array $optionalGuards = ['sanctum', 'web'];

    /**
     * المصفوفة التي ستخزن الخصائص المراد حقنها في الـ Request
     * @var array
     */
    protected array $forcedAttributes = [];


    public function __construct(array $initialConfig, ?string $moduleName = null)
    {
        $this->config = $initialConfig;
        $this->moduleName = $moduleName;
    }


    public function bindingNames(array $map): self
    {
        $this->parameters = array_merge($this->parameters, $map);
        return $this;
    }

    /**
     * جلب كافة البارامترات المعرفة
     */
    public function getParameters(): array
    {
        return $this->parameters;
    }

    public function getBindingParam(): string
    {
        return $this->parameters['cmc_module_name']
            ?? $this->ownerBindingName
            ?? 'id';
    }

    /**
     * تحديد سمات إجبارية يتم حقنها تلقائياً في طلبات الـ API (POST/PUT/GET)
     * * @param array $attributes مصفوفة مفتاح وقيمة (e.g. ['type' => 'item'])
     * @return $this
     */
    public function forceAttributes(array $attributes): static
    {
        // دمج السمات الجديدة مع الموجودة مسبقاً
        $this->forcedAttributes = array_merge($this->forcedAttributes, $attributes);

        return $this;
    }

    /**
     * جلب كافة السمات المحقونة لهذا الموديول
     * * @return array
     */
    public function getForcedAttributes(): array
    {
        return $this->forcedAttributes;
    }

    /**
     * تفعيل التوثيق الاختياري للموديول.
     * يسمح بدخول الزوار مع التعرف على المستخدم إذا كان مسجلاً.
     */
    public function optionalAuth(array $guards = ['sanctum', 'web']): static
    {
        $this->useOptionalAuth = true;
        $this->optionalGuards = $guards;
        return $this;
    }

    public function hasOptionalAuth(): bool
    {
        return $this->useOptionalAuth;
    }

    public function getOptionalGuards(): array
    {
        return $this->optionalGuards;
    }

    //======================================================================
    //== Contextual Binding Methods (الربط السياقي)
    //======================================================================


    /**
     * تعريف منطق ربط مخصص لبارامترات المسار.
     * @param array<string, \Closure> $bindings مصفوفة مفتاحها اسم البارامتر وقيمتها الوظيفة التي تجلبه.
     */
    public function bindWith(array $bindings): static
    {
        $this->customBindings = array_merge($this->customBindings, $bindings);
        return $this;
    }

    public function getCustomBindings(): array
    {
        return $this->customBindings;
    }

    /**
     * Explicitly bind the route to a specific model class.
     * ربط المسار بموديل محدد بشكل صريح.
     */
    public function bindTo(string $modelClass): static
    {
        $this->bindingModel = $modelClass;
        return $this;
    }

    /**
     * Explicitly define the route model binding parameter name.
     * تعريف اسم متغير ربط الموديل (مثل 'slug' بدلاً من 'brand').
     */
    public function ownerBinding(string $name): static
    {
        $this->ownerBindingName = $name;
        return $this;
    }

    //======================================================================
    //== Group Level Control (التحكم على مستوى المجموعة)
    //======================================================================

    public function prefix(string $prefix): static
    {
        $this->config['prefix'] = $prefix;
        return $this;
    }

    public function name(string $name): static
    {
        $this->config['as'] = $name;
        return $this;
    }

    public function middleware(array|string $middleware): static
    {
        $this->config['middleware'] = (array) $middleware;
        return $this;
    }

    public function addMiddleware(array|string $middleware): static
    {
        $current = $this->config['middleware'] ?? [];
        $this->config['middleware'] = array_unique(array_merge($current, (array) $middleware));
        return $this;
    }

    public function controller(string $controllerClass): static
    {
        $this->controller = $controllerClass;
        return $this;
    }

    public function disable(): static
    {
        $this->enabled = false;
        return $this;
    }

    //======================================================================
    //== Route Filtering (فلترة المسارات)
    //======================================================================

    public function only(array|string $routes): static
    {
        $this->only = (array) $routes;
        return $this;
    }

    public function except(array|string $routes): static
    {
        $this->except = (array) $routes;
        return $this;
    }

    //======================================================================
    //== Per-Route Control (التحكم الدقيق بالمسارات)
    //======================================================================

    public function addMiddlewareToRoute(string $routeName, array|string $middleware): static
    {
        $this->routeMiddleware[$routeName]['add'] = (array) $middleware;
        return $this;
    }

    public function middlewareFor(string $routeName, array|string $middleware): static
    {
        $this->routeMiddleware[$routeName]['replace'] = (array) $middleware;
        return $this;
    }

    public function withoutMiddlewareFor(array $routeNames, array|string $middleware): static
    {
        foreach ($routeNames as $route) {
            $this->routeMiddleware[$route]['remove'] = (array) $middleware;
        }
        return $this;
    }

    public function nameFor(string $routeName, string $newName): static
    {
        $this->routeNames[$routeName] = $newName;
        return $this;
    }

    public function actionFor(string $routeName, array|string|Closure $action): static
    {
        $this->routeActions[$routeName] = $action;
        return $this;
    }

    public function addRoute(string $method, string $uri, string $action, string $name): static
    {
        $this->addedRoutes[] = compact('method', 'uri', 'action', 'name');
        return $this;
    }

    public function tap(string $routeName, Closure $callback): static
    {
        $this->taps[$routeName] = $callback;
        return $this;
    }

    public function defaults(array $defaults): static
    {
        $this->customDefaults = array_merge($this->customDefaults, $defaults);
        return $this;
    }

    //======================================================================
    //== Feature Integrations (تكامل الميزات)
    //======================================================================

    public function permission(string $permission): static
    {
        return $this->addMiddleware("can:{$permission}");
    }

    public function permissionFor(string $routeName, string $permission): static
    {
        $this->routePermissions[$routeName] = $permission;
        return $this;
    }

    public function docs(array $docs): static
    {
        $this->config['docs'] = $docs;
        return $this;
    }

    public function docsFor(string $routeName, array $docs): static
    {
        $this->routeDocs[$routeName] = $docs;
        return $this;
    }

    //======================================================================
    //== Internal Inference Helpers (توابع الاستنتاج الداخلي)
    //======================================================================

    public function getBindingModel(): ?string
    {
        if ($this->bindingModel) return $this->bindingModel;
        return config("cms.morph_map.{$this->moduleName}");
    }

    // public function getParameterName(): string
    // {
    //     return $this->ownerBindingName ?? ($this->moduleName ? Str::singular($this->moduleName) : 'owner');
    // }

    public function getParameterName(): string
    {
        // إذا قام المطور بتحديد اسم مخصص يدوياً نستخدمه كما هو
        if ($this->ownerBindingName) {
            return $this->ownerBindingName;
        }
        
        // استنتاج الاسم المفرد للموديول (مثلاً brands تصبح brand)
        $baseName = $this->moduleName ? \Illuminate\Support\Str::singular($this->moduleName) : 'owner';

        // جلب البادئة من الإعدادات لضمان التطابق مع BindingService
        // الافتراضي هو 'cms_' حسب كلاس BindingService
        $prefix = config('cms.binding_prefix', 'cmc_');

        return $prefix . $baseName;
    }

    public function getModuleName(): ?string
    {
        return $this->moduleName;
    }

    /**
     * Get the final configuration array for the Route::group() call.
     */
    public function getFinalGroupConfig(): array
    {
        $bindingParam = $this->getParameterName();
        $groupOptions = $this->config;

        // Replace the placeholder in the prefix with the actual parameter name
        if (isset($groupOptions['prefix'])) {
            $groupOptions['prefix'] = str_replace('{_OWNER_BINDING_}', "{{$bindingParam}}", $groupOptions['prefix']);
        }

        // Prepare the internal metadata
        $options = array_merge($groupOptions['options'] ?? [], $this->customDefaults);
        $options['_cms_param'] = $bindingParam;
        $options['_cms_model'] = $this->getBindingModel();

        $groupOptions['options'] = $options;

        return $groupOptions;
    }

    //======================================================================
    //== Internal Getters
    //======================================================================

    public function getOnly(): array
    {
        return $this->only;
    }
    public function getExcept(): array
    {
        return $this->except;
    }
    public function getRouteMiddleware(string $routeName): array
    {
        return $this->routeMiddleware[$routeName] ?? [];
    }
    public function getRouteName(string $routeName): ?string
    {
        return $this->routeNames[$routeName] ?? null;
    }
    public function getRouteAction(string $routeName): array|string|Closure|null
    {
        return $this->routeActions[$routeName] ?? null;
    }
    public function getRoutePermission(string $routeName): ?string
    {
        return $this->routePermissions[$routeName] ?? null;
    }
    public function getRouteDocs(string $routeName): array
    {
        return $this->routeDocs[$routeName] ?? [];
    }
    public function getCustomDefaults(): array
    {
        return $this->customDefaults;
    }
}
