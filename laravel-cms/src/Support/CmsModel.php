<?php

namespace HMsoft\Cms\Support;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class CmsModel
{
    public function getFillable(Model $model): array
    {
        return $model->getFillable();
    }

    public function getColumns(Model $model): array
    {
        return Schema::getColumnListing($model->getTable());
    }

    public function hasColumn(Model $model, string $column): bool
    {
        return Schema::hasColumn($model->getTable(), $column);
    }

    public function getFillableColumns(Model $model): array
    {
        return collect($this->getColumns($model))->filter(function ($column) use ($model) {
        return $model->isFillable($column);
        })->toArray();
    }
}