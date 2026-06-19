<?php

namespace HMsoft\Cms\Routing;

use Closure;
use BadMethodCallException;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Route;
use HMsoft\Cms\Http\Controllers\Api\BlogController;
use HMsoft\Cms\Http\Controllers\Api\PortfolioController;
use HMsoft\Cms\Http\Controllers\Api\ServiceController;
use HMsoft\Cms\Http\Controllers\Api\Shop\BrandController;
use HMsoft\Cms\Facades\BindingService;
use HMsoft\Cms\Http\Controllers\Api\Shop\ShippingCompanyController;

/**
 * The main engine for fluently registering CMS routes.
 * This class is the implementation behind the CmsRoute facade.
 * * المحرك الرئيسي لتسجيل مسارات نظام إدارة المحتوى.
 * يدعم هذا الكلاس نمط التسلسل (Chaining) والربط التلقائي للموديلات (Auto-Binding).
 */
class CmsRouteManager
{
    /**
     * لتخزين الـ macros المعرفة من قبل المطور.
     * @var array
     */
    protected static array $macros = [];

    //======================================================================
    //== Configuration & Factory Methods
    //======================================================================

    /**
     * جلب الإعدادات الافتراضية للمسارات.
     */
    public function getDefaultConfig(): array
    {
        return config('cms.route_defaults', [
            'prefix' => 'api',
            'middleware' => ['api']
        ]);
    }

    /**
     * إنشاء كائن تسجيل موديول جديد (الوسيط).
     */
    protected function newModule(string $name, string $controller, string $file, array $options = [], ?string $defaultModel = null): PendingModuleRegistration
    {
        $defaults = array_merge($this->getDefaultConfig(), [
            'file' => $file,
            'prefix' => $name,
            'as' => "api.{$name}.",
            'options' => $options
        ]);

        $blueprint = new CmsRouteBlueprint($defaults, $name);
        if ($defaultModel) {
            $blueprint->bindTo($defaultModel);
        }
        $blueprint->controller($controller);

        return new PendingModuleRegistration($this, $blueprint);
    }

    //======================================================================
    //== Core Registration Logic (The Workhorse)
    //======================================================================

