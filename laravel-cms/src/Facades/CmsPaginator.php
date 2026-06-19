<?php

namespace HMsoft\Cms\Facades;

use Illuminate\Support\Facades\Facade;

/**
 * @see \HMsoft\Cms\Support\CmsPaginator
 * @method static LengthAwarePaginate paginate($items, $perPage = null, $page = null, $baseUrl = null, $options = [])
 */
class CmsPaginator extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return \HMsoft\Cms\Support\CmsPaginator::class;
    }
}
