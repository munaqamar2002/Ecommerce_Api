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

    private array $customFilterHandlers = [];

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

    public function setCustomFilterHandlers(array $handlers): self
    {
        $this->customFilterHandlers = $handlers;
        return $this;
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
                return in_array($filter->id, $allowedFilters)
                    || in_array($mappedId, $allowedFilters)
                    || isset($this->customFilterHandlers[$filter->id]);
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

                if (isset($this->customFilterHandlers[$filter->id])) {
                    $handler = $this->customFilterHandlers[$filter->id];
                    $handler($query, $filter);
                    continue;
                }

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
        $tableName = $this->model->getTable();

        // 💡 التخزين المؤقت لأعمدة الجدول الحقيقية لمنع الاستعلامات المتكررة
        static $physicalColumnsCache = [];
        if (!isset($physicalColumnsCache[$tableName])) {
            $physicalColumnsCache[$tableName] = \Illuminate\Support\Facades\Schema::getColumnListing($tableName);
        }
        $physicalColumns = $physicalColumnsCache[$tableName];

        if (empty($fields)) {
            $query->select("{$mainAlias}.*");
            return;
        }

        $requestedFields = array_filter(explode(',', $fields));
        $map = method_exists($this->model, 'defineFieldSelectionMap') ? $this->model->defineFieldSelectionMap() : [];
        $allowedRelations = method_exists($this->model, 'defineRelationships') ? $this->model->defineRelationships() : [];

        // البدء بإضافة المفتاح الأساسي لضمان عمل العلاقات والـ Accessors
        $selectColumns = ["{$mainAlias}.{$primaryKey}"];
        $relationsToLoad = [];

        foreach ($requestedFields as $field) {
            $trimmed = trim($field); // هذا هو الـ Alias المطلوب (مثل: media, styles)
            $dbPath = self::resolveAliasPath($trimmed, $map, $this->model);

            // أولاً: فحص ما إذا كان هذا الحقل هو "حقل وهمي" يحتاج لتبعات (Dependencies)
            // نقوم بالفحص باستخدام $trimmed لأن التبعات تُعرف بأسماء الـ Aliases
            if (method_exists($this->model, 'defineVirtualFieldsDependencies')) {
                $deps = $this->model->defineVirtualFieldsDependencies();

                if (isset($deps[$trimmed])) {
                    $virtualConfig = $deps[$trimmed];

                    // دعم النمط المطور: مصفوفة تحتوي على (columns و/أو relations)
                    if (is_array($virtualConfig) && (isset($virtualConfig['relations']) || isset($virtualConfig['columns']))) {
                        if (isset($virtualConfig['relations'])) {
                            $relationsToLoad = array_merge($relationsToLoad, (array)$virtualConfig['relations']);
                        }
                        if (isset($virtualConfig['columns'])) {
                            foreach ($virtualConfig['columns'] as $col) {
                                $selectColumns[] = "{$mainAlias}.{$col}";
                            }
                        }
                    } else {
                        // النمط البسيط: مصفوفة أعمدة أو علاقات مباشرة
                        foreach ((array)$virtualConfig as $depItem) {
                            if (in_array($depItem, $physicalColumns)) {
                                $selectColumns[] = "{$mainAlias}.{$depItem}";
                            } else {
                                $relationsToLoad[] = $depItem;
                            }
                        }
                    }
                }
            }

            // ثانياً: معالجة المسار (dbPath) سواء كان علاقة أو عمود حقيقي
            if (str_contains($dbPath, '.')) {
                // معالجة الحقول التي تنتمي لعلاقات (مثل translations.title)
                $relationPath = \Illuminate\Support\Str::beforeLast($dbPath, '.');
                $columnName = \Illuminate\Support\Str::afterLast($dbPath, '.');
                $rootRelation = explode('.', $relationPath)[0];

                if (isset($allowedRelations[$rootRelation])) {
                    // حقن الـ Foreign Key إجبارياً لكي لا تعود العلاقة Null
                    $this->injectRelationForeignKeys($relationPath, $selectColumns, $mainAlias);

                    $relationInstance = method_exists($this->model, \Illuminate\Support\Str::camel($rootRelation))
                        ? $this->model->{\Illuminate\Support\Str::camel($rootRelation)}()
                        : null;

                    // إذا كانت العلاقة "متعددة" نستخدم Eager Load فقط لتجنب تكرار الصفوف (Duplicate rows)
                    if ($relationInstance && (
                        $relationInstance instanceof \Illuminate\Database\Eloquent\Relations\HasMany ||
                        $relationInstance instanceof \Illuminate\Database\Eloquent\Relations\BelongsToMany ||
                        $relationInstance instanceof \Illuminate\Database\Eloquent\Relations\MorphMany
                    )) {
                        $relationsToLoad[] = $relationPath;
                    } else {
                        // العلاقات الفردية نستخدم فيها الـ Join للأداء العالي
                        try {
                            $tableAlias = $this->joinManager->ensureJoin($relationPath);
                            $selectColumns[] = "{$tableAlias}.{$columnName} as {$trimmed}";
                        } catch (\Exception $e) {
                            $relationsToLoad[] = $relationPath;
                        }
                    }
                }
            } else {
                // معالجة الحقول المباشرة (علاقة كاملة أو عمود في الجدول الرئيسي)
                if (isset($allowedRelations[$dbPath])) {
                    $this->injectRelationForeignKeys($dbPath, $selectColumns, $mainAlias);
                    $relationsToLoad[] = $dbPath;
                } elseif (in_array($dbPath, $physicalColumns)) {
                    $selectColumns[] = "{$mainAlias}.{$dbPath}";
                }
            }
        }

        // تطبيق الاختيارات النهائية مع إزالة التكرارات
        $query->select(array_unique($selectColumns));

        if (!empty($relationsToLoad)) {
            $query->with(array_unique($relationsToLoad));
        }
    }

    /**
     * تستخرج مفاتيح الربط آلياً وتضيفها للـ Select لمنع انهيار الـ Eager Loading
     */
    private function injectRelationForeignKeys(string $relationPath, array &$selectColumns, string $mainTableAlias): void
    {
        $rootRelation = explode('.', $relationPath)[0];
        $methodName = \Illuminate\Support\Str::camel($rootRelation);

        if (method_exists($this->model, $methodName)) {
            $relationInstance = $this->model->{$methodName}();
            if ($relationInstance instanceof \Illuminate\Database\Eloquent\Relations\MorphTo) {
                $selectColumns[] = $mainTableAlias . '.' . $relationInstance->getForeignKeyName();
                $selectColumns[] = $mainTableAlias . '.' . $relationInstance->getMorphType();
            } elseif ($relationInstance instanceof \Illuminate\Database\Eloquent\Relations\BelongsTo) {
                $selectColumns[] = $mainTableAlias . '.' . $relationInstance->getForeignKeyName();
            }
        }
    }

    public static function resolveAliasPath0(string $field, array $map): string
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

    public static function resolveAliasPath(string $field, array $map, ?Model $model = null): string
    {
        // 1. إذا كان الحقل موجوداً بشكل صريح في خريطة الموديل الحالي، نعطيه الأولوية
        if (isset($map[$field])) {
            return $map[$field];
        }

        // 2. إذا كان الحقل يحتوي على نقطة (مسار علاقة متداخل مثل category.title)
        if (str_contains($field, '.')) {
            $parts = explode('.', $field);
            $root = $parts[0];
            $mappedRoot = $root;

            // إذا كان الجذر له اسم مستعار في خريطة الموديل الحالي (مثل category_id => category)
            if (isset($map[$root])) {
                $mappedRoot = str_replace('.*', '', $map[$root]);
            }

            // 3. الحل الذكي: التحقق مما إذا كان الجذر يمثل علاقة في الموديل للانتقال إليه
            if ($model) {
                $relationMethod = \Illuminate\Support\Str::camel($mappedRoot);

                if (method_exists($model, $relationMethod)) {
                    try {
                        // استدعاء دالة العلاقة للحصول على الموديل المرتبط (مثل Category)
                        $relationInstance = $model->{$relationMethod}();

                        if ($relationInstance instanceof \Illuminate\Database\Eloquent\Relations\Relation) {
                            $relatedModel = $relationInstance->getRelated();

                            // إزالة الجذر وتجهيز الجزء المتبقي من المسار (مثل title)
                            array_shift($parts);
                            $remainingPath = implode('.', $parts);

                            // استدعاء الخريطة الخاصة بالموديل المرتبط
                            if (method_exists($relatedModel, 'defineFieldSelectionMap')) {
                                $relatedMap = $relatedModel->defineFieldSelectionMap();

                                // نداء عودي (Recursive) لحل المسار داخل الموديل المرتبط!
                                $resolvedRemaining = self::resolveAliasPath($remainingPath, $relatedMap, $relatedModel);

                                return $mappedRoot . '.' . $resolvedRemaining; // النتيجة: category.translation.title
                            } else {
                                return $mappedRoot . '.' . $remainingPath;
                            }
                        }
                    } catch (\Exception $e) {
                        // تجاهل الأخطاء للعودة للسلوك الافتراضي
                    }
                }
            }

            // 4. السلوك القديم كـ Fallback
            if (isset($map[$root])) {
                array_shift($parts);
                return $mappedRoot . '.' . implode('.', $parts);
            }
        }

        return $field;
    }

    private function applyGlobalFilter(Builder $query, string $globalFilterValue): void
    {
        $mainTableAlias = $this->joinManager->getMainTableAlias();
        $fullTextColumns = method_exists($this->model, 'defineFullTextSearchableAttributes') ? $this->model->defineFullTextSearchableAttributes() : [];
        $fieldMap = method_exists($this->model, 'defineFieldSelectionMap') ? $this->model->defineFieldSelectionMap() : [];

        $safeMatchValue = trim(preg_replace('/[+\-><\(\)~*\"@]+/', ' ', $globalFilterValue));

        // 💡 حماية ضد البحث الذي يحتوي على رموز فقط لمنع انهيار MySQL
        $matchValue = empty($safeMatchValue) ? '' : $safeMatchValue . '*';
        $likeValue  = '%' . trim($globalFilterValue) . '%';

        $query->where(function (Builder $builder) use ($matchValue, $likeValue, $mainTableAlias, $fullTextColumns, $fieldMap, $query) {
            $baseAttributes = $this->model->defineGlobalSearchBaseAttributes();
            foreach ($baseAttributes as $col) {
                // نستخدم MATCH فقط إذا لم تكن القيمة فارغة (بعد مسح الرموز)
                if ($matchValue !== '' && in_array($col, $fullTextColumns)) {
                    $builder->orWhereRaw("MATCH({$mainTableAlias}.{$col}) AGAINST(? IN BOOLEAN MODE)", [$matchValue]);
                } else {
                    $builder->orWhere($mainTableAlias . '.' . $col, 'LIKE', $likeValue);
                }
            }

            // 2. البحث في العلاقات
            if (method_exists($this->model, 'defineGlobalSearchRelatedAttributes')) {
                $relatedSearchAttrs = $this->model->defineGlobalSearchRelatedAttributes();

                foreach ($relatedSearchAttrs as $relationPath => $columns) {
                    $rootRelation = explode('.', $relationPath)[0];
                    if (!method_exists($this->model, \Illuminate\Support\Str::camel($rootRelation))) continue;

                    $relationInstance = $this->model->{\Illuminate\Support\Str::camel($rootRelation)}();

                    // الحالة أ: علاقات MorphTo (تحتاج معالجة خاصة)
                    if ($relationInstance instanceof \Illuminate\Database\Eloquent\Relations\MorphTo) {
                        $this->applyMorphGlobalSearch($builder, $relationPath, $rootRelation, $columns, $matchValue, $likeValue, $fullTextColumns);
                    }
                    // الحالة ب وج: جميع العلاقات الأخرى (مفردة أو متعددة)
                    // نعتمد حصراً على whereHas (EXISTS) لمنع الـ Joins العشوائية وتسطيح المخرجات
                    else {
                        $this->applyStandardWhereHas($builder, $relationPath, $columns, $matchValue, $likeValue, $fullTextColumns);
                    }
                }
            }
        });
    }

    /**
     * معالجة البحث في علاقات MorphTo (متداخلة أو مباشرة)
     */
    private function applyMorphGlobalSearch(Builder $builder, $relationPath, $rootRelation, $columns, $matchValue, $likeValue, $fullTextColumns): void
    {
        if ($relationPath === $rootRelation) {
            $builder->orWhereHasMorph($relationPath, '*', function ($q) use ($columns, $matchValue, $likeValue, $fullTextColumns, $relationPath) {
                $q->where(function ($subQ) use ($columns, $matchValue, $likeValue, $relationPath, $fullTextColumns) {
                    foreach ($columns as $column) {
                        $subQ->orWhere($column, 'LIKE', $likeValue);
                    }
                });
            });
        } else {
            $remainingPath = substr($relationPath, strlen($rootRelation) + 1);
            $builder->orWhereHasMorph($rootRelation, '*', function ($q) use ($remainingPath, $columns, $matchValue, $likeValue, $fullTextColumns, $relationPath) {
                $q->whereHas($remainingPath, function ($subQ2) use ($columns, $matchValue, $likeValue, $relationPath, $fullTextColumns) {
                    $subQ2->where(function ($subQ) use ($columns, $matchValue, $likeValue, $relationPath, $fullTextColumns) {
                        foreach ($columns as $column) {
                            $subQ->orWhere($column, 'LIKE', $likeValue);
                        }
                    });
                });
            });
        }
    }

    /**
     * معالجة البحث التقليدي عبر whereHas (للعلاقات المتعددة)
     */
    private function applyStandardWhereHas(Builder $builder, string $relationPath, array $columns, string $matchValue, string $likeValue, array $fullTextColumns): void
    {
        $builder->orWhereHas($relationPath, function ($q) use ($columns, $matchValue, $likeValue, $fullTextColumns, $relationPath) {
            $q->where(function ($subQ) use ($columns, $matchValue, $likeValue, $relationPath, $fullTextColumns) {
                foreach ($columns as $column) {
                    $configKey = $relationPath . '.' . $column;
                    // 💡 أضفنا التحقق من أن القيمة ليست فارغة قبل تطبيق MATCH
                    if ($matchValue !== '' && in_array($configKey, $fullTextColumns)) {
                        $subQ->orWhereRaw("MATCH({$column}) AGAINST(? IN BOOLEAN MODE)", [$matchValue]);
                    } else {
                        $subQ->orWhere($column, 'LIKE', $likeValue);
                    }
                }
            });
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

    public static function handelFilterOne(Builder $query, array $filterObjects, string $columnId, ?Model $model = null, ?JoinManager $joinManager = null): void
    {
        $model = $model ?? $query->getModel();
        $allowedRelations = [];

        // 💡 التخزين المؤقت للـ Schema (Caching) لمنع إرهاق قاعدة البيانات
        static $physicalColumnsCache = [];
        $tableName = $model->getTable();
        if (!isset($physicalColumnsCache[$tableName])) {
            $physicalColumnsCache[$tableName] = \Illuminate\Support\Facades\Schema::getColumnListing($tableName);
        }

        if ($model instanceof \HMsoft\Cms\Interfaces\AutoFilterable) {
            $map = $model->defineFieldSelectionMap();
            $columnId = self::resolveAliasPath($columnId, $map, $model);
            $allowedRelations = method_exists($model, 'defineRelationships') ? $model->defineRelationships() : [];
        }

        foreach ($filterObjects as $filterData) {
            $value = is_array($filterData) ? $filterData['value'] : $filterData->value;
            $filterFns = is_array($filterData) ? $filterData['filterFns'] : $filterData->filterFns;
            $filterFnsEnum = is_string($filterFns) ? \HMsoft\Cms\Enums\FilterFnsEnum::from($filterFns) : $filterFns;

            $tempFilter = new \HMsoft\Cms\Data\ColumnFilterData(id: $columnId, value: $value, filterFns: $filterFnsEnum);

            // ========================================================================
            // ✨ الترقية السحرية: التحقق من وجود Scope مخصص لفلترة هذا الحقل الوهمي
            // ========================================================================
            $studlyColumn = \Illuminate\Support\Str::studly(str_replace('.', '_', $columnId));
            $scopeName = 'scopeFilter' . $studlyColumn; // مثال: scopeFilterActivePrice
            $methodName = 'filter' . $studlyColumn;     // مثال: filterActivePrice

            if (method_exists($model, $scopeName)) {
                $query->{$methodName}($tempFilter);
                continue; // تفويض ناجح! ننتقل للفلتر الذي يليه مباشرة
            }
            // ========================================================================

            if (\HMsoft\Cms\Services\Filters\CustomAttributeFilter::isCustomAttribute($tempFilter)) {
                $attributeId = (int) str_replace(\HMsoft\Cms\Services\Filters\CustomAttributeFilter::ATTRIBUTE_PREFIX, '', $columnId);
                $attribute = \HMsoft\Cms\Models\Shared\Attribute::find($attributeId);
                if ($attribute) {
                    \HMsoft\Cms\Services\Filters\CustomAttributeFilter::apply($query, $attribute, $tempFilter, $model);
                    return;
                }
            }

            if (str_contains($columnId, '.')) {
                $relationPath = \Illuminate\Support\Str::beforeLast($columnId, '.');
                $targetColumn = \Illuminate\Support\Str::afterLast($columnId, '.');
                $rootRelation = explode('.', $relationPath)[0];

                if (isset($allowedRelations[$rootRelation])) {
                    $relationInstance = $model->{\Illuminate\Support\Str::camel($rootRelation)}();

                    // 💡 إصلاح MorphTo: استثناؤه صراحةً لكي لا ينهار الـ JoinManager
                    if ($joinManager && (
                        $relationInstance instanceof \Illuminate\Database\Eloquent\Relations\BelongsTo ||
                        $relationInstance instanceof \Illuminate\Database\Eloquent\Relations\HasOne
                    ) && !($relationInstance instanceof \Illuminate\Database\Eloquent\Relations\MorphTo)) {
                        try {
                            $tableAlias = $joinManager->ensureJoin($relationPath);

                            // 💡 إصلاح Select: أزلنا addSelect لمنع تسطيح النتائج وتغيير الاستجابة الإجبارية
                            $simpleFilter = new \HMsoft\Cms\Data\ColumnFilterData(id: "{$tableAlias}.{$targetColumn}", value: $value, filterFns: $filterFnsEnum);
                            $simpleFilter->buildQueryWhereStatment($query, $simpleFilter, null, false);
                            continue;
                        } catch (\Exception $e) {
                            // Fallback
                        }
                    }

                    if ($relationInstance instanceof \Illuminate\Database\Eloquent\Relations\MorphTo) {
                        if ($relationPath === $rootRelation) {
                            $query->whereHasMorph($relationPath, '*', function (Builder $q) use ($targetColumn, $value, $filterFnsEnum) {
                                self::handelFilterOne($q, [new \HMsoft\Cms\Data\ColumnFilterData(id: $targetColumn, value: $value, filterFns: $filterFnsEnum)], $targetColumn);
                            });
                        } else {
                            $remainingPath = substr($relationPath, strlen($rootRelation) + 1);
                            $query->whereHasMorph($rootRelation, '*', function (Builder $q) use ($remainingPath, $targetColumn, $value, $filterFnsEnum) {
                                $q->whereHas($remainingPath, function (Builder $q2) use ($targetColumn, $value, $filterFnsEnum) {
                                    self::handelFilterOne($q2, [new \HMsoft\Cms\Data\ColumnFilterData(id: $targetColumn, value: $value, filterFns: $filterFnsEnum)], $targetColumn);
                                });
                            });
                        }
                    } else {
                        $query->whereHas($relationPath, function (Builder $q) use ($targetColumn, $value, $filterFnsEnum) {
                            self::handelFilterOne($q, [new \HMsoft\Cms\Data\ColumnFilterData(id: $targetColumn, value: $value, filterFns: $filterFnsEnum)], $targetColumn);
                        });
                    }
                } else {
                    $rootColumn = explode('.', $columnId)[0];
                    // 💡 استخدام الكاش بدلاً من استعلام قاعدة البيانات المتكرر
                    if (in_array($rootColumn, $physicalColumnsCache[$tableName])) {
                        $jsonColumnId = str_replace('.', '->', $columnId);
                        $simpleFilter = new \HMsoft\Cms\Data\ColumnFilterData(id: $jsonColumnId, value: $value, filterFns: $filterFnsEnum);
                        $simpleFilter->buildQueryWhereStatment($query, $simpleFilter, null, true);
                    }
                }
            } else {
                $simpleFilter = new \HMsoft\Cms\Data\ColumnFilterData(id: $columnId, value: $value, filterFns: $filterFnsEnum);
                $simpleFilter->buildQueryWhereStatment($query, $simpleFilter, null, true);
            }
        }
    }

    function handelSorting(Builder $query, $sortingKeys, JoinManager $joinManager): void
    {
        $model = $query->getModel();
        $mainTable = $model->getTable();

        // 💡 جلب أعمدة الجدول مرة واحدة خارج حلقة التكرار
        static $physicalColumnsCache = [];
        if (!isset($physicalColumnsCache[$mainTable])) {
            $physicalColumnsCache[$mainTable] = \Illuminate\Support\Facades\Schema::getColumnListing($mainTable);
        }
        $physicalColumns = $physicalColumnsCache[$mainTable];

        foreach ($sortingKeys as $columnId => $columnCollection) {
            $sortingValue = $columnCollection[0];
            $sortDirection = $sortingValue->desc ? 'desc' : 'asc';

            if ($model instanceof \HMsoft\Cms\Interfaces\AutoFilterable) {
                $map = $model->defineFieldSelectionMap();
                // $columnId = self::resolveAliasPath($columnId, $map);
                $columnId = self::resolveAliasPath($columnId, $map, $model);
            }

            $studlyColumn = \Illuminate\Support\Str::studly(str_replace('.', '_', $columnId));
            $scopeName = 'scopeSort' . $studlyColumn; // مثال: scopeSortActivePrice
            $methodName = 'sort' . $studlyColumn;     // مثال: sortActivePrice

            if (method_exists($model, $scopeName)) {
                $query->{$methodName}($sortDirection);
                continue; // اكتمل الترتيب الوهمي، انتقل للحقل الذي يليه
            }

            if (str_contains($columnId, '.')) {
                // ترتيب يعتمد على علاقة
                $sortExpression = self::resolveAndJoinForSort($columnId, $joinManager, $model);

                if (!empty($sortExpression)) {
                    // نضمن عدم فقدان أعمدة الجدول الأساسي بسبب الـ Joins
                    if (empty($query->getQuery()->columns)) {
                        $query->select("{$mainTable}.*");
                    }

                    // استخدام orderByRaw آمن بدون إفساد الـ select
                    $query->orderByRaw("{$sortExpression} IS NULL ASC, {$sortExpression} {$sortDirection}");
                }
            } else {
                // فحص ذكي: هل العمود حقيقي في قاعدة البيانات أم عمود محسوب (Computed)؟
                $physicalColumns = \Illuminate\Support\Facades\Schema::getColumnListing($mainTable);

                if (in_array($columnId, $physicalColumns)) {
                    // عمود حقيقي: نضيف اسم الجدول لمنع الغموض (Ambiguity)
                    $query->orderBy("{$mainTable}.{$columnId}", $sortDirection);
                } else {
                    // عمود محسوب (مثل distance أو مجموع): نرتب بدونه
                    $query->orderBy($columnId, $sortDirection);
                }
            }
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
            // if (is_array($filter) && isset($filter['id'], $filter['value'], $filter['filterFns'])) {
            if (is_array($filter) && isset($filter['id'], $filter['filterFns']) && array_key_exists('value', $filter)) {
                $filterFnEnum = FilterFnsEnum::tryFrom($filter['filterFns']);
                if ($filterFnEnum) $filters->push(new ColumnFilterData(id: $filter['id'], value: $filter['value'], filterFns: $filterFnEnum));
            }
        }
        // dd($encodedFilters);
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
        int $cacheDuration = 0,
        array $customFilterHandlers = []
    ) {
        $request = request();
        $modelInstance = is_string($model) ? new $model : $model;
        $service = new AutoFilterAndSortService($model);
        $service->setCustomFilterHandlers($customFilterHandlers);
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
        $columnName = array_pop($parts); // استخراج اسم العمود (مثل name)
        $relationPath = implode('.', $parts);

        $relations = method_exists($model, 'defineRelationships') ? $model->defineRelationships() : [];
        if (!isset($relations[$parts[0]])) return null;

        try {
            // 💡 الترقية الجراحية: فحص كل مستويات العلاقة (Deep Check)
            $currentModel = $model;

            foreach ($parts as $relationName) {
                // تحويل الاسم إلى CamelCase (مثل child_items إلى childItems)
                $eloquentMethod = Str::camel($relationName);

                if (!method_exists($currentModel, $eloquentMethod)) {
                    return null; // العلاقة غير موجودة
                }

                $relationInstance = $currentModel->{$eloquentMethod}();

                if (
                    $relationInstance instanceof \Illuminate\Database\Eloquent\Relations\HasMany ||
                    $relationInstance instanceof \Illuminate\Database\Eloquent\Relations\BelongsToMany ||
                    $relationInstance instanceof \Illuminate\Database\Eloquent\Relations\MorphMany
                ) {
                    // وجدنا علاقة متعددة (سواء في البداية أو في المنتصف)، نوقف الترتيب لمنع التكرار!
                    return null;
                }

                // الانتقال للمودل المرتبط لفحص المستوى التالي
                $currentModel = $relationInstance->getRelated();
            }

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
