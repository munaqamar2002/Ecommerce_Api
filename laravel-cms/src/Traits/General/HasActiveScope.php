<?php

namespace HMsoft\Cms\Traits\General;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Cache;
use HMsoft\Cms\Contracts\Activable;

trait HasActiveScope
{
    /**
     * @var callable|null
     */
    public static $applyScopeCondition = null;


    protected static function bootHasActiveScope()
    {
        static::addGlobalScope('active_scope', function (Builder $builder) {
            $model = $builder->getModel();

            if ($model instanceof Activable) {

                if ($model->shouldApplyActiveScope()) {

                    $table = $model->getTable();
                    $column = $model->getActiveColumnName();

                    $cacheKey = "schema_has_column_{$table}_{$column}";
                    $hasColumn = Cache::remember($cacheKey, 86400, function () use ($table, $column) {
                        return Schema::hasColumn($table, $column);
                    });

                    if ($hasColumn) {
                        $from = $builder->getQuery()->from;
                        $tableAlias = is_string($from) && stripos($from, ' as ') !== false
                            ? trim(str_ireplace(' as ', '', stristr($from, ' as ')))
                            : (is_string($from) ? $from : $table);

                        $builder->whereRaw("`{$tableAlias}`.`{$column}` = 1");
                    }
                }
            }
        });
    }


    public function getActiveColumnName(): string
    {
        return 'is_active';
    }


    public function shouldApplyActiveScope(): bool
    {
        if (is_callable(self::$applyScopeCondition)) {
            return call_user_func(self::$applyScopeCondition);
        }

        return true;
    }

    public function scopeActive(Builder $query)
    {
        if ($this instanceof Activable) {
            return $query->where($this->getTable() . '.' . $this->getActiveColumnName(), true);
        }
        return $query;
    }

    public function scopeInactive(Builder $query)
    {
        if ($this instanceof Activable) {
            return $query->where($this->getTable() . '.' . $this->getActiveColumnName(), false);
        }
        return $query;
    }
}
