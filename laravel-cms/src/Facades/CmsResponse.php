<?php

namespace HMsoft\Cms\Facades;

use Illuminate\Support\Facades\Facade;

/**
 * @see \HMsoft\Cms\Support\CmsResponses
 * @method static JsonResponse success(string $message = "", array $data = [], int $code = 200, array $with = [], mixed $pagination = null)
 * @method static JsonResponse error(string $message = "", int $state = 500, array $errors = [])
 * @method static JsonResponse format(string $message, array $data = [], array $errors = [], int $state = 200, bool $success = true, array $with = [], mixed $pagination = null)
 */
class CmsResponse extends Facade
{
    protected static function getFacadeAccessor()
    {
        return \HMsoft\Cms\Support\CmsResponse::class;
    }
}
