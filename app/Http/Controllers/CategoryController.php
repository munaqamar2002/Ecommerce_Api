<?php

namespace App\Http\Controllers;

use App\Http\Resources\CategoryResource;
use App\Models\Category;
use HMsoft\Cms\Facades\CmsResponse;
use HMsoft\Cms\Services\Filters\AutoFilterAndSortService;
use HMsoft\Cms\Http\Controllers\Api\CategoryController as CmsCategoryController;
use HMsoft\Cms\Models\Shared\Category as SharedCategory;
use HMsoft\Cms\Repositories\Contracts\CategoryRepositoryInterface;
use Illuminate\Http\Request;

class CategoryController extends CmsCategoryController
{
    public function __construct(
        private readonly CategoryRepositoryInterface $repository
    ) {
        parent::__construct($repository);
    }

    public function index(Request $request)
    {
        $results = AutoFilterAndSortService::dynamicSearchFromRequest(
            model: Category::class,
            cacheDuration: 0,
            extraOperation: function (\Illuminate\Database\Eloquent\Builder &$query) use ($request) {
                $query->ofType($request->route('type'));
                $query->with([
                    'translations',
                    'attributes',
                    'attributes.translations',
                    'attributes.options',
                    'attributes.options.translations',
                    'children',
                    'children.translations',
                    'slider_data.translations'
                ]);
            },
        );

        $data = collect($results['data'])->map(function ($item) {
            return (new CategoryResource($item))->withFields(request()->get('fields'))->toArray(request());
        })->all();

        return CmsResponse::success(
            data: $data,
            pagination: $results['pagination']
        );
    }

    public function indexWithAttributes(Request $request)
    {
        $results = AutoFilterAndSortService::dynamicSearchFromRequest(
            model: Category::class,
            cacheDuration: 0,
            extraOperation: function (\Illuminate\Database\Eloquent\Builder &$query) use ($request) {
                $query->ofType($request->route('type'));
                $query->with([
                    'translations',
                    'attributes',
                    'attributes.translations',
                    'attributes.options',
                    'attributes.options.translations',
                    'slider_data.translations'
                ]);
            },
        );

        $data = collect($results['data'])->map(function ($item) {
            return (new CategoryResource($item))->withFields(request()->get('fields'))->toArray(request());
        })->all();

        return CmsResponse::success(
            data: $data,
            pagination: $results['pagination']
        );
    }

    public function show(SharedCategory $category)
    {
        $category = $this->repository->show($category);
        $category->load([
            'children',
            'children.translations',
            'attributes',
            'attributes.translations',
            'attributes.options',
            'attributes.options.translations',
            'slider_data.translations'
        ]);
        return CmsResponse::success(
            data: (new CategoryResource($category))->withFields(request()->get('fields'))->toArray(request())
        );
    }
}
