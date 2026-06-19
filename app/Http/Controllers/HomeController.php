<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use HMsoft\Cms\Services\Filters\AutoFilterAndSortService;
use HMsoft\Cms\Data\ColumnFilterData;
use HMsoft\Cms\Enums\FilterFnsEnum;
use HMsoft\Cms\Enums\PaginationFormateEnum;
use HMsoft\Cms\Facades\CmsResponse;

use App\Models\Item\Item;
use App\Models\Brand\Brand;
use HMsoft\Cms\Models\Slider\Slider;

use App\Http\Resources\ItemResource;
use App\Http\Resources\CategoryResource;
use App\Http\Resources\BrandResource;
use App\Http\Resources\PromotionRuleResource;
use App\Models\Category;
use App\Models\Promotion\PromotionRule;
use HMsoft\Cms\Http\Resources\Api\SliderResource;

class HomeController extends Controller
{
    public function index(Request $request)
    {

        $currentUser = $request->user();
        // $currentUserIsAdmin = $currentUser && $currentUser->type == 'admin';
        $currentUserIsAdmin = $request->isDashboardAndAdmin();

        $categoriesFields = $request->input('categories_fields', null);
        $categoriesPerPage = $request->input('categories_perPage', $request->input('categories_per_page', $request->input('categories_limit', 5)));

        $homeCategoriesFields = $request->input('home_categories_fields', null);
        $homeCategoriesPerPage = $request->input('home_categories_perPage', $request->input('categories_per_page', $request->input('categories_limit', 5)));


        $brandsFields = $request->input('brands_fields', null);
        $brandsPerPage = $request->input('brands_perPage', $request->input('brands_per_page', $request->input('brands_limit', 5)));

        $itemFields = $request->input('item_fields', null);
        $itemsPerPage = $request->input('item_perPage', $request->input('item_per_page', $request->input('item_limit', 5)));

        $slidersFields = $request->input('sliders_fields', null);
        $slidersPerPage = $request->input('sliders_perPage', $request->input('sliders_per_page', $request->input('sliders_limit', 5)));

        $promotionsFields = $request->input('promotions_fields', null);
        $promotionsPerPage = $request->input('promotions_perPage', $request->input('promotions_per_page', $request->input('promotions_limit', 5)));

        $itemWithRelations = ItemController::loadRelationships('', $currentUser, $currentUserIsAdmin);

        // ==========================================================
        // 1. السلايدر (Sliders)
        // ==========================================================
        $slidersFilters = collect([new ColumnFilterData('is_active', 1, FilterFnsEnum::equals)]);
        $slidersRes = (is_null($slidersFields)) ?
            [
                'data' => [],
                'pagination' => null,
            ]
            :
            AutoFilterAndSortService::dynamicSearchFromRequest(
                model: Slider::class,
                columns: $slidersFields,
                perPage: $slidersPerPage,
                page: 1,
                filters: $slidersFilters,
                paginationFormate: PaginationFormateEnum::separated,
                extraOperation: function ($query) {
                    $query->with([
                        'translations'
                    ]);
                }
            );



        $promotionsFilters = collect([new ColumnFilterData('is_active', 1, FilterFnsEnum::equals)]);
        $promotionsRes =  (is_null($promotionsFields)) ?
            [
                'data' => [],
                'pagination' => null,
            ]
            : AutoFilterAndSortService::dynamicSearchFromRequest(
                model: PromotionRule::class,
                columns: $promotionsFields,
                perPage: $promotionsPerPage,
                page: 1,
                filters: $promotionsFilters,
                paginationFormate: PaginationFormateEnum::separated,
                extraOperation: function ($query) {
                    $query->with([
                        'translations'
                    ]);
                }
            );

        // ==========================================================
        // 2. الأقسام (Categories)
        // ==========================================================
        $categoriesFilters = collect([
            new ColumnFilterData('type', 'items', FilterFnsEnum::equals),
            new ColumnFilterData('is_active', 1, FilterFnsEnum::equals),
        ]);
        $categoriesRes = (is_null($categoriesFields)) ?
            [
                'data' => [],
                'pagination' => null,
            ]
            : AutoFilterAndSortService::dynamicSearchFromRequest(
                model: Category::class,
                columns: $categoriesFields,
                perPage: $categoriesPerPage,
                page: 1,
                filters: $categoriesFilters,
                extraOperation: function ($query) {
                    $query->whereNull('parent_id');
                    $query->with([
                        'translations',
                        'attributes',
                        'attributes.translations',
                        'attributes.options',
                        'attributes.options.translations',
                        'children',
                        'children.translations',
                    ]);
                },
                paginationFormate: PaginationFormateEnum::separated
            );

        $homeCategoriesFilters = collect([
            new ColumnFilterData('type', 'items', FilterFnsEnum::equals),
            new ColumnFilterData('is_active', 1, FilterFnsEnum::equals),
        ]);
        $homeCategoriesRes = (is_null($homeCategoriesFields)) ?
            [
                'data' => [],
                'pagination' => null,
            ]
            : AutoFilterAndSortService::dynamicSearchFromRequest(
                model: Category::class,
                columns: $homeCategoriesFields,
                perPage: $homeCategoriesPerPage,
                page: 1,
                filters: $homeCategoriesFilters,
                extraOperation: function ($query) use ($itemsPerPage) {
                    $query->with([
                        'translations',
                        'items' => function ($itemQuery) use ($itemsPerPage) {
                            $itemQuery->with(['brand.translations', 'translations']);
                            $itemQuery->where('is_active', 1)->limit($itemsPerPage);
                        }
                    ]);
                },
                paginationFormate: PaginationFormateEnum::separated
            );

        // ==========================================================
        // 3. الماركات (Brands)
        // ==========================================================
        $brandsFilters = collect([
            new ColumnFilterData('is_active', 1, FilterFnsEnum::equals),
        ]);
        $brandsRes =  (is_null($brandsFields)) ?
            [
                'data' => [],
                'pagination' => null,
            ]
            : AutoFilterAndSortService::dynamicSearchFromRequest(
                model: Brand::class,
                columns: $brandsFields,
                perPage: $brandsPerPage,
                page: 1,
                filters: $brandsFilters,
                extraOperation: function ($query) use ($currentUserIsAdmin) {
                    $query->with([
                        'translations'
                    ]);
                    $query->withCount([
                        'items' => function ($q) use ($currentUserIsAdmin) {
                            if (!$currentUserIsAdmin) {
                                $q->activeInPeriod();
                            }
                        }
                    ]);
                },
                paginationFormate: PaginationFormateEnum::separated
            );

        // ==========================================================
        // 3. المنتجات المميزة (Featured)
        // ==========================================================
        $featuredFilters = collect([new ColumnFilterData('is_featured', 1, FilterFnsEnum::equals)]);

        $featuredRes =  (is_null($itemFields)) ?
            [
                'data' => [],
                'pagination' => null,
            ]
            : AutoFilterAndSortService::dynamicSearchFromRequest(
                model: Item::class,
                columns: $itemFields,
                perPage: $itemsPerPage,
                page: 1,
                filters: $featuredFilters,
                paginationFormate: PaginationFormateEnum::separated,
                extraOperation: function ($query) use ($itemWithRelations, $currentUserIsAdmin) {
                    if (!$currentUserIsAdmin) {
                        $query->scopes(['activeInPeriod']);
                    }
                    $query->with(
                        $itemWithRelations
                    );
                }
            );

        // ==========================================================
        // 4. المنتجات الأكثر مبيعاً (Best Selling)
        // ==========================================================
        $bestSellingFilters = collect([new ColumnFilterData('is_best_selling', 1, FilterFnsEnum::equals)]);

        $bestSellingRes = (is_null($itemFields)) ?
            [
                'data' => [],
                'pagination' => null,
            ]
            : AutoFilterAndSortService::dynamicSearchFromRequest(
                model: Item::class,
                columns: $itemFields,
                perPage: $itemsPerPage,
                page: 1,
                filters: $bestSellingFilters,
                paginationFormate: PaginationFormateEnum::separated,
                extraOperation: function ($query) use ($itemWithRelations, $currentUserIsAdmin) {
                    if (!$currentUserIsAdmin) {
                        $query->scopes(['activeInPeriod']);
                    }
                    $query->with(
                        $itemWithRelations
                    );
                }
            );

        $bestRecentFilters = collect([new ColumnFilterData('is_resent', 1, FilterFnsEnum::equals)]);

        $bestRecentRes = (is_null($itemFields)) ?
            [
                'data' => [],
                'pagination' => null,
            ]
            : AutoFilterAndSortService::dynamicSearchFromRequest(
                model: Item::class,
                columns: $itemFields,
                perPage: $itemsPerPage,
                page: 1,
                filters: $bestRecentFilters,
                paginationFormate: PaginationFormateEnum::separated,
                extraOperation: function ($query) use ($itemWithRelations, $currentUserIsAdmin) {
                    if (!$currentUserIsAdmin) {
                        $query->scopes(['activeInPeriod']);
                    }
                    $query->with(
                        $itemWithRelations
                    );
                }
            );


        $bundledFilters = collect([new ColumnFilterData('type', 'bundled', FilterFnsEnum::equals)]);

        $bundledRes = (is_null($itemFields)) ?
            [
                'data' => [],
                'pagination' => null,
            ]
            : AutoFilterAndSortService::dynamicSearchFromRequest(
                model: Item::class,
                columns: $itemFields,
                perPage: $itemsPerPage,
                page: 1,
                filters: $bundledFilters,
                paginationFormate: PaginationFormateEnum::separated,
                extraOperation: function ($query) use ($itemWithRelations, $currentUserIsAdmin) {
                    if (!$currentUserIsAdmin) {
                        $query->scopes(['activeInPeriod']);
                    }
                    $query->with(
                        $itemWithRelations
                    );
                }
            );

        return CmsResponse::success(
            data: [
                'sliders' => $this->formatResource(
                    SliderResource::class,
                    $slidersRes['data'],
                    $request->input(
                        'sliders_fields',
                        $slidersFields
                    )
                ),

                'categories' => $this->formatResource(
                    CategoryResource::class,
                    $categoriesRes['data'],
                    $categoriesFields
                ),
                'home_categories' => $this->formatResource(
                    CategoryResource::class,
                    $homeCategoriesRes['data'],
                    $homeCategoriesFields
                ),
                'brands' => $this->formatResource(
                    BrandResource::class,
                    $brandsRes['data'],
                    $brandsFields
                ),
                'featured_products' => $this->formatResource(
                    ItemResource::class,
                    $featuredRes['data'],
                    $itemFields
                ),
                'best_selling_products' => $this->formatResource(
                    ItemResource::class,
                    $bestSellingRes['data'],
                    $itemFields
                ),
                'recent_products' => $this->formatResource(
                    ItemResource::class,
                    $bestRecentRes['data'],
                    $itemFields
                ),
                'bundled_products' => $this->formatResource(
                    ItemResource::class,
                    $bundledRes['data'],
                    $itemFields
                ),
                'promotions' => $this->formatResource(
                    PromotionRuleResource::class,
                    $promotionsRes['data'],
                    $promotionsFields
                )
            ],
            with: [
                'extra_data' => [
                    'sliders' => $slidersRes['pagination'],
                    'categories' => $categoriesRes['pagination'],
                    'home_categories' => $homeCategoriesRes['pagination'],
                    'brands' => $brandsRes['pagination'],
                    'featured_products' => $featuredRes['pagination'],
                    'best_selling_products' => $bestSellingRes['pagination'],
                    'recent_products' => $bestRecentRes['pagination'],
                    'bundled_products' => $bundledRes['pagination'],
                    'promotions_products' => $promotionsRes['pagination'],
                ],
            ],
        );
    }

    /**
     * دالة مساعدة لتمرير البيانات عبر الـ Resource وتطبيق الفلترة العميقة
     */
    private function formatResource($resourceClass, $dataCollection, $fields)
    {
        return collect($dataCollection)->map(function ($model) use ($resourceClass, $fields) {
            return (new $resourceClass($model))
                ->withFields($fields)
                ->resolve();
        });
    }
}
