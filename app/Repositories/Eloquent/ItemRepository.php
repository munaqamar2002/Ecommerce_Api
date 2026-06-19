<?php

namespace App\Repositories\Eloquent;

use App\Models\Item\Item;
use App\Repositories\Contracts\ItemRepositoryInterface;

use App\Traits\{
    ItemAddons\HandlesAddonSyncing,
    ItemBundleComponent\HandlesBundleComponentSyncing,
    ItemRelationship\HandlesItemRelationshipSyncing,
    ItemVariation\HandlesVariationSyncing
};
use HMsoft\Cms\Data\ColumnFilterData;
use HMsoft\Cms\Enums\FilterFnsEnum;
use HMsoft\Cms\Enums\PaginationFormateEnum;
use HMsoft\Cms\Services\Filters\AutoFilterAndSortService;
use HMsoft\Cms\Traits\{
    Attributes\HandlesAttributeSyncing,
    Categories\HandlesCategorySyncing,
    General\FileManagerTrait,
    Media\HandlesMultipleMedia,
    Media\HandlesSingleMedia,
    Translations\HasTranslations,
};

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class ItemRepository implements ItemRepositoryInterface
{
    // Include all relevant traits from your package
    use
        FileManagerTrait,
        HandlesCategorySyncing,
        HandlesAttributeSyncing,
        HasTranslations,
        HandlesAddonSyncing,
        HandlesVariationSyncing,
        HandlesBundleComponentSyncing,
        HandlesItemRelationshipSyncing,
        HandlesSingleMedia,
        HandlesMultipleMedia;

    // You will need to CREATE these new traits to handle syncing for your new relations
    // use HandlesVariationSyncing, HandlesAddonSyncing, HandlesItemJoinSyncing, HandlesItemRelationshipSyncing;

    public function __construct(private readonly Item $model) {}

    public function store(array $data): Model
    {
        return DB::transaction(function () use ($data) {

            $categoryIds = $data['category_ids'] ?? [];

            $categoryId = $data['category_id'] ?? null;
            if (is_null($categoryId) && !empty($categoryIds)) {
                $categoryId = $categoryIds[0];
                $data['category_id'] = $categoryId;
            }
            if ($categoryId) {
                $categoryIds[] = $categoryId;
            }
            $categoryIds = array_unique($categoryIds);


            /** @var Item $item */
            $item = $this->model->create($this->extractItemData($data));

            // Use existing sync traits
            if (method_exists($this, 'syncTranslations')) {
                $this->syncTranslations($item, $data['locales'] ?? null);
            }


            $this->syncCategories($item, $categoryIds);

            if (isset($data['tiered_prices'])) {
                $this->syncTieredPrices($item, $data['tiered_prices']);
            }

            $this->syncAttributeValues($item, $data['attribute_values'] ?? null);

            $this->syncBundleComponents($item, $data['bundle_components'] ?? null);

            $this->syncRelationships($item, $data['relationships'] ?? null);

            return $this->show($item);
        });
    }

    public function update(Model $item, array $data): Model
    {
        return DB::transaction(function () use ($item, $data) {


            $shouldUpdateCategories = array_key_exists('category_id', $data) || array_key_exists('category_ids', $data);

            if ($shouldUpdateCategories) {
                $categoryId = $data['category_id'] ?? null;
                $categoryIds = $data['category_ids'] ?? [];

                // استنتاج القسم الرئيسي من المصفوفة إذا كان مفقوداً
                if (is_null($categoryId) && !empty($categoryIds)) {
                    $categoryId = $categoryIds[0];
                    $data['category_id'] = $categoryId;
                }

                if ($categoryId) {
                    $categoryIds[] = $categoryId;
                }

                $categoryIds = array_unique($categoryIds);
            }


            $itemData = $this->extractItemData($data);


            if (isset($itemData['discount_type']) && $itemData['discount_type'] == 'none') {
                $itemData['discount_type'] = null;
                $itemData['discount'] = null;
            }

            // $categoryId = $data['category_id'] ?? null;
            // $categoryIds = $data['category_ids'] ?? [];

            // if (is_null($categoryId) && !empty($categoryIds)) {
            //     $categoryId = $categoryIds[0];
            //     $data['category_id'] = $categoryId;
            // }
            // if ($categoryId) {
            //     $categoryIds[] = $categoryId;
            // }
            // $categoryIds = array_unique($categoryIds);

            /** @var Item $item */
            $item->update($itemData);

            // Use existing sync traits
            if (method_exists($this, 'syncTranslations')) {
                $this->syncTranslations($item, $data['locales'] ?? null);
            }

            if ($shouldUpdateCategories) {
                $this->syncCategories($item, $categoryIds);
            }

            $this->syncAttributeValues($item, $data['attribute_values'] ?? null);
            $this->syncBundleComponents($item, $data['bundle_components'] ?? null);
            $this->syncRelationships($item, $data['relationships'] ?? null);

            if (array_key_exists('tiered_prices', $data)) {
                $this->syncTieredPrices($item, $data['tiered_prices']);
            }

            return $this->show($item->fresh());
        });
    }

    public function show(Model $model): Model
    {
        // Load all necessary relations for a single item view
        return $model->load([
            'translations',
            'cmsMedia',
            'categories.translations',
            'attributeValues.attribute.translations',
            'attributeValues.attribute.options.translations',
            'attributeValues.selectedOptions.option.translations',
            'addons.translations', // Load addon data
            'addons.options.translations', // Load addon option data
            'relationships.relatedItem.translations', // Load related item data
            'categories.translations',
            'tieredPrices.priceCategory.translations',
            'brand.translations',
            'category.translations',
        ]);
    }

    public function delete(Model $model): bool
    {
        $model->bundleComponents()->delete();
        return $model->delete();
    }

    public function destroy(Model $model): bool
    {
        $model->bundleComponents()->delete();
        return $model->delete();
    }

    /**
     * Attach downloads to the item
     * @param Item $item
     * @param array $downloadItemIds
     * @return void
     */
    public function attachDownloads(Item $item, array $downloadItemIds): void
    {
        $item->downloads()->sync($downloadItemIds);
    }

    protected function syncTieredPrices(Item $item, array $prices): void
    {
        $item->tieredPrices()->delete();
        if (is_null($prices) || empty($prices)) {
            return;
        }
        $tieredData = array_map(function ($price) {
            return [
                // 'user_category_id'  => $price['user_category_id'],
                'price_category_id' => $price['price_category_id'],
                'price_type'     => $price['price_type'],
                'price'             => $price['price'],
            ];
        }, $prices);

        $item->tieredPrices()->createMany($tieredData);
    }


    protected function extractItemData(array $data): array
    {
        return collect($data)->only([
            'brand_id',
            'category_id',
            'icon',
            'type',
            'sku',
            'price',
            'stock_quantity',
            'minimum_order_qty',
            'manage_stock',
            'is_virtual',
            'is_featured',
            'is_best_selling',
            'is_resent',
            'is_active',
            'sort_number',
            'from_time',
            'to_time',
            'is_out_of_stock',
            'discount',
            'discount_type',
        ])->toArray();
    }

    /**
     * Sync the icon with the HandlesSingleMedia trait
     */
    public function syncIcon(Item $item, $file = null, bool $delete = false): Item
    {
        $this->syncSingleImage(
            model: $item,
            file: $file,
            field: 'icon',
            shouldDelete: $delete,
            folder: 'items/icons'
        );

        return $item->fresh();
    }

    /**
     * Add media to the gallery using the HandlesMultipleMedia trait
     */
    public function addMediaGallery(Item $item, array $data): \Illuminate\Database\Eloquent\Collection
    {
        $mediaRepo = app(\HMsoft\Cms\Repositories\Contracts\MediaRepositoryInterface::class);

        return $mediaRepo->store($item, $data);
    }


    // public function bulkUpdatePrices(array $data): void
    // {
    //     DB::transaction(function () use ($data) {
    //         $query = Item::query();

    //         if (!empty($data['items_ids'])) {
    //             $query->whereIn('id', $data['items_ids']);
    //         } else {
    //             $query->where('category_id', $data['category_id']);
    //         }

    //         $items = $query->with('tieredPrices')->get();

    //         foreach ($items as $item) {

    //             if (isset($data['price'])) {
    //                 $newMainPrice = $this->calculatePrice(
    //                     $item->price,
    //                     $data['price']['value'],
    //                     $data['price']['type']
    //                 );
    //                 $item->update(['price' => $newMainPrice]);
    //             }

    //             if (isset($data['tiered_prices']) && is_array($data['tiered_prices'])) {
    //                 foreach ($data['tiered_prices'] as $tpData) {
    //                     $tieredPrice = $item->tieredPrices
    //                         ->where('price_category_id', $tpData['price_category_id'])
    //                         ->first();

    //                     if ($tieredPrice) {
    //                         $newTieredPrice = $this->calculatePrice(
    //                             $tieredPrice->price,
    //                             $tpData['price'],
    //                             $tpData['price_type']
    //                         );
    //                         $tieredPrice->update(['price' => $newTieredPrice]);
    //                     }
    //                 }
    //             }
    //         }
    //     });
    // }

    // public function bulkUpdatePrices(array $data): void
    // {
    //     DB::transaction(function () use ($data) {
    //         // 1. إنشاء نسخة من السيرفس الخاص بالموديل المطلوب (Item)
    //         // EN: Initialize the service with the target model
    //         $service = new AutoFilterAndSortService(Item::class);

    //         // 2. تحويل مصفوفة الكائنات القادمة من الـ Body إلى كائنات ColumnFilterData
    //         // EN: Transform raw attribute objects into ColumnFilterData DTOs
    //         $filters = collect($data['attributes'] ?? [])->map(function ($filter) {
    //             return new ColumnFilterData(
    //                 id: $filter['id'],
    //                 value: $filter['value'],
    //                 filterFns: FilterFnsEnum::from($filter['filterFns'] ?? 'equals')
    //             );
    //         });

    //         // 3. تجهيز بيانات الفلترة الديناميكية
    //         // نستخدم 'all' لجلب كافة السجلات المفلترة دفعة واحدة
    //         $dynamicFilterData = $service->initializeDynamicFilterData(
    //             filters: $filters,
    //             perPage: 'all',
    //             paginationFormate: PaginationFormateEnum::none
    //         );

    //         // 4. بناء الاستعلام (هنا يتم تطبيق منطق whereHas و Scopes تلقائياً)
    //         // EN: Build the Eloquent query using the service's smart engine
    //         $query = $service->buildQuery($dynamicFilterData);

    //         // 5. حماية إضافية: إذا تم إرسال IDs محددة، نضيفها للاستعلام
    //         if (!empty($data['items_ids'])) {
    //             $query->whereIn('id', $data['items_ids']);
    //         }

    //         // 6. جلب العناصر مع تحميل الأسعار الشرائحية للأداء (Eager Loading)
    //         $items = $query->with('tieredPrices')->get();

    //         foreach ($items as $item) {
    //             // أ. تحديث السعر الأساسي
    //             if (isset($data['price'])) {
    //                 $newMainPrice = $this->calculatePrice(
    //                     $item->price,
    //                     $data['price']['value'],
    //                     $data['price']['type']
    //                 );
    //                 $item->update(['price' => $newMainPrice]);
    //             }

    //             // ب. تحديث الأسعار الشرائحية (Tiered Prices)
    //             if (isset($data['tiered_prices']) && is_array($data['tiered_prices'])) {
    //                 foreach ($data['tiered_prices'] as $tpData) {
    //                     $tieredPrice = $item->tieredPrices
    //                         ->where('price_category_id', $tpData['price_category_id'])
    //                         ->first();

    //                     if ($tieredPrice) {
    //                         $newTieredPrice = $this->calculatePrice(
    //                             $tieredPrice->price,
    //                             $tpData['price'],
    //                             $tpData['price_type']
    //                         );
    //                         $tieredPrice->update(['price' => $newTieredPrice]);
    //                     }
    //                 }
    //             }
    //         }
    //     });
    // }

    // public function bulkUpdatePrices(array $data): void
    // {
    //     DB::transaction(function () use ($data) {
    //         // 1. تهيئة السيرفس وبناء الاستعلام المفلتر
    //         $service = new AutoFilterAndSortService(Item::class);

    //         $filters = collect($data['attributes'] ?? [])->map(function ($filter) {
    //             return new ColumnFilterData(
    //                 id: $filter['id'],
    //                 value: $filter['value'],
    //                 filterFns: FilterFnsEnum::from($filter['filterFns'] ?? 'equals')
    //             );
    //         });

    //         $dynamicFilterData = $service->initializeDynamicFilterData(
    //             filters: $filters,
    //             paginationFormate: PaginationFormateEnum::none
    //         );

    //         $query = $service->buildQuery($dynamicFilterData);

    //         // 2. تطبيق فلترة الـ IDs إن وجدت
    //         if (!empty($data['items_ids'])) {
    //             $query->whereIn('id', $data['items_ids']);
    //         }

    //         // 3. المعالجة بالقطع (Chunking) لإدارة الذاكرة بكفاءة
    //         // نستخدم 100 سجل في كل دفعة مع تحميل العلاقات مسبقاً (Eager Loading)
    //         $query->with('tieredPrices')->chunkById(100, function ($items) use ($data) {
    //             foreach ($items as $item) {
    //                 // أ. تحديث السعر الأساسي للمنتج
    //                 if (isset($data['price'])) {
    //                     $newMainPrice = $this->calculatePrice(
    //                         $item->price,
    //                         $data['price']['value'],
    //                         $data['price']['type']
    //                     );
    //                     $item->update(['price' => $newMainPrice]);
    //                 }

    //                 // ب. تحديث الأسعار الشرائحية (Tiered Prices)
    //                 if (isset($data['tiered_prices']) && is_array($data['tiered_prices'])) {
    //                     foreach ($data['tiered_prices'] as $tpData) {
    //                         // البحث عن سعر الفئة داخل المجموعة المحملة مسبقاً في الذاكرة
    //                         $tieredPrice = $item->tieredPrices
    //                             ->where('price_category_id', $tpData['price_category_id'])
    //                             ->first();

    //                         if ($tieredPrice) {
    //                             $newTieredPrice = $this->calculatePrice(
    //                                 $tieredPrice->price,
    //                                 $tpData['price'],
    //                                 $tpData['price_type']
    //                             );
    //                             $tieredPrice->update(['price' => $newTieredPrice]);
    //                         }
    //                     }
    //                 }
    //             }
    //         });
    //     });
    // }

    public function bulkUpdatePrices(array $data): void
    {
        DB::transaction(function () use ($data) {
            $service = new AutoFilterAndSortService(Item::class);

            if (!empty($data['items_ids'])) {
                // $query->whereIn('id', $data['items_ids']);
                $filters = collect([
                    new ColumnFilterData(
                        id: 'id',
                        value: $data['items_ids'],
                        filterFns: FilterFnsEnum::arrIncludes
                    )
                ]);
            } else {
                $filters = collect($data['attributes'] ?? [])->map(function ($filter) {
                    return new ColumnFilterData(
                        id: $filter['id'],
                        value: $filter['value'],
                        filterFns: FilterFnsEnum::from($filter['filterFns'] ?? 'equals')
                    );
                });

                if (!empty($data['category_id'])) {
                    $filters->push(new ColumnFilterData(
                        id: 'category_id',
                        value: $data['category_id'],
                        filterFns: FilterFnsEnum::equals
                    ));
                }

                if (!empty($data['brand_id'])) {
                    $filters->push(new ColumnFilterData(
                        id: 'brand_id',
                        value: $data['brand_id'],
                        filterFns: FilterFnsEnum::equals
                    ));
                }
            }


            $dynamicFilterData = $service->initializeDynamicFilterData(
                filters: $filters,
                paginationFormate: PaginationFormateEnum::none
            );

            $query = $service->buildQuery($dynamicFilterData);


            $query->with('tieredPrices')->chunkById(100, function ($items) use ($data) {
                foreach ($items as $item) {
                    if (isset($data['price'])) {
                        $newMainPrice = $this->calculatePrice(
                            $item->price,
                            $data['price']['value'],
                            $data['price']['type']
                        );
                        $item->update(['price' => $newMainPrice]);
                    }

                    if (isset($data['tiered_prices']) && is_array($data['tiered_prices'])) {
                        foreach ($data['tiered_prices'] as $tpData) {
                            $tieredPrice = $item->tieredPrices
                                ->where('price_category_id', $tpData['price_category_id'])
                                ->first();

                            if ($tieredPrice) {
                                $newTieredPrice = $this->calculatePrice(
                                    $tieredPrice->price,
                                    $tpData['price'],
                                    $tpData['price_type']
                                );
                                $tieredPrice->update(['price' => $newTieredPrice]);
                            }
                        }
                    }
                }
            });
        });
    }

    private function calculatePrice($currentPrice, $value, $type): float
    {
        if ($type === 'fixed') {
            return (float) $value;
        }

        return $currentPrice + ($currentPrice * ($value / 100));
    }


    public function bulkDelete(array $ids): bool
    {
        return $this->model->whereIn('id', $ids)->delete();
    }
}
