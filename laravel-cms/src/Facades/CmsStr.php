<?php

namespace HMsoft\Cms\Facades;

use Illuminate\Support\Facades\Facade;

/**
 * @see \HMsoft\Cms\Support\CmsStrs
 * @method static string slug(string $title, string $separator = '-', string $lang = 'en')
 * @method static string uuid()
 * @method static string stripTags(?string $html)
 * @method static string formatDescription(string $description, int $maxLength = 100)
 * @method static string youtubeId(string $url)
 * @method static string objectToBase64(mixed $object)
 * @method static mixed base64ToObject(string $base64)
 */
class CmsStr extends Facade
{
    protected static function getFacadeAccessor()
    {
        return \HMsoft\Cms\Support\CmsStr::class;
    }
}
