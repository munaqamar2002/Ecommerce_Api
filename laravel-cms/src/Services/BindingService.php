<?php

namespace HMsoft\Cms\Services;

use Illuminate\Support\Facades\Route;
use Closure;

class BindingService
{

    protected array $resolvers = [];
    protected string $prefix;

    public function __construct()
    {
        $this->prefix = config('cms.binding_prefix', 'cms_');
    }

    /**
     * Register a custom resolver logic for a route parameter.
     *
     * @param string $parameter The route parameter name (e.g., 'post', 'category').
     * @param Closure $callback The function that contains the logic to find the model.
     */
    public function resolver(string $parameter, Closure $callback): void
    {
        $this->resolvers[$this->prefix . $parameter] = $callback;
    }

    /**
     * Apply all registered resolvers as Route Model Bindings.
     * This should be called from a Service Provider's boot method.
     */
    public function boot(): void
    {
        foreach ($this->resolvers as $parameter => $callback) {
            Route::bind($parameter, $callback);
        }
    }

    public function param(string $name): string
    {
        return $this->prefix . $name;
    }
}
