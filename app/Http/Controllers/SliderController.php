<?php

namespace App\Http\Controllers;

use HMsoft\Cms\Facades\CmsResponse;
use HMsoft\Cms\Http\Resources\Api\SliderResource;
use HMsoft\Cms\Services\Filters\AutoFilterAndSortService;
use HMsoft\Cms\Http\Controllers\Api\SliderController as HMSliderController;
use HMsoft\Cms\Models\Slider\Slider;
use HMsoft\Cms\Repositories\Contracts\SliderRepositoryInterface;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Http\Request;

class SliderController extends HMSliderController
{

    public function __construct(
        private readonly SliderRepositoryInterface $repository
    ) {
        parent::__construct($repository);
    }


    public function index(Request $request)
    {

        $currentUser = $request->user();
        $currentUserIsAdmin = $request->isDashboardAndAdmin();

        // dd($currentUserIsAdmin);
        $result = AutoFilterAndSortService::dynamicSearchFromRequest(
            model: resolve(Slider::class),
            extraOperation: function (\Illuminate\Database\Eloquent\Builder &$query) use ($currentUser, $currentUserIsAdmin) {
                if (!$currentUserIsAdmin) {
                    $query->scopes(['activeInPeriod']);
                    $query->whereHasMorph('resource', ['items', 'categories', 'brands', 'bundled'], function ($q, $type) {
                        $type = (new $type)->getMorphClass();
                        switch ($type) {
                            case "items":
                            case "bundled":
                                $q->scopes(['activeInPeriod']);
                                break;
                            case "categories":
                            case "brands":
                                $q->where('is_active', true);
                                break;
                        }
                    })->orWhereNull('resource_id');
                }
                $query->with([
                    'translations', // تحميل ترجمات السلايدر نفسه
                    'resource' => function (MorphTo $morphTo) use ($currentUser, $currentUserIsAdmin) {
                        // نحدد العلاقات الفرعية لكل نوع (Model) بشكل دقيق
                        $morphTo->morphWith([
                            // بالنسبة للمنتجات والباقات (Items / Bundled)
                            \App\Models\Item\Item::class => ItemController::loadRelationships('', $currentUser, $currentUserIsAdmin),

                            // بالنسبة للماركات (Brands)
                            \App\Models\Brand\Brand::class => ['translations'],

                            // بالنسبة للأقسام (Categories)
                            \HMsoft\Cms\Models\Shared\Category::class => ['translations'],
                        ]);
                    }
                ]);
                // $query->with(['translations']);
            },
        );

        $result['data'] = collect($result['data'])->map(function ($item) {
            return (new SliderResource($item))->withFields(request()->get('fields'));
            return $item;
        })->all();

        return CmsResponse::success(
            data: $result['data'],
            pagination: $result['pagination']
        );
    }


    public function show(Slider $slider)
    {
        $slider = $this->repository->show($slider);

        return CmsResponse::success(
            data: (new  SliderResource($slider))->withFields(request()->get('fields'))
        );
    }
}
