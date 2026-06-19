<?php

namespace HMsoft\Cms\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Collection;

use function Laravel\Prompts\info;

class BaseJsonResource extends JsonResource
{
    protected ?string $selectedFields = null;
    protected ?string $excludedFields = null;

    protected static bool $disableChildFiltering = false;

    public function withFields(?string $fields): static
    {
        $this->selectedFields = $fields;
        return $this;
    }

    public function withExceptFields(?string $fields): static
    {
        $this->excludedFields = $fields;
        return $this;
    }

    public function toArray($request)
    {
        // 1. استخراج البيانات الأساسية
        $data = method_exists($this, 'resolveData')
            ? $this->resolveData($request)
            : \Illuminate\Http\Resources\Json\JsonResource::toArray($request);

        // 2. [تحسين جوهري]: حقن العلاقات المشحونة مع مراعاة الأسماء المستعارة (Aliases)
        $data = $this->autoIncludeLoadedRelations($data);

        // 3. معالجة الترجمات تلقائياً
        if (isset($data['translations']) && is_a($data['translations'], Collection::class)) {
            $data['translations'] = $this->formatTranslations($data['translations']);
        }

        $data = $this->processTranslations($data);

        if (method_exists($this, 'restructureBeforeFiltering')) {
            $data = $this->restructureBeforeFiltering($data);
        }

        if (!is_null($this->selectedFields) && !self::$disableChildFiltering) {
            self::$disableChildFiltering = true;
            try {
                $requestedFieldsArray = array_filter(explode(',', $this->selectedFields));
                $data = $this->filterDataRecursively($data, $requestedFieldsArray);
            } finally {
                self::$disableChildFiltering = false;
            }
        }

        if (!is_null($this->excludedFields) && trim($this->excludedFields) !== '') {
            return $this->filterExceptDataRecursively($data, $this->excludedFields);
        }

        return $data;
    }


    protected function formatTranslations(Collection|null $translations = null): array
    {
        if (is_null($translations) || $translations->isEmpty()) {
            return [];
        }

        return $translations
            ->groupBy('locale')
            ->map(function ($group) {
                return $group->first()->toArray();
            })->all();
    }

    protected function processTranslations(array $data): array
    {
        if (empty($data['translations']) || !is_array($data['translations'])) {
            return $data;
        }

        $currentLocale = app()->getLocale();
        $allTranslatableFields = [];

        foreach ($data['translations'] as $locale => $translation) {
            if (is_array($translation)) {
                $allTranslatableFields = array_merge($allTranslatableFields, array_keys($translation));
            }
        }
        $allTranslatableFields = array_unique($allTranslatableFields);

        foreach ($data['translations'] as $locale => &$translation) {
            foreach ($allTranslatableFields as $field) {
                if (!isset($translation[$field])) {
                    $translation[$field] = null;
                }
            }
        }

        $ignoredKeys = ['id', 'locale', 'created_at', 'updated_at', 'deleted_at', 'created_by', 'updated_by', 'deleted_by'];

        // Fields that we can't find from the first translation (dangerous fields)
        $ignoredFieldsToFindFromFirstTranslation = ['slug'];

        foreach ($allTranslatableFields as $field) {
            if (in_array($field, $ignoredKeys) || str_ends_with($field, '_id')) {
                continue;
            }

            // Try to fill from current locale, then fallback to any other locale
            if (!array_key_exists($field, $data) || empty($data[$field])) {
                if (isset($data['translations'][$currentLocale]) && array_key_exists($field, $data['translations'][$currentLocale]) && !empty($data['translations'][$currentLocale][$field])) {
                    $data[$field] = $data['translations'][$currentLocale][$field];
                } elseif (!in_array($field, $ignoredFieldsToFindFromFirstTranslation)) {
                    foreach ($data['translations'] as $locale => $trans) {
                        if ($locale !== $currentLocale && array_key_exists($field, $trans) && !empty($trans[$field])) {
                            $data[$field] = $trans[$field];
                            break;
                        }
                    }
                }
            }
        }

        // Ensure every translatable field exists at top-level even if null
        foreach ($allTranslatableFields as $field) {
            if (in_array($field, $ignoredKeys) || str_ends_with($field, '_id')) {
                continue;
            }
            if (!array_key_exists($field, $data)) {
                $data[$field] = null;
            }
        }

        return $data;
    }


