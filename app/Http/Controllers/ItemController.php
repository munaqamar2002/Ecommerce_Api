<?php

namespace App\Http\Controllers;

use App\Http\Requests\Item\AttachDownloadsRequest;
use App\Http\Requests\Item\StoreItemRequest;
use App\Http\Requests\Item\UpdateAllItemRequest;
use App\Http\Requests\Item\UpdateItemRequest;
use App\Http\Requests\Item\UpdatePricesRequest;
use App\Http\Resources\ItemResource;
use App\Models\Item\Item;
use App\Repositories\Contracts\ItemRepositoryInterface;
use HMsoft\Cms\Facades\CmsResponse;
use HMsoft\Cms\Models\Slider\Slider;
use HMsoft\Cms\Repositories\Contracts\SliderRepositoryInterface;
use HMsoft\Cms\Services\Filters\AutoFilterAndSortService;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use App\Enums\{NotificationTypeEnum, ResourceTypeEnum};
use App\Services\AppNotificationService;
use Illuminate\Support\Facades\Log;

use function Laravel\Prompts\info;

class ItemController extends Controller
{
    public function __construct(
        private readonly ItemRepositoryInterface $repo,
        private readonly SliderRepositoryInterface $sliderRepo,
    ) {}


    // public static function loadRelationships(string  $prefix, $currentUser, $currentUserIsAdmin): array
    // {
    //     return [
    //         $prefix . 'translations',
    //         $prefix . 'cmsMedia.translations',
    //         $prefix . 'categories.translations',
    //         $prefix . 'attributeValues.attribute.translations',
    //         $prefix . 'attributeValues.attribute.options.translations',
    //         // $prefix . 'attributeValues.selectedOptions.option.translations',
    //         $prefix . 'brand.translations',
    //         $prefix . 'slider_data.translations',
    //         $prefix . 'relationships.relatedItem.translations',
    //         $prefix . 'category.translations',
    //         $prefix . 'bundleComponents.childItem.translations',
    //         $prefix . 'bundleComponents.childItem.cmsMedia',
    //         $prefix . 'tieredPrices' => function ($q) use ($currentUser, $currentUserIsAdmin) {
    //             if ($currentUserIsAdmin) {
    //                 return;
    //             }
    //             if ($currentUser && $currentUser->price_category_id) {
    //                 $q->where('price_category_id', $currentUser->price_category_id);
    //             } else {
    //                 $q->whereNull('id');
    //             }
    //         },
    //         $prefix . 'tieredPrices.priceCategory.translations',
    //     ];
    // }
    
     public static function loadRelationships(string  $prefix, $currentUser, $currentUserIsAdmin): array
    {
        return [
            $prefix . 'translations',
            $prefix . 'cmsMedia.translations',
            $prefix . 'categories.translations',
            $prefix . 'attributeValues.attribute.translations',
            $prefix . 'attributeValues.attribute.options.translations',
            $prefix . 'attributeValues.selectedOptions.option.translations',
            // $prefix . 'attributeValues.selectedOptions.option.translations',
            $prefix . 'brand.translations',
            $prefix . 'slider_data.translations',
            $prefix . 'relationships.relatedItem.translations',
            $prefix . 'category.translations',
            $prefix . 'bundleComponents.childItem.translations',
            $prefix . 'bundleComponents.childItem.cmsMedia',
            $prefix . 'tieredPrices' => function ($q) use ($currentUser, $currentUserIsAdmin) {
                if ($currentUserIsAdmin) {
                    return;
                }
                if ($currentUser && $currentUser->price_category_id) {
                    $q->where('price_category_id', $currentUser->price_category_id);
                } else {
                    $q->whereNull('id');
                }
            },
            $prefix . 'tieredPrices.priceCategory.translations',
        ];
    }