    /**
     * المنطق النهائي لتسجيل المسارات في نظام لارافيل.
     * يتم استدعاؤه تلقائياً عند انتهاء سلسلة الـ Chaining.
     */
    public function finalizeRouteRegistration0(CmsRouteBlueprint $blueprint): void
    {
        if (!$blueprint->enabled) {
            return;
        }

        // 1. تنفيذ الـ Route Binding التلقائي (The Surgical Brain)
        $this->applyCmsBinding($blueprint);

        // 2. تحميل تعريف المسارات من الملفات البرمجية للموديول
        $routeDefinition = $this->loadRouteDefinition($blueprint->config['file']);
        if (!$routeDefinition || !is_callable($routeDefinition['routes'])) {
            return;
        }

        // 3. تجهيز البيانات الأساسية والـ Metadata
        $controller = $blueprint->controller ?? $routeDefinition['controller'] ?? null;
        $bindingParam = $blueprint->getParameterName();

        $parameterMap = $blueprint->getParameters();

        // تجهيز مصفوفة الحقن الديناميكي (البيانات التي ستُدمج في الـ Request)
        $requestInjections = array_merge(
            $blueprint->config['options'] ?? [],
            $blueprint->getForcedAttributes()
        );

        // تجهيز الـ Defaults الكلية للمسار
        $finalDefaults = array_merge(
            $requestInjections,
            $blueprint->getCustomDefaults()
        );

        // حقن Metadata المحرك لضمان عمل الفاساد والتريتات
        $finalDefaults['_cms_param'] = $bindingParam;
        $finalDefaults['_cms_model'] = $blueprint->getBindingModel();
        $finalDefaults['_owner_binding_key'] = $bindingParam;
        $finalDefaults['_cms_injected_data'] = $requestInjections; // البيانات التي سيقرأها ميدل وير الحقن
        $finalDefaults['_cms_binding_map'] = $parameterMap;

        // 4. تجهيز ميزة التوثيق الاختياري (Optional Auth)
        $optionalAuthMiddleware = null;
        if ($blueprint->hasOptionalAuth()) {
            $guards = implode(',', $blueprint->getOptionalGuards());
            $optionalAuthMiddleware = "cms-optional:{$guards}";
        }

        // 5. معالجة البادئة (Prefix) واستبدال الـ Placeholders
        $groupOptions = $blueprint->config;
        if (isset($groupOptions['prefix'])) {
            $groupOptions['prefix'] = str_replace('{_OWNER_BINDING_}', "{{$bindingParam}}", $groupOptions['prefix']);
        }

        // تنظيف خيارات المجموعة قبل تمريرها لـ Laravel Route Group
        unset($groupOptions['options'], $groupOptions['docs'], $groupOptions['file']);

        // 6. تسجيل المجموعة في لارافيل
        Route::group($groupOptions, function () use ($blueprint, $controller, $routeDefinition, $finalDefaults, $optionalAuthMiddleware) {
            $registrar = new RouteRegistrar();
            ($routeDefinition['routes'])($registrar, $blueprint->config);

            $definedRoutes = $registrar->getRoutes();
            $routesToRegister = $this->filterRoutes($definedRoutes, $blueprint->getOnly(), $blueprint->getExcept());

            foreach ($routesToRegister as $routeData) {
                $routeName = $routeData['name'];
                $actionString = $blueprint->getRouteAction($routeName) ?? $routeData['action'];
                $finalName = $blueprint->getRouteName($routeName) ?? $routeName;
                $middlewareConfig = $blueprint->getRouteMiddleware($routeName);
                $permission = $blueprint->getRoutePermission($routeName);
                $routeDocs = $blueprint->getRouteDocs($routeName);

                $finalAction = (is_string($actionString) && $controller) ? [$controller, $actionString] : $actionString;

                // إنشاء كائن المسار
                $route = Route::{$routeData['method']}($routeData['uri'], $finalAction)->name($finalName);

                // تطبيق الـ Defaults والـ Metadata (بما في ذلك بيانات الحقن)
                $route->setDefaults(array_merge($finalDefaults, ['_docs' => $routeDocs]));

                // --- [سحر المكتبة]: حقن ميدل وير سياق البيانات ---
                $route->middleware(\HMsoft\Cms\Http\Middleware\InjectCmsContext::class);

                // --- تطبيق ميزة Optional Auth الذكية ---
                if ($optionalAuthMiddleware) {
                    $route->middleware($optionalAuthMiddleware);
                }

                // تطبيق الـ Chained methods (مثل where, domain, etc.)
                if (!empty($routeData['chained'])) {
                    foreach ($routeData['chained'] as $call) {
                        if ($call['method'] === 'defaults') {
                            $route->setDefaults(array_merge($route->defaults, $call['parameters'][0]));
                            continue;
                        }
                        $route->{$call['method']}(...$call['parameters']);
                    }
                }

                // تطبيق تخصيصات الميدل وير والصلاحيات اليدوية
                if (!empty($middlewareConfig['replace'])) $route->middleware($middlewareConfig['replace']);
                if (!empty($middlewareConfig['add'])) $route->middleware($middlewareConfig['add']);
                if (!empty($middlewareConfig['remove'])) $route->withoutMiddleware($middlewareConfig['remove']);
                if ($permission) $route->middleware("can:{$permission}");
            }

            // تسجيل المسارات المضافة يدوياً (Added Routes) وحقن السياق فيها أيضاً
            foreach ($blueprint->addedRoutes as $addedRouteData) {
                $addedRoute = Route::{$addedRouteData['method']}($addedRouteData['uri'], $addedRouteData['action'])->name($addedRouteData['name']);

                if ($controller && is_string($addedRouteData['action'])) {
                    $addedRoute->uses([$controller, $addedRouteData['action']]);
                }

                $addedRoute->middleware(\HMsoft\Cms\Http\Middleware\InjectCmsContext::class);

                if ($optionalAuthMiddleware) {
                    $addedRoute->middleware($optionalAuthMiddleware);
                }
            }

            // تنفيذ الـ Taps لتعديل المسار بعد تسجيله
            foreach ($blueprint->taps as $routeName => $cb) {
                $fullRouteName = $blueprint->config['as'] . ($blueprint->getRouteName($routeName) ?? $routeName);
                if ($routeObject = Route::getRoutes()->getByName($fullRouteName)) {
                    $cb($routeObject);
                }
            }
        });
    }
    public function finalizeRouteRegistration(CmsRouteBlueprint $blueprint): void
    {
        if (!$blueprint->enabled) {
            return;
        }

        // 1. تنفيذ الـ Route Binding التلقائي (The Surgical Brain)
        $this->applyCmsBinding($blueprint);

        // 2. تحميل تعريف المسارات من الملفات البرمجية للموديول
        $routeDefinition = $this->loadRouteDefinition($blueprint->config['file']);
        if (!$routeDefinition || !is_callable($routeDefinition['routes'])) {
            return;
        }

        // 3. تجهيز البيانات والـ Metadata
        $controller = $blueprint->controller ?? $routeDefinition['controller'] ?? null;
        $bindingParam = $blueprint->getParameterName();

        // 🌟 جلب خريطة الأسماء المخصصة (مثلاً: ['cmc_category' => 'user_cat'])
        $parameterMap = $blueprint->getParameters();

        // تجهيز مصفوفة الحقن والـ Defaults
        $requestInjections = array_merge($blueprint->config['options'] ?? [], $blueprint->getForcedAttributes());
        $finalDefaults = array_merge($requestInjections, $blueprint->getCustomDefaults());

        $finalDefaults['_cms_param'] = $bindingParam;
        $finalDefaults['_cms_model'] = $blueprint->getBindingModel();
        $finalDefaults['_owner_binding_key'] = $bindingParam;
        $finalDefaults['_cms_injected_data'] = $requestInjections;
        $finalDefaults['_cms_binding_map'] = $parameterMap;

        // 4. تجهيز ميزة التوثيق الاختياري
        $optionalAuthMiddleware = null;
        if ($blueprint->hasOptionalAuth()) {
            $guards = implode(',', $blueprint->getOptionalGuards());
            $optionalAuthMiddleware = "cms-optional:{$guards}";
        }

        // 5. معالجة البادئة (Prefix) واستبدال كافة الـ Placeholders
        $groupOptions = $blueprint->config;
        if (isset($groupOptions['prefix'])) {
            // استبدال الـ Placeholder الخاص بالمالك
            $groupOptions['prefix'] = str_replace('{_OWNER_BINDING_}', "{{$bindingParam}}", $groupOptions['prefix']);

            // 🌟 استبدال أي أسماء أخرى معرفة في الـ bindingNames داخل الـ Prefix
            foreach ($parameterMap as $oldName => $newName) {
                $groupOptions['prefix'] = str_replace("{{$oldName}}", "{{$newName}}", $groupOptions['prefix']);
            }
        }

        unset($groupOptions['options'], $groupOptions['docs'], $groupOptions['file']);

        // 6. تسجيل المجموعة في لارافيل
        Route::group($groupOptions, function () use ($blueprint, $controller, $routeDefinition, $finalDefaults, $optionalAuthMiddleware, $parameterMap) {
            $registrar = new RouteRegistrar();
            ($routeDefinition['routes'])($registrar, $blueprint->config);

            $definedRoutes = $registrar->getRoutes();
            $routesToRegister = $this->filterRoutes($definedRoutes, $blueprint->getOnly(), $blueprint->getExcept());

            foreach ($routesToRegister as $routeData) {
                $uri = $routeData['uri'];

                // 🌟 السحر هنا: تبديل الأسماء داخل الـ URI لكل مسار فردي (show, edit, etc.)
                // إذا كان الرابط في الملف '{cmc_category}' سيتحول إلى '{user_cat}'
                foreach ($parameterMap as $oldName => $newName) {
                    $uri = str_replace("{{$oldName}}", "{{$newName}}", $uri);
                }

                $routeName = $routeData['name'];
                $actionString = $blueprint->getRouteAction($routeName) ?? $routeData['action'];
                $finalName = $blueprint->getRouteName($routeName) ?? $routeName;
                $middlewareConfig = $blueprint->getRouteMiddleware($routeName);
                $permission = $blueprint->getRoutePermission($routeName);
                $routeDocs = $blueprint->getRouteDocs($routeName);

                $finalAction = (is_string($actionString) && $controller) ? [$controller, $actionString] : $actionString;

                // 🌟 إنشاء المسار بالـ URI الجديد المبدّل
                $route = Route::{$routeData['method']}($uri, $finalAction)->name($finalName);

                $route->setDefaults(array_merge($finalDefaults, ['_docs' => $routeDocs]));
                $route->middleware(\HMsoft\Cms\Http\Middleware\InjectCmsContext::class);

                if ($optionalAuthMiddleware) {
                    $route->middleware($optionalAuthMiddleware);
                }

                // تطبيق Chained methods
                if (!empty($routeData['chained'])) {
                    foreach ($routeData['chained'] as $call) {
                        if ($call['method'] === 'defaults') {
                            $route->setDefaults(array_merge($route->defaults, $call['parameters'][0]));
                            continue;
                        }
                        $route->{$call['method']}(...$call['parameters']);
                    }
                }

                if (!empty($middlewareConfig['replace'])) $route->middleware($middlewareConfig['replace']);
                if (!empty($middlewareConfig['add'])) $route->middleware($middlewareConfig['add']);
                if (!empty($middlewareConfig['remove'])) $route->withoutMiddleware($middlewareConfig['remove']);
                if ($permission) $route->middleware("can:{$permission}");
            }

            // مسارات مضافة يدوياً
            foreach ($blueprint->addedRoutes as $addedRouteData) {
                $addedRoute = Route::{$addedRouteData['method']}($addedRouteData['uri'], $addedRouteData['action'])->name($addedRouteData['name']);
                if ($controller && is_string($addedRouteData['action'])) {
                    $addedRoute->uses([$controller, $addedRouteData['action']]);
                }
                $addedRoute->middleware(\HMsoft\Cms\Http\Middleware\InjectCmsContext::class);
            }
        });

        // 🌟 7. تطبيق الـ Bindings العالمية (خارج الـ Group لضمان شموليتها)
        // الآن بما أن الـ URI يحتوي على 'user_cat'، فإن Bind('user_cat') سيعمل ولن يدهس أحداً
        foreach ($blueprint->getCustomBindings() as $key => $callback) {
            Route::bind($key, $callback);
        }
    }