    /**
     * =================================================================
     * [جديد] الدالة العالمية التي أضفتها
     * =================================================================
     *
     * Formats custom attribute values for any resource.
     * Changed from 'private' to 'protected' to be accessible by child classes.
     */
    // protected function formatAndGroupAttributeValues($resource): array
    // {
    //     if (!$resource->relationLoaded('attributeValues')) {
    //         return [];
    //     }

    //     $formattedAttributes = [];
    //     $groupedValues = $resource->attributeValues->groupBy('attribute_id');

    //     foreach ($groupedValues as $attributeId => $values) {
    //         $firstValue = $values->first();
    //         if (!$firstValue || !$firstValue->relationLoaded('attribute')) {
    //             continue;
    //         }

    //         $attributeData = $firstValue->attribute;
    //         if (!$attributeData) {
    //             continue;
    //         }

    //         $attributeTranslations = $this->formatTranslations($attributeData->translations);

    //         $processedAttribute = $this->processTranslations(['translations' => $attributeTranslations]);

    //         $finalValue = null;
    //         $translatedValues = [];

    //         switch ($attributeData->type) {
    //             case 'text':
    //             case 'textarea':
    //                 $finalValue = $values->mapWithKeys(fn($val) => [$val['locale'] => $val['value']])->all();
    //                 break;

    //             case 'checkbox':
    //                 $valueContainer = $values->first();
    //                 if ($valueContainer && $valueContainer->relationLoaded('selectedOptions')) {
    //                     $translatedValues = $valueContainer->selectedOptions->map(function ($selectedOption) {
    //                         if (!$selectedOption->relationLoaded('option')) return null;

    //                         $optionTranslations = $this->formatTranslations($selectedOption->option->translations);
    //                         $processedOption = $this->processTranslations(['translations' => $optionTranslations]);

    //                         return [
    //                             'id' => $selectedOption->option->id,
    //                             'title' => $processedOption['title'] ?? null,
    //                             'translations' => $processedOption['translations'],
    //                         ];
    //                     })->filter()->values()->all();

    //                     $finalValue = collect($translatedValues)->pluck('id')->all();
    //                 }
    //                 break;

    //             case 'select':
    //             case 'radio':
    //                 // $valueModel = $values->first();
    //                 // if ($valueModel && $attributeData->relationLoaded('options')) {
    //                 //     $option = $attributeData->options->firstWhere('id', $valueModel->value);
    //                 //     if ($option) {
    //                 //         $optionTranslations = $this->formatTranslations($option->translations);
    //                 //         $finalValue = $this->processTranslations(['translations' => $optionTranslations]);
    //                 //     }
    //                 // }
    //                 $valueModel = $values->first();

    //                 if ($valueModel && $attributeData->relationLoaded('options')) {
    //                     $option = $attributeData->options->firstWhere('id', $valueModel->value);

    //                     if ($option) {
    //                         $optionTranslations = $this->formatTranslations($option->translations);
    //                         $processedOption = $this->processTranslations([
    //                             'translations' => $optionTranslations
    //                         ]);

    //                         $finalValue = [
    //                             'id'           => $option->id,
    //                             'title'        => $processedOption['title'] ?? null,
    //                             'translations' => $processedOption['translations'],
    //                         ];
    //                     }
    //                 }
    //                 break;

    //             default:
    //                 $finalValue = $values->first()->value;
    //                 break;
    //         }

    //         $attributeArray = [
    //             'attribute_id' => $attributeData->id,
    //             'attribute_id' => $attributeData->id,
    //             'type' => $attributeData->type,
    //             'title' => $processedAttribute['title'] ?? null,
    //             'translations' => $attributeTranslations,
    //             'value' => $finalValue,
    //         ];

    //         if ($attributeData->type === 'checkbox' && !empty($translatedValues)) {
    //             $attributeArray['value_translations'] = $translatedValues;
    //         }

    //         $formattedAttributes[] = $attributeArray;
    //     }

    //     return $formattedAttributes;
    // }

