<?php

namespace HMsoft\Cms\Facades;

use Illuminate\Support\Facades\Facade;

/**
 * @see \HMsoft\Cms\Support\CmsModels
 * @method static array getFillable(Model $model)
 * @method static array getColumns(Model $model): array
 * @method static bool hasColumn(Model $model, string $column): bool
 * @method static array getFillableColumns(Model $model): array
 */
class CmsModel extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        // Bind the Facade to the class or Binding Key in the Container
        return \HMsoft\Cms\Support\CmsModel::class;
    }
}