    protected function applyCmsBinding(CmsRouteBlueprint $blueprint): void
    {
        // 1. تنفيذ الـ Bindings المخصصة (إذا استخدم المبرمج bindWith)
        foreach ($blueprint->getCustomBindings() as $customParam => $resolver) {
            Route::bind($customParam, $resolver);
        }

        // 2. الربط التلقائي الذكي
        $modelClass = $blueprint->getBindingModel();
        $param = $blueprint->getParameterName(); // سيعيد الآن الاسم الصحيح بالبادئة (مثلاً cms_brand)
        // dd($modelClass, $param);

        if ($modelClass && class_exists($modelClass) && !isset($blueprint->getCustomBindings()[$param])) {

            // نمرر $param للـ Closure لضمان استخدامه في الاستعلام
            Route::bind($param, function ($value, $route) use ($modelClass, $blueprint, $param) {
                $modelInstance = app($modelClass);

                // استخدام منطق لارافيل الأصلي لتحديد حقل البحث (id أو slug أو غيره)
                $query = $modelInstance->resolveRouteBindingQuery(
                    $modelInstance->newQuery(),
                    $value,
                    $route->bindingFieldFor($param)
                );

                // تطبيق فلترة النوع (للموديولات التي تشترك في نفس الجدول مثل التصنيفات)
                $type = $route->getAction('options.type') ?? $route->parameter('type');
                $module = $blueprint->getModuleName();

                if ($type && $module) {
                    if (str_contains($module, 'categories')) {
                        $query->where('type', $type);
                    } elseif (str_contains($module, 'attributes')) {
                        $query->where('scope', $type);
                    }
                }

                // تنفيذ الاستعلام؛ إذا لم يجد السجل سيرمي 404 بدلاً من إرجاع كائن فارغ
                return $query->firstOrFail();
            });
        }
    }

