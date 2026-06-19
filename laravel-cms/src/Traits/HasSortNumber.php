<?php

namespace HMsoft\Cms\Traits;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

trait HasSortNumber
{
    /**
     */
    public static function bootHasSortNumber()
    {
        static::creating(function (Model $model) {
            $column = $model->getSortNumberColumnName();
            if ($column === null) {
                return;
            }
            // check if column is exists in the model
            if ($column === null || !Schema::hasColumn($model->getTable(), $column)) {
                return;
            }
            if ($model->{$column} === null || $model->{$column} === 0) {
                $model->{$column} = $model->calculateNextSortNumber($column);
            }
        });
    }

    /**
     */
    public function getSortNumberColumnName(): string
    {
        return property_exists($this, 'sortNumberColumn') ? $this->sortNumberColumn : 'sort_number';
    }

    /**
     */
    protected function calculateNextSortNumber(string $column): int
    {
        return (int) static::query()->max($column) + 1;
    }
}
