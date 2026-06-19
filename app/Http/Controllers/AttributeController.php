<?php

namespace App\Http\Controllers;

use HMsoft\Cms\Services\Filters\AutoFilterAndSortService;
use HMsoft\Cms\Http\Controllers\Api\AttributeController as CmsAttributeController;
use HMsoft\Cms\Http\Resources\Api\AttributeResource;
use HMsoft\Cms\Models\Shared\Attribute;
use HMsoft\Cms\Facades\CmsResponse;
use Illuminate\Http\Request;

class AttributeController extends CmsAttributeController
{

    public function index(Request $request)
    {

        $scope = request()->route('scope');


        // This logic is preserved from your preferred pattern
        $result = AutoFilterAndSortService::dynamicSearchFromRequest(
            model: Attribute::class,
            extraOperation: function (\Illuminate\Database\Eloquent\Builder &$query) use ($scope) {
                $query->ofScope($scope);
                $query->with([
                    'translations',
                    'options.translations',
                    'categories.translations'
                ]);
            },
        );

        $result['data'] = collect($result['data'])->map(function ($item) {
            return resolve(AttributeResource::class, ['resource' => $item])->withFields(request()->get('fields'));
        })->all();

        return CmsResponse::success(
            data: $result['data'],
            pagination: $result['pagination'],
        );
    }
}
