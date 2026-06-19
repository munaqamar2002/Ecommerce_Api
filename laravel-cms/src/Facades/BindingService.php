<?php

namespace HMsoft\Cms\Facades;

use Illuminate\Support\Facades\Facade;

/**
 * @method static void resolver(string $parameter, Closure $callback)
 * @method static void boot()
 * @method static string param(string $name)
 */
class BindingService extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return 'cms.binding-service';
    }
}