    /**
     * جلب الكائن المربوط بالمسار الحالي (Facade Helper).
     */
    public function owner()
    {
        $route = request()->route();
        if (!$route) return null;

        $paramName = $route->getAction('_cms_param');
        return $paramName ? $route->parameter($paramName) : null;
    }

    //======================================================================
    //== Standard Module Resources (Shortcuts)
    //======================================================================

    public function blogs(): PendingModuleRegistration
    {
        return $this->newModule('blogs', BlogController::class, 'blog.php', defaultModel: \HMsoft\Cms\Models\Content\Blog::class);
    }

    public function portfolios(): PendingModuleRegistration
    {
        return $this->newModule('portfolios', PortfolioController::class, 'portfolio.php', defaultModel: \HMsoft\Cms\Models\Content\Portfolio::class);
    }

    public function services(): PendingModuleRegistration
    {
        return $this->newModule('services', ServiceController::class, 'service.php', defaultModel: \HMsoft\Cms\Models\Content\Service::class);
    }

    public function sectors(): PendingModuleRegistration
    {
        return $this->newModule('sectors', \HMsoft\Cms\Http\Controllers\Api\SectorController::class, 'sector.php', defaultModel: \HMsoft\Cms\Models\Sector\Sector::class);
    }

    public function statistics(): PendingModuleRegistration
    {
        return $this->newModule('statistics', \HMsoft\Cms\Http\Controllers\Api\StatisticsController::class, 'statistics.php', defaultModel: \HMsoft\Cms\Models\Statistics\Statistics::class);
    }