    protected function formatAndGroupAttributeValues($resource): array
    {
        if (!$resource->relationLoaded('attributeValues')) {
            return [];
        }

        $formattedAttributes = [];
        $groupedValues = $resource->attributeValues->groupBy('attribute_id');

        foreach ($groupedValues as $attributeId => $values) {
            $firstValue = $values->first();
            if (!$firstValue || !$firstValue->relationLoaded('attribute')) {
                continue;
            }

            $attributeData = $firstValue->attribute;
            if (!$attributeData) {
                continue;
            }

            // 1. معالجة عنوان الـ Attribute نفسه (title) ليكون مسطحاً حسب اللغة
            $attributeTranslations = $this->formatTranslations($attributeData->translations);
            $processedAttribute = $this->processTranslations(['translations' => $attributeTranslations]);

            $finalValue = null;
            $translatedValues = [];

            switch ($attributeData->type) {
                case 'text':
                case 'textarea':
                case 'number':
                case 'date':
                    // 💡 الحل الجراحي: بدلاً من إرجاع مصفوفة لغات، نأخذ لغة المستخدم الحالية فقط
                    // هذا يحول {"": "1R-1808"} إلى "1R-1808" مباشرة
                    $currentLocale = app()->getLocale();
                    $valueModel = $values->firstWhere('locale', $currentLocale) ?? $values->first();
                    $finalValue = $valueModel ? (string) $valueModel->value : null;
                    break;

                case 'checkbox':
                    $valueContainer = $values->first();
                    if ($valueContainer && $valueContainer->relationLoaded('selectedOptions')) {
                        $translatedValues = $valueContainer->selectedOptions->map(function ($selectedOption) {
                            if (!$selectedOption->relationLoaded('option')) return null;

                            $optionTranslations = $this->formatTranslations($selectedOption->option->translations);
                            $processedOption = $this->processTranslations(['translations' => $optionTranslations]);

                            return [
                                'id' => $selectedOption->option->id,
                                'title' => $processedOption['title'] ?? null,
                                'translations' => $processedOption['translations'] ?? [],
                            ];
                        })->filter()->values()->all();

                        $finalValue = collect($translatedValues)->pluck('id')->all();
                    }
                    break;

                case 'select':
                case 'radio':
                    $valueModel = $values->first();
                    if ($valueModel && $attributeData->relationLoaded('options')) {
                        $option = $attributeData->options->firstWhere('id', $valueModel->value);
                        if ($option) {
                            $optionTranslations = $this->formatTranslations($option->translations);
                            $processedOption = $this->processTranslations(['translations' => $optionTranslations]);

                            $finalValue = [
                                'id'           => $option->id,
                                'title'        => $processedOption['title'] ?? null,
                                'translations' => $processedOption['translations'] ?? [],
                            ];
                        }
                    }
                    break;

                default:
                    $finalValue = $values->first()->value ?? null;
                    break;
            }

            // بناء المصفوفة النهائية بدون تكرار المفاتيح
            $attributeArray = [
                'attribute_id' => $attributeData->id,
                'type'         => $attributeData->type,
                'title'        => $processedAttribute['title'] ?? null,
                'translations' => $attributeTranslations,
                'value'        => $finalValue, // الآن سيعود كنص مباشر في حالة الـ text
            ];

            if ($attributeData->type === 'checkbox' && !empty($translatedValues)) {
                $attributeArray['value_translations'] = $translatedValues;
            }

            $formattedAttributes[] = $attributeArray;
        }

        return $formattedAttributes;
    }

    /**
     * فلترة البيانات بشكل عميق (Recursive Filtering) مع دعم القوائم وإرجاع null للقيم المفقودة.
     */
    protected function filterDataRecursively(array $data, array $requestedFields): array
    {
        // 💡 السحر هنا: تطهير البيانات بالكامل وتحويلها إلى مصفوفة نقية (Pure Array)
        // هذا يدمر أي Collections أو Objects ويحولها لمصفوفات عادية يفهمها محرك الفلترة
        $pureData = json_decode(json_encode($data), true);

        $result = [];

        foreach ($requestedFields as $field) {
            $path = explode('.', trim($field));
            $this->buildFilteredTree($result, $pureData, $path);
        }

        return $result;
    }

