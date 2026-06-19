<?php

namespace HMsoft\Cms\Facades;

use Illuminate\Support\Facades\Facade;

/**
 * @see \HMsoft\Cms\Support\CmsConfigs
 * @method static string get(string $key, mixed $default = null)
 * @method static string getWebConfig(string $name): string|object|array|null
 * @method static string getSettings(array $object, string $type): string|object|array|null
 * @method static string getFromDb(string $type): string|object|array|null
 * @method static string imageDir(string $type): string
 * @method static string fileSetting(string $key, mixed $default = null)
 * @method static string contentSetting(string $key, mixed $default = null)
 */
class CmsConfig extends Facade
{
    protected static function getFacadeAccessor()
    {
        return \HMsoft\Cms\Support\CmsConfig::class;
    }
}
