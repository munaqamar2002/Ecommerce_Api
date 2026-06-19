<?php

namespace HMsoft\Cms\Facades;

use Illuminate\Support\Facades\Facade;

/**
 * @see \HMsoft\Cms\Support\CmsLangs
 * @method static string translate(string $key = null, array $replace = [], string $locale = null)
 * @method static string getDefaultLanguage()
 * @method static string getLocaleDirection(string $locale = null)
 */
class CmsLang extends Facade
{
    protected static function getFacadeAccessor()
    {
        return \HMsoft\Cms\Support\CmsLang::class;
    }
}