    /**
     * البناء الذكي لشجرة البيانات
     */
    protected function buildFilteredTree(&$result, $source, array $path)
    {
        if (empty($path)) {
            return;
        }

        $key = array_shift($path);

        // 1. التعامل مع القوائم المتسلسلة (Arrays of items / Lists)
        if (is_array($source) && array_is_list($source)) {
            foreach ($source as $index => $item) {
                if (!isset($result[$index])) {
                    $result[$index] = [];
                }

                $currentPath = $path;
                array_unshift($currentPath, $key);

                $this->buildFilteredTree($result[$index], $item, $currentPath);
            }
            return;
        }

        // 2. التعامل مع العناصر المفردة (Objects / Assoc Arrays)
        if (empty($path)) {
            // وصلنا لنهاية المسار، نأخذ القيمة أو نضع null إجبارياً
            $result[$key] = (is_array($source) && array_key_exists($key, $source)) ? $source[$key] : null;
        } else {
            // لا يزال هناك مسار متداخل
            if (!isset($result[$key]) || !is_array($result[$key])) {
                $result[$key] = [];
            }

            $nextSource = (is_array($source) && array_key_exists($key, $source)) ? $source[$key] : null;

            if (is_null($nextSource)) {
                $result[$key] = null;
            } else {
                $this->buildFilteredTree($result[$key], $nextSource, $path);
            }
        }
    }
    protected function setNestedValueGrouped(array &$target, array $source, string $rootKey, array $fieldGroups): void
    {
        $value = $this->transformValue($source[$rootKey]);
        $hasNestedFields = collect($fieldGroups)->contains(fn($parts) => count($parts) > 1);

        if (!$hasNestedFields) {
            $target[$rootKey] = $value;
            return;
        }
        if (is_array($value)) {
            // معالجة مصفوفة من الكائنات
            if (array_keys($value) === range(0, count($value) - 1)) {
                $target[$rootKey] = [];
                foreach ($value as $item) {
                    if (is_array($item) || is_object($item)) {
                        $item = is_array($item) ? $item : json_decode(json_encode($item), true);
                        $itemResult = [];
                        foreach ($fieldGroups as $parts) {
                            $remainingParts = array_slice($parts, 1);
                            if (!empty($remainingParts)) $this->setNestedValue($itemResult, $item, $remainingParts);
                        }
                        if (!empty($itemResult)) $target[$rootKey][] = $itemResult;
                    }
                }
            } else {
                // معالجة كائن واحد (Associative Array)
                $target[$rootKey] = [];
                foreach ($fieldGroups as $parts) {
                    $remainingParts = array_slice($parts, 1);
                    if (!empty($remainingParts)) $this->setNestedValue($target[$rootKey], $value, $remainingParts);
                }
            }
        }
    }

    protected function setNestedValue(array &$target, $source, array $parts): void
    {
        $key = array_shift($parts);
        if (!array_key_exists($key, $source) || is_null($source[$key])) return;

        if (empty($parts)) {
            $target[$key] = $this->transformValue($source[$key]);
            return;
        }

        $value = $this->transformValue($source[$key]);
        if (!is_array($value)) return;

        if (!isset($target[$key])) $target[$key] = [];
        $this->setNestedValue($target[$key], $value, $parts);
    }

    protected function filterExceptDataRecursively(array $data, string $fieldsString): array
    {
        $fields = explode(',', $fieldsString);
        $result = $this->transformValue($data);
        foreach ($fields as $field) {
            $parts = explode('.', $field);
            $this->unsetNested($result, $parts);
        }
        return $result;
    }

    protected function unsetNested(array &$array, array $keys): void
    {
        $currentKey = array_shift($keys);
        if (!isset($array[$currentKey])) return;
        $array[$currentKey] = $this->transformValue($array[$currentKey]);
        if (empty($keys)) {
            unset($array[$currentKey]);
            return;
        }
        $nested = &$array[$currentKey];
        if (is_array($nested)) {
            if (array_keys($nested) === range(0, count($nested) - 1)) {
                foreach ($nested as &$item) $this->unsetNested($item, $keys);
            } else {
                $this->unsetNested($nested, $keys);
            }
        }
    }

    // protected function transformValue($value)
    // {
    //     if ($value instanceof JsonResource) return $value->toArray(request());
    //     if ($value instanceof ResourceCollection || $value instanceof Collection) return $value->toArray();
    //     if ($value instanceof Model) return $value->toArray();
    //     return $value;
    // }

    protected function transformValue0($value)
    {

        // 1. معالجة مجموعات الـ Resources (Collection)
        if ($value instanceof \Illuminate\Http\Resources\Json\ResourceCollection) {
            $resolved = $value->resolve(request());

            // 💡 فك غلاف "data" الافتراضي من لارافل إذا كان موجوداً
            if (is_array($resolved) && array_key_exists('data', $resolved)) {
                return $resolved['data'];
            }
            return $resolved;
        }

        // 2. معالجة الـ Resource الفردي
        if ($value instanceof \Illuminate\Http\Resources\Json\JsonResource) {
            return $value->resolve(request());
        }

        // 3. معالجة الكولكشن العادية أو المودل
        if ($value instanceof \Illuminate\Support\Collection || $value instanceof \Illuminate\Database\Eloquent\Model) {
            return $value->toArray();
        }

        return $value;
    }