    public function ourValues(): PendingModuleRegistration
    {
        return $this->newModule('our_values', \HMsoft\Cms\Http\Controllers\Api\OurValueController::class, 'our_value.php', defaultModel: \HMsoft\Cms\Models\OurValue\OurValue::class);
    }

    public function sliders(): PendingModuleRegistration
    {
        return $this->newModule('sliders', \HMsoft\Cms\Http\Controllers\Api\SliderController::class, 'slider.php', defaultModel: \HMsoft\Cms\Models\Slider\Slider::class);
    }

    //======================================================================
    //== Nested Module Resources
    //======================================================================

    public function nestedOrganizations(string $parentResource, string $type): PendingModuleRegistration
    {
        $pluralType = Str::plural($type);
        return $this->newModule(
            "{$parentResource}/{$pluralType}",
            // "{$parentResource}/{_OWNER_BINDING_}/{$pluralType}",
            \HMsoft\Cms\Http\Controllers\Api\NestedOrganizationController::class,
            'nested_organization.php',
            ['type' => $type, 'parent_resource' => $parentResource],
            defaultModel: \HMsoft\Cms\Models\Organizations\Organization::class
        );
    }

    public function nestedBlogs(string $parent): PendingModuleRegistration
    {
        return $this->newModule(
            "{$parent}/blogs",
            // "{$parent}/{_OWNER_BINDING_}/blogs",
            \HMsoft\Cms\Http\Controllers\Api\NestedBlogController::class,
            'nested_blog.php',
            ['parent_resource' => $parent],
            defaultModel: \HMsoft\Cms\Models\Content\Blog::class,
        );
    }

    public function features(string $parent): PendingModuleRegistration
    {
        return $this->newModule(
            "{$parent}-features",
            \HMsoft\Cms\Http\Controllers\Api\FeatureController::class,
            'features.php',
            ['owner_url_name' => $parent],
            defaultModel: \HMsoft\Cms\Models\Shared\Feature::class
        );
    }