    /**
     * Display a listing of the items.
     */
    public function index(Request $request)
    {

        $hasCustomSorting = !empty($request->input('sorting'));
        $categoryIdFromUrl = $request->input('category_id');

        $currentUserIsAdmin = $request->isDashboardAndAdmin();
        $currentUser = $request->user();

        if ($request->header('debug', false) == "true") {
        }


        $result = AutoFilterAndSortService::dynamicSearchFromRequest(
            model: resolve(Item::class),
            customFilterHandlers: [
                'category_ids' => function ($query, $filter) use ($currentUserIsAdmin, $hasCustomSorting) {
                    $operator = $filter->filterFns;
                    $value = $filter->value;

                    if ($operator === \HMsoft\Cms\Enums\FilterFnsEnum::isNull) {
                        $query->whereDoesntHave('categories');
                        return;
                    }
                    if ($operator === \HMsoft\Cms\Enums\FilterFnsEnum::notIsNull) {
                        $query->whereHas('categories');
                        return;
                    }

                    $categoryIds = is_array($value) ? $value : [$value];

                    $allTargetIds = collect($categoryIds);
                    if (!$currentUserIsAdmin) {
                        foreach ($categoryIds as $cId) {
                            $descendantIds = \App\Models\Category::where('parents_id', 'LIKE', '%,' . $cId . ',%')->pluck('id');
                            $allTargetIds = $allTargetIds->merge($descendantIds);
                        }
                    }
                    $finalIds = $allTargetIds->unique()->toArray();

                    switch ($operator) {

                        case \HMsoft\Cms\Enums\FilterFnsEnum::equals:
                        case \HMsoft\Cms\Enums\FilterFnsEnum::in:
                            $query->whereHas('categories', function ($q) use ($finalIds) {
                                $q->whereIn('categories.id', $finalIds);
                            });

                            if (!$hasCustomSorting && count($categoryIds) === 1 && !$currentUserIsAdmin) {
                                $singleCategoryId = $categoryIds[0];
                                $query->orderByRaw("
                                    (SELECT MIN(CASE WHEN category_id = ? THEN 0 ELSE 1 END)
                                     FROM categorizables
                                     WHERE owner_id = items.id AND owner_type = ?) ASC
                                ", [$singleCategoryId, 'items']);
                            }
                            break;

                        case \HMsoft\Cms\Enums\FilterFnsEnum::notEquals:
                        case \HMsoft\Cms\Enums\FilterFnsEnum::notIn:
                            $query->whereDoesntHave('categories', function ($q) use ($finalIds) {
                                $q->whereIn('categories.id', $finalIds);
                            });
                            break;

                        default:
                            $query->whereHas('categories', function ($q) use ($filter) {
                                $tempFilter = clone $filter;
                                $tempFilter->id = 'categories.id';
                                $tempFilter->buildQueryWhereStatment($q, $tempFilter, null, true);
                            });
                            break;
                    }
                }
            ],
            extraOperation: function (\Illuminate\Database\Eloquent\Builder &$query) use ($hasCustomSorting, $categoryIdFromUrl, $currentUser, $currentUserIsAdmin) {
                if (!$currentUserIsAdmin) {
                    // check  from_time  to_time  condition
                    $query->scopes(['activeInPeriod']);
                }

                // if (!$hasCustomSorting && !$categoryIdFromUrl && !request()->has('filters')) {
                if (!$hasCustomSorting) {
                    $query->orderBy('items.created_at', 'DESC');
                }


                $relationships = self::loadRelationships('', $currentUser, $currentUserIsAdmin);
                $bundleRelations = self::loadRelationships('bundleComponents.childItem.', $currentUser, $currentUserIsAdmin);
                $relatedRelations = self::loadRelationships('relationships.relatedItem.', $currentUser, $currentUserIsAdmin);
                // $query->with($childItemRelationships);
                $query->with(array_merge($relationships, $bundleRelations, $relatedRelations));
                $query->withAvg('ratings', 'rating')
                    ->withCount('ratings')
                    ->with(['userRating']);
            },
        );

        $result['data'] = collect($result['data'])->map(function ($item) {
            return (new ItemResource($item))->withFields(request()->get('fields'))->toArray(request());
        })->all();

        return  CmsResponse::success(
            data: $result['data'],
            pagination: $result['pagination'],
        );
    }


    /**
     * Display the specified item.
     */
    public function show(Request $request, Item $item)
    {

        $currentUser = $request->user();
        $currentUserIsAdmin = $currentUser && $currentUser->type == 'admin';
        if (!$currentUserIsAdmin && !$item->isInActiveInPeriod()) {
            return  CmsResponse::error(
                message: __('cms.messages.item_not_active_in_period'),
                state: 400,
            );
        }
        $item = $this->repo->show($item);;

        $relationships = self::loadRelationships('', $currentUser, $currentUserIsAdmin);
        $childItemRelationships = self::loadRelationships('bundleComponents.childItem.', $currentUser, $currentUserIsAdmin);

        $item->load([
            'similarItems' => function ($query) use ($item, $currentUser, $currentUserIsAdmin) {
                $query->where('id', '!=', $item->id);
                $similarItemsRelationships = self::loadRelationships('similarItems.', $currentUser, $currentUserIsAdmin);
                $query->with($similarItemsRelationships);
            }
        ]);




        $item->load($relationships);
        $item->load($childItemRelationships);
        $item->loadAvg('ratings', 'rating')
            ->loadCount('ratings')
            ->load('userRating');

        return  CmsResponse::success(data: (new ItemResource($item))->withFields(request()->get('fields'))->toArray(request()));
    }



    /**
     * Store a newly created item in storage.
     */
    public function store(StoreItemRequest $request, AppNotificationService $notifier)
    {


        $validatedData = $request->validated();

        $itemData = Arr::except($validatedData, 'slider_data');
        $item = $this->repo->store($itemData);

        $sliderData = $request->get('slider_data') ?? null;
        $resourceType = $item->getMorphClass();

        if ($sliderData) {
            $sliderData['resource_id'] = $item->id;
            $sliderData['resource_type'] = $resourceType;
            $this->sliderRepo->store($sliderData);
        }

        try {
            if ($item->type === 'bundled') {

                $bundleName = $item->translations()->value('title') ?? 'عرض جديد';

                $notifier->sendBroadcast(
                    title: ' متوفر عرض جديد 🎁',
                    body: "{$bundleName} متوفر الان",
                    type: NotificationTypeEnum::BUNDLED->value,
                    extraData: [
                        'is_bundle' => true
                    ],
                    resourceId: $item->id,
                    resourceType: ResourceTypeEnum::BUNDLED->value
                );
            }
        } catch (\Exception $e) {
            Log::error("Failed to send broadcast notification for new bundle: " . $e->getMessage());
        }

        return  CmsResponse::success(
            message: __('cms.messages.added_successfully'), // Use your translation helper
            data: (new ItemResource($this->repo->show($item)))->withFields(request()->get('fields'))->toArray(request()),
        );
    }

    /**
     * Update the specified item in storage.
     */
    public function update(UpdateItemRequest $request, Item $item)
    {

        $validatedData = $request->validated();


        $itemData = Arr::except($validatedData, 'slider_data');

        $currentUser = $request->user();
        $currentUserIsAdmin = $currentUser && $currentUser->type == 'admin';


        $updatedItem = $this->repo->update($item, $itemData);

        $sliderData = $request->get('slider_data') ?? null;
        $resourceType = $item->getMorphClass();

        if ($sliderData) {
            $sliderData['resource_id'] = $item->id;
            $sliderData['resource_type'] = $resourceType;

            $slider = Slider::where('resource_id', $item->id)
                ->where('resource_type', $resourceType)
                ->first();
            if ($slider) {
                $this->sliderRepo->update($slider, $sliderData);
            } else {
                $this->sliderRepo->store($sliderData);
            }
        } else {
            Slider::where('resource_id', $item->id)
                ->where('resource_type', $resourceType)
                ->delete();
        }


        $relationships = self::loadRelationships('', $currentUser, $currentUserIsAdmin);
        $childItemRelationships = self::loadRelationships('bundleComponents.childItem.', $currentUser, $currentUserIsAdmin);

        $updatedItem->load($relationships);
        $updatedItem->load($childItemRelationships);
        return  CmsResponse::success(
            message: __('cms.messages.updated_successfully'),
            data: (new ItemResource($updatedItem))->withFields(request()->get('fields'))->toArray(request())
        );
    }

    /**
     * Update multiple items.
     */
    public function updateAll(UpdateAllItemRequest $request)
    {
        $updatedItems = [];
        foreach ($request->all() as $itemData) {
            if (isset($itemData['id'])) {
                $item = Item::findOrFail($itemData['id']);
                $updatedItems[] = $this->repo->update($item, $itemData);
            }
        }

        return  CmsResponse::success(
            message: __('cms.messages.updated_successfully'),
            data: collect($updatedItems)->map(function ($item) {
                return (new ItemResource($item))->withFields(request()->get('fields'))->toArray(request());
            })->all(),
        );
    }

    /**
     * Remove the specified item from storage.
     */
    public function destroy(Item $item)
    {
        $this->repo->delete($item);
        return  CmsResponse::success(
            message: __('cms.messages.deleted_successfully'),
        );
    }

    /**
     * قم بربط ملفات التحميل بمنتج معين
     *
     * @param Request $request
     * @param Item $item
     */
    public function attachDownloads(AttachDownloadsRequest $request, Item $item)
    {
        $this->repo->attachDownloads($item, $request->input('download_item_ids', []));

        return  CmsResponse::success(
            message: __('cms.messages.updated_successfully'),
        );
    }


    /**
     * رفع الأيقونة الأساسية للقطعة
     */
    public function uploadIcon(Request $request, Item $item)
    {
        $validated = $request->validate([
            'icon' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
            'delete_icon' => 'nullable|boolean',
        ]);

        $updatedItem = $this->repo->syncIcon(
            $item,
            $request->file('icon'),
            delete: $request->boolean('delete_icon')
        );

        $message = $request->boolean('delete_icon')
            ? 'cms.messages.image_deleted_successfully'
            : 'cms.messages.image_updated_successfully';

        return CmsResponse::success(
            message: __($message),
            data: (new ItemResource($updatedItem))->withFields(request()->get('fields'))->toArray(request())
        );
    }

    public function updatePrices(UpdatePricesRequest $request)
    {
        $this->repo->bulkUpdatePrices($request->validated());

        return CmsResponse::success(
            message: __('cms.messages.updated_successfully')
        );
    }


    public function bulkDelete(Request $request)
    {
        $request->validate([
            'ids'   => 'required|array',
            'ids.*' => 'exists:items,id'
        ]);

        $deleted = $this->repo->bulkDelete($request->ids);

        if ($deleted) {
            return CmsResponse::success(message: __('cms.messages.deleted_successfully'));
        }

        return CmsResponse::error(message: __('cms.messages.error_occurred'), state: 422);
    }
}