    protected function transformValue($value)
    {
        // 💡 1. الحماية الجوهرية (Safe Wrapping): إذا كانت العلاقة فارغة، أرجع null فوراً
        if (is_null($value)) {
            return null;
        }

        // 2. معالجة مجموعات الـ Resources (Collection)
        if ($value instanceof \Illuminate\Http\Resources\Json\ResourceCollection) {
            $resolved = $value->resolve(request());
            // فك غلاف "data" الافتراضي من لارافل إذا كان موجوداً
            if (is_array($resolved) && array_key_exists('data', $resolved)) {
                return $resolved['data'];
            }
            return $resolved;
        }

        // 3. معالجة الـ Resource الفردي
        if ($value instanceof \Illuminate\Http\Resources\Json\JsonResource) {
            return $value->resolve(request());
        }

        // // 4. معالجة الكولكشن العادية أو المودل
        // if ($value instanceof \Illuminate\Support\Collection || $value instanceof \Illuminate\Database\Eloquent\Model) {
        //     // 💡 حماية إضافية: إذا كانت الكولكشن فارغة نرجع مصفوفة فارغة بشكل آمن بدلاً من أخطاء التحويل
        //     if ($value instanceof \Illuminate\Support\Collection && $value->isEmpty()) {
        //         return [];
        //     }
        //     return $value->toArray();
        // }

        // // 4. معالجة الكولكشن العادية أو المودل
        if ($value instanceof \Illuminate\Support\Collection || $value instanceof \Illuminate\Database\Eloquent\Model) {
            // حماية إضافية: إذا كانت الكولكشن فارغة نرجع مصفوفة فارغة بشكل آمن
            if ($value instanceof \Illuminate\Support\Collection && $value->isEmpty()) {
                return [];
            }
            return $value->toArray();
        }

        if (is_object($value)) {
            return json_decode(json_encode($value), true);
        }

        return $value;
    }

    protected function isTranslatableVirtualField(string $field): bool
    {
        return method_exists($this->resource, 'getVirtualFields')
            && in_array($field, $this->resource->getVirtualFields());
    }



    /**
     * نظام "الحقن الذكي" للعلاقات.
     */
    protected function autoIncludeLoadedRelations(array $data): array
    {
        if (is_null($this->selectedFields) || empty($this->resource)) return $data;

        // 1. جلب الخريطة (Mapping)
        $map = method_exists($this->resource, 'defineFieldSelectionMap')
            ? $this->resource->defineFieldSelectionMap()
            : [];

        $requestedFields = array_filter(explode(',', $this->selectedFields));

        foreach ($requestedFields as $field) {
            $trimmed = trim($field);


            // استخراج الجذر (مثلاً 'categories' من 'categories.id')
            $rootKey = str_contains($trimmed, '.') ? explode('.', $trimmed)[0] : $trimmed;

            // 2. إيجاد اسم العلاقة الحقيقية من الخريطة
            $mappedPath = $map[$rootKey] ?? $rootKey;
            $realRelationName = explode('.', $mappedPath)[0];



            // 3. حقن العلاقة الحقيقية (مثل categories أو translations) في المصفوفة
            if (!isset($data[$realRelationName]) && $this->resource->relationLoaded($realRelationName)) {
                $data[$realRelationName] = $this->transformValue($this->resource->{$realRelationName});
            }
            // 4. دعم الأسماء المستعارة (Aliases) إذا كان الحقل ليس للترجمة
            // (حتى يجدها الـ Recursive Filter إذا طلب المستخدم اسماً مستعاراً لم توفره دالة toArray)
            if ($rootKey !== $realRelationName && !isset($data[$rootKey]) && isset($data[$realRelationName])) {
                // نستثني الترجمات لأن processTranslations هي المسؤولة عن بناء الحقل (مثل title)
                if (!str_starts_with($mappedPath, 'translations.')) {
                    $data[$rootKey] = $data[$realRelationName];
                }
            }
        }

        return $data;
    }
}
