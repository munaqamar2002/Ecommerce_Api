<?php

namespace HMsoft\Cms\Services\Filters;

use HMsoft\Cms\Data\ColumnFilterData;
use HMsoft\Cms\Data\ColumnSortData;
use HMsoft\Cms\Data\DynamicFilterData;
use HMsoft\Cms\Enums\FilterFnsEnum;
use HMsoft\Cms\Enums\PaginationFormateEnum;
use HMsoft\Cms\Interfaces\AutoFilterable;
use Exception;
use HMsoft\Cms\Models\Shared\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class AutoFilterAndSortService
{
    private JoinManager $joinManager;

    public function __construct(
        public string|Model $model
    ) {
        if (is_string($this->model)) {
            if (!class_exists($this->model)) {
                throw new \Exception("Class {$this->model} does not exist.");
            }

            $modelInstance = new $this->model();
            if (!$modelInstance instanceof Model) {
                throw new \Exception("Class {$this->model} must be an instance of Illuminate\Database\Eloquent\Model.");
            }

            $this->model = $modelInstance;
        } elseif (!$this->model instanceof Model) {
            throw new \Exception("Model must be an instance of Illuminate\Database\Eloquent\Model or a class name.");
        }
    }

    public function initializeDynamicFilterData(
        ?DynamicFilterData $dynamicFilterData = null,
        ?Request $request = null,
        $page = null,
        $perPage = null,
        $paginationFormate = null,
        $filters = null,
        $sorting = null,
        $globalFilter = null,
        $advanceFilter = null,
        $globaleFilterExtraOperation = null,
        $extraOperation = null,
        $beforeOperation = null,
        array $filterKeyMap = [],
        array $sortKeyMap = [],
        $columns = null,
        $count_only = null
    ): DynamicFilterData {
        if ($dynamicFilterData) {
            return $dynamicFilterData;
        }

        $request = $request ?? request();

        $finalPage = $page ?? $request->input('page');
        $finalPerPage = $perPage ?? $request->input('perPage', $request->input('per_page', $request->input('limit')));
        $finalCountOnly = $count_only !== null ? (bool) $count_only : (bool) $request->input('count_only', false);

        $finalPaginationFormate = is_null($paginationFormate)
            ? PaginationFormateEnum::from($request->input('paginationFormate', PaginationFormateEnum::separated->value))
            : $paginationFormate;

        if (is_null($finalPage) || is_null($finalPerPage) || $finalPerPage === 'all' || $request->header('pdt') === '0' || $finalCountOnly) {
            $finalPaginationFormate = PaginationFormateEnum::none;
            $finalPage = 'all';
            $finalPerPage = 'all';
        }

        $finalFilters = $filters ?? self::getFiltersValuesFromRequest($request);
        $finalSorting = $sorting ?? self::getSortingValuesFromRequest($request);
        $finalAdvanceFilter = $advanceFilter ?? self::getAdvanceFilterFromRequest($request);
        $finalGlobalFilter = $globalFilter ?? $request->input('globalFilter');


        if ($finalFilters->isEmpty() && $this->model instanceof AutoFilterable) {
            $finalFilters = collect();
            foreach ($this->model->cmsDefaultFilters() as $fId => $fVal) {
                // دعم الصيغة المختصرة ['id' => column, filterFn => FilterFnsEnum, value => value]
                if (!is_numeric($fId)) {
                    $finalFilters->push(new ColumnFilterData($fId, $fVal->value, FilterFnsEnum::from($fVal->filterFn)));
                }
            }
        }
        if ($finalSorting->isEmpty() && $this->model instanceof AutoFilterable) {
            $finalSorting = collect();
            foreach ($this->model->cmsDefaultSorts() as $s) {
                if (isset($s->id)) {
                    $finalSorting->push(new ColumnSortData($s->id, $s->desc ?? false));
                }
            }
        }


        $finalColumns = $columns ?? $request->input('fields');

        if (!empty($filterKeyMap)) {
            $finalFilters = $finalFilters->map(function ($filter) use ($filterKeyMap) {
                if (isset($filterKeyMap[$filter->id])) {
                    $filter->id = $filterKeyMap[$filter->id];
                }
                return $filter;
            });
        }

        if (!empty($sortKeyMap)) {
            $finalSorting = $finalSorting->map(function ($sort) use ($sortKeyMap) {
                if (isset($sortKeyMap[$sort->id])) {
                    $sort->id = $sortKeyMap[$sort->id];
                }
                return $sort;
            });
        }

        return new DynamicFilterData(
            page: $finalPage,
            perPage: $finalPerPage,
            paginationFormate: $finalPaginationFormate,
            filters: $finalFilters,
            advanceFilter: $finalAdvanceFilter,
            sorting: $finalSorting,
            globalFilter: $finalGlobalFilter,
            globaleFilterExtraOperation: $globaleFilterExtraOperation,
            extraOperation: $extraOperation,
            beforeOperation: $beforeOperation,
            columns: $finalColumns,
            count_only: $finalCountOnly
        );
    }

    public function buildQuery(?DynamicFilterData $dynamicFilterData = null, bool $applySorting = true): Builder
    {
        if (!($this->model instanceof AutoFilterable)) {
            throw new \Exception('Model ' . get_class($this->model) . ' must implement the AutoFilterable interface.');
        }

        if (!$dynamicFilterData) {
            $dynamicFilterData = $this->initializeDynamicFilterData();
        }

        $query = $this->model->query();
        $tableName = $this->model->getTable();
        $mainTableAlias = $tableName;
        $query->from($tableName, $mainTableAlias);

        $this->joinManager = new JoinManager($query, $mainTableAlias);

        // [تعديل] استخدام المحرك الجراحي المطور
        if (!$dynamicFilterData->count_only) {
            $this->buildSurgicalSelectAndEagerLoad($query, $dynamicFilterData->columns);
        }

        $extraOperation = $dynamicFilterData->extraOperation;
        $globaleFilterExtraOperation = $dynamicFilterData->globaleFilterExtraOperation;
        $beforeOperation = $dynamicFilterData->beforeOperation;

        $allowedFilters = $this->model->defineFilterableAttributes();
        $allowedSorts = $this->model->defineSortableAttributes();

        $fieldMap = $this->model->defineFieldSelectionMap();

        $dynamicFilterData->filters = collect($dynamicFilterData->filters)
            ->filter(function (ColumnFilterData $filter) use ($allowedFilters, $fieldMap) {
                $mappedId = $fieldMap[$filter->id] ?? $filter->id;
                return in_array($filter->id, $allowedFilters) || in_array($mappedId, $allowedFilters);
            })
            ->values();

        $dynamicFilterData->sorting = collect($dynamicFilterData->sorting)
            ->filter(function (ColumnSortData $sort) use ($allowedSorts, $fieldMap) {
                $mappedId = $fieldMap[$sort->id] ?? $sort->id;
                return in_array($sort->id, $allowedSorts) || in_array($mappedId, $allowedSorts);
            })
            ->values();

        $pFilterKeys = collect($dynamicFilterData->filters)->groupBy('id');
        $sortingKeys = collect($dynamicFilterData->sorting)->groupBy('id');
        if (isset($beforeOperation)) {
            $beforeOperation(
                $query,
                ['filterKeys' => $pFilterKeys, 'sortingKeys' => $sortingKeys, 'mainTableAlias' => $mainTableAlias]
            );
        }

        if (!empty($dynamicFilterData->advanceFilter)) {
            $attributeIds = self::extractAttributeIdsFromGroup($dynamicFilterData->advanceFilter);
            $attributes = !empty($attributeIds)
                ? Attribute::whereIn('id', $attributeIds)->get()->keyBy('id')
                : collect();

            $query->where(function (Builder $builder) use ($dynamicFilterData, $allowedFilters, $attributes) {
                self::applyAdvancedFilterGroup($builder, $dynamicFilterData->advanceFilter, $allowedFilters, $attributes);
            });
        }

        if ($dynamicFilterData->filters->isNotEmpty()) {
            $customAttributeFilters = collect($dynamicFilterData->filters)->filter(
                fn($filter) => CustomAttributeFilter::isCustomAttribute($filter)
            );
            $attributeIds = $customAttributeFilters->map(
                fn($filter) => (int) str_replace(CustomAttributeFilter::ATTRIBUTE_PREFIX, '', $filter->id)
            )->unique()->toArray();
            $attributes = !empty($attributeIds)
                ? Attribute::whereIn('id', $attributeIds)->get()->keyBy('id')
                : collect();

            foreach ($dynamicFilterData->filters as $filter) {
                if (CustomAttributeFilter::isCustomAttribute($filter)) {
                    $attributeId = (int) str_replace(CustomAttributeFilter::ATTRIBUTE_PREFIX, '', $filter->id);
                    $attribute = $attributes->get($attributeId);
                    if ($attribute) {
                        CustomAttributeFilter::apply($query, $attribute, $filter, $this->model);
                    }
                } else {
                    if (isset($pFilterKeys[$filter->id])) {
                        self::handelFilterOne($query, collect($pFilterKeys[$filter->id])->toArray(), $filter->id);
                    }
                }
            }
        }

        if (isset($dynamicFilterData->globalFilter) && !empty($dynamicFilterData->globalFilter)) {
            $this->applyGlobalFilter($query, $dynamicFilterData->globalFilter);
        }

        if (isset($extraOperation)) {
            $extraOperation(
                $query,
                [
                    'filterKeys' => $pFilterKeys,
                    'sortingKeys' => $sortingKeys,
                    'globalFilter' => $dynamicFilterData->globalFilter,
                    'mainTableAlias'    => $mainTableAlias
                ]
            );
        }

        if ($applySorting && !$dynamicFilterData->count_only) {
            self::handelSorting($query, $sortingKeys, $this->joinManager);
        }

        info($query->toRawSql());

        return $query;
    }

    private function buildSurgicalSelectAndEagerLoad(Builder $query, ?string $fields): void
    {
        $mainAlias = $this->joinManager->getMainTableAlias();
        $primaryKey = $this->model->getKeyName();

        if (empty($fields)) {
            $query->select("{$mainAlias}.*");
            return;
        }

        $requestedFields = array_filter(explode(',', $fields));
        $map = method_exists($this->model, 'defineFieldSelectionMap') ? $this->model->defineFieldSelectionMap() : [];
        $allowedRelations = method_exists($this->model, 'defineRelationships') ? $this->model->defineRelationships() : [];

        // جلب الأعمدة الحقيقية من قاعدة البيانات
        $physicalColumns = method_exists($this->model, 'getCachedTableColumns')
            ? $this->model->getCachedTableColumns($this->model->getTable())
            : [];

        // جلب المسارات النهائية
        $terminalPaths = method_exists($this->model, 'getTerminalPaths')
            ? $this->model->getTerminalPaths()
            : ['translations'];

        $selectColumns = ["{$mainAlias}.{$primaryKey}"];
        $relationsToLoad = [];

        foreach ($requestedFields as $field) {
            $trimmed = trim($field);
            $rootKey = str_contains($trimmed, '.') ? explode('.', $trimmed)[0] : $trimmed;

            // dd($requestedFields);
            $isVirtual = !in_array($rootKey, $physicalColumns);
            $dbPath = self::resolveAliasPath($trimmed, $map);

            // التحقق من المسارات النهائية (Terminal Paths)
            $isTerminal = false;
            foreach ($terminalPaths as $terminal) {
                if (str_starts_with($dbPath, $terminal . '.') || str_contains($dbPath, '.' . $terminal . '.')) {
                    $terminalPos = strpos($dbPath, $terminal) + strlen($terminal);
                    $validRelationPath = substr($dbPath, 0, $terminalPos);

                    $rootRelation = explode('.', $validRelationPath)[0];

                    if (isset($allowedRelations[$rootRelation])) {
                        $relationsToLoad[] = $validRelationPath;
                    }

                    $isTerminal = true;
                    break;
                }
            }

            if ($isTerminal) {
                // 💡 الحل السحري الأول: إذا كان المسار نهائياً ولكنه عمود حقيقي (مثل JSON أو Media)، أضفه للـ SELECT!
                if (!$isVirtual) {
                    $selectColumns[] = "{$mainAlias}.{$rootKey}";
                }
                continue;
            }
            if (str_contains($dbPath, '.')) {
                $relationPath = Str::beforeLast($dbPath, '.');
                $rootRelation = explode('.', $relationPath)[0];

                if (isset($allowedRelations[$rootRelation])) {
                    $relationsToLoad[] = $relationPath;
                    $this->injectRelationForeignKeys($relationPath, $selectColumns, $mainAlias);

                    if (!$isVirtual && !str_ends_with($dbPath, '.*')) {
                        $columnName = Str::afterLast($dbPath, '.');
                        try {
                            $tableAlias = $this->joinManager->ensureJoin($relationPath);
                            $resultAlias = str_replace('.', '_', $trimmed);
                            $selectColumns[] = "{$tableAlias}.{$columnName} as {$resultAlias}";
                        } catch (\Exception $e) {
                        }
                    }
                } else {
                    // 💡 الحل السحري الثاني: إذا كان المسار يحتوي على نقطة ولكنه ليس علاقة (مثل image.url)
                    // نقوم بجلب الجذر الحقيقي (image) من قاعدة البيانات ونترك الـ Resource يغوص داخله
                    if (!$isVirtual) {
                        $selectColumns[] = "{$mainAlias}.{$rootKey}";
                    }
                }
            } else {
                if (isset($allowedRelations[$dbPath])) {

                    // 💡 السحر هنا: حقن مفتاح العلاقة (Foreign Key) إجبارياً في الـ SELECT 
                    // لكي لا تفشل علاقات BelongsTo أو MorphTo في Laravel
                    $this->injectRelationForeignKeys($dbPath, $selectColumns, $mainAlias);

                    // إذا كانت العلاقة معرفة كمصفوفة في المودل (لتحميل علاقات فرعية معها)
                    if (is_array($allowedRelations[$dbPath])) {
                        foreach ($allowedRelations[$dbPath] as $autoRelation) {
                            $relationsToLoad[] = $autoRelation;
                        }
                    } else {
                        // إذا كانت علاقة عادية (نص)
                        $relationsToLoad[] = $allowedRelations[$dbPath];
                    }
                } elseif (!$isVirtual) {
                    // إضافة للـ SELECT العادي فقط إذا كان عموداً حقيقياً وليس علاقة
                    $selectColumns[] = "{$mainAlias}.{$dbPath}";
                }
            }
        }

        if (!empty($relationsToLoad)) {
            $query->with(array_unique($relationsToLoad));
        }

        $query->select(array_unique($selectColumns));
    }

    public static function resolveAliasPath(string $field, array $map): string
    {
        if (isset($map[$field])) return $map[$field];

        // إذا كان المسار متداخل مثل categories.title
        if (str_contains($field, '.')) {
            $parts = explode('.', $field);
            $root = $parts[0];

            // نتحقق هل الجزء الأول موجود في الخريطة؟
            if (isset($map[$root])) {
                $mappedRoot = str_replace('.*', '', $map[$root]);
                array_shift($parts);
                return $mappedRoot . '.' . implode('.', $parts);
            }
        }
        return $field;
    }
    /**
     * استخراج مفاتيح الربط آلياً باستخدام الـ Alias الصحيح.
     */
    /**
     * استخراج مفاتيح الربط آلياً باستخدام الـ Alias الصحيح.
     */
    private function injectRelationForeignKeys(string $relationPath, array &$selectColumns, string $mainTableAlias): void
    {
        $segments = explode('.', $relationPath);
        $rootRelation = $segments[0];

        if (method_exists($this->model, $rootRelation)) {
            $relationInstance = $this->model->{$rootRelation}();
            if ($relationInstance instanceof \Illuminate\Database\Eloquent\Relations\MorphTo) {
                $selectColumns[] = $mainTableAlias . '.' . $relationInstance->getForeignKeyName();
                $selectColumns[] = $mainTableAlias . '.' . $relationInstance->getMorphType();
            } elseif ($relationInstance instanceof \Illuminate\Database\Eloquent\Relations\BelongsTo) {
                $selectColumns[] = $mainTableAlias . '.' . $relationInstance->getForeignKeyName();
            } elseif (method_exists($relationInstance, 'getLocalKeyName')) {
                $selectColumns[] = $mainTableAlias . '.' . $relationInstance->getLocalKeyName();
            }
        }
    }


    private function applyGlobalFilter(Builder $query, string $globalFilterValue): void
    {
        $mainTableAlias = $this->joinManager->getMainTableAlias();
        $fullTextColumns = method_exists($this->model, 'defineFullTextSearchableAttributes') ? $this->model->defineFullTextSearchableAttributes() : [];
        $matchValue = trim($globalFilterValue) . '*';
        $likeValue  = '%' . trim($globalFilterValue) . '%';

        $query->where(function (Builder $builder) use ($matchValue, $likeValue, $mainTableAlias, $fullTextColumns) {
            $baseAttributes = $this->model->defineGlobalSearchBaseAttributes();
            foreach ($baseAttributes as $col) {
                if (in_array($col, $fullTextColumns)) {
                    $builder->orWhereRaw("MATCH({$mainTableAlias}.{$col}) AGAINST(? IN BOOLEAN MODE)", [$matchValue]);
                } else {
                    $builder->orWhere($mainTableAlias . '.' . $col, 'LIKE', $likeValue);
                }
            }

            if (method_exists($this->model, 'defineGlobalSearchRelatedAttributes')) {
                $relatedSearchAttrs = $this->model->defineGlobalSearchRelatedAttributes();
                foreach ($relatedSearchAttrs as $relationPath => $columns) {
                    $builder->orWhereHas($relationPath, function ($q) use ($columns, $matchValue, $likeValue, $fullTextColumns, $relationPath) {
                        $q->where(function ($subQ) use ($columns, $matchValue, $likeValue, $relationPath, $fullTextColumns) {
                            foreach ($columns as $column) {
                                $configKey = $relationPath . '.' . $column;
                                if (in_array($configKey, $fullTextColumns)) {
                                    $subQ->orWhereRaw("MATCH({$column}) AGAINST(? IN BOOLEAN MODE)", [$matchValue]);
                                } else {
                                    $subQ->orWhere($column, 'LIKE', $likeValue);
                                }
                            }
                        });
                    });
                }
            }
        });
    }

    public function dynamicFilter(DynamicFilterData $dynamicFilterData): array
    {
        $query = $this->buildQuery($dynamicFilterData);
        $sortingKeys = collect($dynamicFilterData->sorting)->groupBy('id');

        if ($dynamicFilterData->count_only) {
            $countQuery = clone $query;
            $countQuery->getQuery()->orders = null;
            $countQuery->getQuery()->columns = null;
            $countQuery->select(DB::raw('1'));
            $totalRecords = DB::connection($this->model->getConnectionName())->table(DB::raw("({$countQuery->toSql()}) as sub"))->mergeBindings($countQuery->getQuery())->count();
            return ['data' => $totalRecords, 'pagination' => null];
        }

        if (in_array($dynamicFilterData->paginationFormate, [PaginationFormateEnum::normal_simple, PaginationFormateEnum::separated_simple])) {
            self::handelSorting($query, $sortingKeys, $this->joinManager);
            return $this->handelResultFormate($dynamicFilterData->paginationFormate, $dynamicFilterData->page, $dynamicFilterData->perPage, $query);
        }

        $countQuery = clone $query;
        $countQuery->getQuery()->orders = null;
        $countQuery->getQuery()->columns = null;
        $countQuery->select(DB::raw('1'));
        $totalRecords = DB::connection($this->model->getConnectionName())->table(DB::raw("({$countQuery->toSql()}) as sub"))->mergeBindings($countQuery->getQuery())->count();

        self::handelSorting($query, $sortingKeys, $this->joinManager);
        $paginationData = $this->handelPageAndPerPage($dynamicFilterData->page, $dynamicFilterData->perPage, $totalRecords);
        return $this->handelResultFormate($dynamicFilterData->paginationFormate, $paginationData['page'], $paginationData['perPage'], $query);
    }

    private static function applyAdvancedFilterGroup(Builder $query, object $filterGroup, array $allowedFilters, \Illuminate\Support\Collection $attributes): void
    {
        $condition = strtoupper($filterGroup->condition ?? 'AND') === 'OR' ? 'orWhere' : 'where';
        foreach ($filterGroup->rules ?? [] as $rule) {
            if (isset($rule->condition)) {
                $query->{$condition}(function (Builder $subQuery) use ($rule, $allowedFilters, $attributes) {
                    self::applyAdvancedFilterGroup($subQuery, $rule, $allowedFilters, $attributes);
                });
            } elseif (isset($rule->id)) {
                if (!in_array($rule->id, $allowedFilters)) continue;
                $filterData = new ColumnFilterData(id: $rule->id, value: $rule->value, filterFns: FilterFnsEnum::from($rule->filterFns));
                if (CustomAttributeFilter::isCustomAttribute($filterData)) {
                    $attributeId = (int) str_replace(CustomAttributeFilter::ATTRIBUTE_PREFIX, '', $filterData->id);
                    $attribute = $attributes->get($attributeId);
                    if ($attribute) {
                        $query->{$condition}(function (Builder $subQuery) use ($attribute, $filterData, $query) {
                            CustomAttributeFilter::apply($subQuery, $attribute, $filterData, $query->getModel());
                        });
                    }
                } else {
                    $query->{$condition}(function ($q) use ($rule, $filterData) {
                        self::handelFilterOne($q, [$filterData], $rule->id);
                    });
                }
            }
        }
    }

    public static function handelPageAndPerPage($page, $perPage, $totalCount)
    {
        $result['page'] = $page;
        $result['perPage'] = $perPage;
        if ($perPage == 'all' || $page == 'all') {
            $result['perPage'] = $totalCount > 0 ? $totalCount : 1;
            $result['page'] = 1;
        }
        return $result;
    }

    public static function handelFilter(&$query, $filterKeys, $columnPrefix = null)
    {
        $filterKeys->map(function ($filterValueObject, $columnId) use (&$query) {
            self::handelFilterOne($query, $filterValueObject, $columnId);
        });
    }

    public static function handelFilterOne(Builder $query, array $filterObjects, string $columnId, ?Model $model = null): void
    {
        $model = $model ?? $query->getModel();
        $allowedRelations = [];

        if ($model instanceof AutoFilterable) {
            $map = $model->defineFieldSelectionMap();
            // 💡 1. استخدام الدالة الثابتة لفك الأسماء المستعارة (Aliases) حتى في الفلترة!
            $columnId = self::resolveAliasPath($columnId, $map);
            $allowedRelations = method_exists($model, 'defineRelationships') ? $model->defineRelationships() : [];
        }

        foreach ($filterObjects as $filterData) {
            $value = is_array($filterData) ? $filterData['value'] : $filterData->value;
            $filterFns = is_array($filterData) ? $filterData['filterFns'] : $filterData->filterFns;
            $filterFnsEnum = is_string($filterFns) ? FilterFnsEnum::from($filterFns) : $filterFns;

            $tempFilter = new ColumnFilterData(id: $columnId, value: $value, filterFns: $filterFnsEnum);

            // معالجة السمات المخصصة (Custom Attributes)
            if (CustomAttributeFilter::isCustomAttribute($tempFilter)) {
                $attributeId = (int) str_replace(CustomAttributeFilter::ATTRIBUTE_PREFIX, '', $columnId);
                $attribute = Attribute::find($attributeId);
                if ($attribute) {
                    CustomAttributeFilter::apply($query, $attribute, $tempFilter, $model);
                    return;
                }
            }

            if (str_contains($columnId, '.')) {
                $relationPath = Str::beforeLast($columnId, '.');
                $targetColumn = Str::afterLast($columnId, '.');
                $rootRelation = explode('.', $relationPath)[0];

                // 💡 2. الذكاء المطلق: هل هو علاقة أم حقل متداخل (JSON)؟
                if (isset($allowedRelations[$rootRelation])) {
                    // إذا كان مسار علاقة حقيقية، نستخدم whereHas المدمجة في Laravel
                    $query->whereHas($relationPath, function (Builder $q) use ($targetColumn, $value, $filterFnsEnum) {
                        self::handelFilterOne($q, [new ColumnFilterData(id: $targetColumn, value: $value, filterFns: $filterFnsEnum)], $targetColumn);
                    });
                } else {
                    // حقل متداخل من نوع JSON (مثل settings.theme.color)
                    $jsonColumnId = str_replace('.', '->', $columnId);
                    $simpleFilter = new ColumnFilterData(id: $jsonColumnId, value: $value, filterFns: $filterFnsEnum);
                    $simpleFilter->buildQueryWhereStatment($query, $simpleFilter, null, true);
                }
            } else {
                // 💡 3. الكود المصحح: تراجعنا عن إضافة اسم الجدول يدوياً
                // لأن ColumnFilterData تضيفه تلقائياً بفضل تمرير القيمة true في الدالة أدناه
                $simpleFilter = new ColumnFilterData(id: $columnId, value: $value, filterFns: $filterFnsEnum);
                $simpleFilter->buildQueryWhereStatment($query, $simpleFilter, null, true);
            }
        }
    }

    public static function handelSorting(Builder $query, $sortedColumns, JoinManager $joinManager): void
    {
        $attributeIdsToFetch = [];
        foreach ($sortedColumns as $columnCollection) {
            $columnId = $columnCollection[0]->id;
            if (str_starts_with($columnId, CustomAttributeFilter::ATTRIBUTE_PREFIX)) $attributeIdsToFetch[] = (int) str_replace(CustomAttributeFilter::ATTRIBUTE_PREFIX, '', $columnId);
        }

        $attributes = !empty($attributeIdsToFetch) ? resolve(\HMsoft\Cms\Models\Shared\Attribute::class)->whereIn('id', $attributeIdsToFetch)->get()->keyBy('id') : collect();
        $model = $query->getModel();
        $avTable = resolve(\HMsoft\Cms\Models\Shared\AttributeValue::class)->getTable();
        $mainTableAlias = $joinManager->getMainTableAlias();
        $mainKey = $model->getKeyName();
        $mainMorphClass = $model->getMorphClass();

        foreach ($sortedColumns as $columnCollection) {
            $sortingValue = $columnCollection[0];
            $columnId = $sortingValue->id;
            $sortDirection = $sortingValue->desc ? 'desc' : 'asc';
            if ($model instanceof \HMsoft\Cms\Interfaces\AutoFilterable) {
                $map = $model->defineFieldSelectionMap();
                if (isset($map[$columnId])) $columnId = $map[$columnId];
            }

            if (str_starts_with($columnId, CustomAttributeFilter::ATTRIBUTE_PREFIX)) {
                try {
                    $attributeId = (int) str_replace(CustomAttributeFilter::ATTRIBUTE_PREFIX, '', $columnId);
                    $attribute = $attributes->get($attributeId);
                    $sortAlias = "sort_av_{$attributeId}";
                    $sortColumnAlias = "sort_col_{$attributeId}";
                    $query->leftJoin("{$avTable} as {$sortAlias}", function ($join) use ($sortAlias, $mainTableAlias, $mainKey, $mainMorphClass, $attributeId) {
                        $join->on("{$sortAlias}.owner_id", '=', "{$mainTableAlias}.{$mainKey}")->where("{$sortAlias}.owner_type", $mainMorphClass)->where("{$sortAlias}.attribute_id", $attributeId);
                    });
                    $valueColumn = "MAX({$sortAlias}.value)";
                    if ($attribute && in_array($attribute->type, ['number', 'year'])) $valueColumn = "MAX(CAST({$sortAlias}.value AS SIGNED))";
                    elseif ($attribute && in_array($attribute->type, ['date', 'datetime'])) $valueColumn = "MAX(CAST({$sortAlias}.value AS DATETIME))";
                    $query->addSelect(DB::raw("{$valueColumn} as {$sortColumnAlias}"));
                    $sortExpression = $sortColumnAlias;
                } catch (\Exception $e) {
                    continue;
                }
            } else {
                $sortExpression = self::resolveAndJoinForSort($columnId, $joinManager, $model);
            }

            if (!empty($sortExpression)) $query->orderByRaw("{$sortExpression} IS NULL ASC, {$sortExpression} {$sortDirection}");
        }
    }

    public static function handelResultFormate(PaginationFormateEnum $paginationFormate, $page, $perPage, &$query): array
    {
        switch ($paginationFormate) {
            case PaginationFormateEnum::normal:
                return ['data' => $query->paginate(perPage: (int)$perPage, page: (int)$page), 'pagination' => null];
            case PaginationFormateEnum::separated:
                return self::separatedPaginate($query->paginate(perPage: (int)$perPage, page: (int)$page));
            case PaginationFormateEnum::normal_simple:
                return ['data' => $query->simplePaginate(perPage: (int)$perPage, page: (int)$page), 'pagination' => null];
            case PaginationFormateEnum::separated_simple:
                return self::separatedSimplePaginate($query->simplePaginate(perPage: (int)$perPage, page: (int)$page));
            case PaginationFormateEnum::none:
            default:
                return ['data' => $query->get(), 'pagination' => null];
        }
    }

    public static function separatedPaginate($paginate)
    {
        $data = $paginate->getCollection();
        $result = collect($paginate)->toArray();
        unset($result['data']);
        return ['data' => $data, 'pagination' => $result];
    }

    public static function separatedSimplePaginate($paginate)
    {
        $data = $paginate->items();
        $result = $paginate->toArray();
        unset($result['data']);
        return ['data' => $data, 'pagination' => $result];
    }

    public function count(): int
    {
        return $this->model->query()->select([$this->model->getKeyName()])->count();
    }

    public static function getFiltersValuesFromRequest($request): Collection
    {
        $filters = collect([]);
        $encodedFilters = $request->input('filters');
        if (empty($encodedFilters)) return $filters;
        $decodedFilters = self::smartDecode($encodedFilters, 'Filters');
        if ($decodedFilters === null) return $filters;
        foreach ($decodedFilters as $filter) {
            if (is_array($filter) && isset($filter['id'], $filter['value'], $filter['filterFns'])) {
                $filterFnEnum = FilterFnsEnum::tryFrom($filter['filterFns']);
                if ($filterFnEnum) $filters->push(new ColumnFilterData(id: $filter['id'], value: $filter['value'], filterFns: $filterFnEnum));
            }
        }
        return $filters;
    }

    public static function getSortingValuesFromRequest($request): Collection
    {
        $sorting = collect([]);
        $encodedSorting = $request->input('sorting');
        if (empty($encodedSorting)) return $sorting;
        $decodedSorting = self::smartDecode($encodedSorting, 'Sorting');
        if ($decodedSorting === null) return $sorting;
        foreach ($decodedSorting as $sort) {
            if (is_array($sort) && isset($sort['id'], $sort['desc'])) $sorting->push(new ColumnSortData(id: $sort['id'], desc: (bool)$sort['desc']));
        }
        return $sorting;
    }

    public static function getAdvanceFilterFromRequest($request): ?object
    {
        $encodedAdvanceFilter = $request->input('advanceFilter');
        if (empty($encodedAdvanceFilter)) return null;
        $advanceFilter = self::smartDecode($encodedAdvanceFilter, 'AdvanceFilter');
        if ($advanceFilter === null) return null;
        return json_decode(json_encode($advanceFilter), false);
    }

    private static function smartDecode(string $encodedData, string $paramName = 'data'): ?array
    {
        $b64Standard = str_replace(['-', '_'], ['+', '/'], $encodedData);
        $step1 = base64_decode($b64Standard, true);
        if ($step1 === false) return null;
        $jsonAttempt = json_decode($step1, true);
        if (json_last_error() === JSON_ERROR_NONE && is_array($jsonAttempt)) return $jsonAttempt;
        $inflateAttempt = @gzinflate($step1);
        if ($inflateAttempt !== false) {
            $jsonAttempt = json_decode($inflateAttempt, true);
            if (json_last_error() === JSON_ERROR_NONE && is_array($jsonAttempt)) return $jsonAttempt;
        }
        $gzipAttempt = @gzdecode($step1);
        if ($gzipAttempt !== false) {
            $jsonAttempt = json_decode($gzipAttempt, true);
            if (json_last_error() === JSON_ERROR_NONE && is_array($jsonAttempt)) return $jsonAttempt;
        }
        return null;
    }

    public static function dynamicSearchFromRequest(
        $model,
        $page = null,
        $perPage = null,
        $paginationFormate = null,
        $filters = null,
        $sorting = null,
        $globalFilter = null,
        $advanceFilter = null,
        $globaleFilterExtraOperation = null,
        $extraOperation = null,
        $beforeOperation = null,
        array $filterKeyMap = [],
        array $sortKeyMap = [],
        $columns = null,
        $count_only = null,
        int $cacheDuration = 0
    ) {
        $request = request();
        $modelInstance = is_string($model) ? new $model : $model;
        $service = new AutoFilterAndSortService($model);
        $dynamicFilterData = $service->initializeDynamicFilterData(request: $request, page: $page, perPage: $perPage, paginationFormate: $paginationFormate, filters: $filters, sorting: $sorting, globalFilter: $globalFilter, advanceFilter: $advanceFilter, globaleFilterExtraOperation: $globaleFilterExtraOperation, extraOperation: $extraOperation, beforeOperation: $beforeOperation, filterKeyMap: $filterKeyMap, sortKeyMap: $sortKeyMap, columns: $columns, count_only: $count_only);
        $executionLogic = function () use ($service, $dynamicFilterData) {
            return $service->dynamicFilter($dynamicFilterData);
        };
        if ($cacheDuration <= 0) return $executionLogic();
        $queryDraft = $service->buildQuery($dynamicFilterData, true);
        $cacheKey = "search_results_" . $modelInstance->getTable() . "_" . md5($queryDraft->toSql() . serialize($queryDraft->getBindings()) . json_encode(['p' => $dynamicFilterData->page, 'pp' => $dynamicFilterData->perPage]));
        return \Illuminate\Support\Facades\Cache::remember($cacheKey, now()->addMinutes($cacheDuration), $executionLogic);
    }

    private static function resolveAndJoinForSort(string $columnId, JoinManager $joinManager, Model $model): ?string
    {
        if (!str_contains($columnId, '.')) return $joinManager->getMainTableAlias() . '.' . $columnId;
        $parts = explode('.', $columnId);
        $columnName = array_pop($parts);
        $relationPath = implode('.', $parts);
        if (!isset($model->defineRelationships()[$parts[0]])) return null;
        try {
            return "{$joinManager->ensureJoin($relationPath)}.{$columnName}";
        } catch (\Exception $e) {
            return null;
        }
    }

    private static function extractAttributeIdsFromGroup(object $filterGroup): array
    {
        $attributeIds = [];
        foreach ($filterGroup->rules ?? [] as $rule) {
            if (isset($rule->condition)) $attributeIds = array_merge($attributeIds, self::extractAttributeIdsFromGroup($rule));
            elseif (isset($rule->id) && str_starts_with($rule->id, CustomAttributeFilter::ATTRIBUTE_PREFIX)) $attributeIds[] = (int) str_replace(CustomAttributeFilter::ATTRIBUTE_PREFIX, '', $rule->id);
        }
        return array_unique($attributeIds);
    }
}