    public function faqs(string $parent): PendingModuleRegistration
    {
        return $this->newModule(
            "
            {$parent}/faqs",
            // "{$parent}/{_OWNER_BINDING_}/faqs",
            \HMsoft\Cms\Http\Controllers\Api\FaqController::class,
            'faqs.php',
            ['owner_url_name' => $parent],
            defaultModel: \HMsoft\Cms\Models\Shared\Faq::class
        );
    }

    public function media(string $parent): PendingModuleRegistration
    {
        return $this->newModule(
            "{$parent}-media",
            \HMsoft\Cms\Http\Controllers\Api\MediaController::class,
            'media.php',
            ['owner_url_name' => $parent],
            defaultModel: \HMsoft\Cms\Models\Shared\Medium::class
        );
    }

    //======================================================================
    //== Specialized Modules
    //======================================================================

    public function category(string $type): PendingModuleRegistration
    {
        return $this->newModule(
            "{$type}-categories",
            \HMsoft\Cms\Http\Controllers\Api\CategoryController::class,
            'category.php',
            ['type' => $type],
            defaultModel: \HMsoft\Cms\Models\Shared\Category::class
        );
    }


    public function legal(string $type): PendingModuleRegistration
    {
        return $this->newModule(
            "{$type}-legals",
            \HMsoft\Cms\Http\Controllers\Api\LegalsController::class,
            'legals.php',
            ['type' => $type],
            defaultModel: \HMsoft\Cms\Models\Legal\Legal::class
        );
    }

    public function attribute(string $type): PendingModuleRegistration
    {
        return $this->newModule("{$type}-attributes", \HMsoft\Cms\Http\Controllers\Api\AttributeController::class, 'attribute.php', [
            'scope' => $type
        ], defaultModel: \HMsoft\Cms\Models\Shared\Attribute::class);
    }

    public function settings(): PendingModuleRegistration
    {
        return $this->newModule('settings', \HMsoft\Cms\Http\Controllers\Api\BusinessSettingController::class, 'settings.php', defaultModel: \HMsoft\Cms\Models\BusinessSetting::class);
    }

    public function contactUs(): PendingModuleRegistration
    {
        return $this->newModule('contact-us', \HMsoft\Cms\Http\Controllers\Api\ContactUsController::class, 'contact_us.php', defaultModel: \HMsoft\Cms\Models\ContactUs\ContactUs::class);
    }

    //======================================================================
    //== Core Helpers & Utilities
    //======================================================================

    protected function loadRouteDefinition(string $fileName): ?array
    {
        $filePath = __DIR__ . '/../../routes/modules/' . $fileName;
        if (file_exists($filePath)) {
            return require $filePath;
        }
        return null;
    }

    protected function filterRoutes(array $routes, array $only, array $except): array
    {
        if (!empty($only)) {
            return array_filter($routes, fn($route) => in_array($route['name'], $only));
        }
        if (!empty($except)) {
            return array_filter($routes, fn($route) => !in_array($route['name'], $except));
        }
        return $routes;
    }

    public function version(string $version, Closure $routes): void
    {
        Route::prefix($version)->group($routes);
    }

    public static function macro(string $name, object|callable $macro): void
    {
        static::$macros[$name] = $macro;
    }

    public function __call(string $method, array $parameters): mixed
    {
        if (! isset(static::$macros[$method])) {
            throw new BadMethodCallException("Method {$method} does not exist.");
        }
        $macro = static::$macros[$method];
        return $macro instanceof Closure ? $macro->call($this, ...$parameters) : $macro(...$parameters);
    }

    /**
     * جلب الاسم الفعلي للـ Parameter في حال قام المبرمج بتغييره عبر bindingNames
     */
    public function getRealParamName(string $originalName): string
    {
        $route = request()->route();
        if (!$route) return $originalName;

        // 🌟 السر هنا: نقرأ من defaults بدلاً من getAction
        $map = $route->defaults['_cms_binding_map'] ?? [];

        return $map[$originalName] ?? $originalName;
    }
}
