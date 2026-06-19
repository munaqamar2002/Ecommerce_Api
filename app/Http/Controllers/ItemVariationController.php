<?php

namespace App\Http\Controllers;

use App\Http\Resources\ItemVariationResource;
use App\Models\Item\Item;
use App\Models\Item\ItemVariation;
use App\Repositories\Contracts\ItemVariationRepositoryInterface;
use HMsoft\Cms\Http\Requests\Shop\Variations\StoreItemVariationRequest;
use HMsoft\Cms\Facades\CmsResponse;
use HMsoft\Cms\Services\Filters\AutoFilterAndSortService;
use Illuminate\Http\Request;

class ItemVariationController extends Controller
{
    public function __construct(
        private readonly ItemVariationRepositoryInterface $repository
    ) {}

    /**
     * عرض كافة التنويعات لمنتج معين
     */
    public function index(Request $request, Item $item)
    {
        // $this->authorize('viewAny', [ItemVariation::class, $item]);


        $result = AutoFilterAndSortService::dynamicSearchFromRequest(
            model: ItemVariation::class,
            filters: [],
            sorting: [],
            globalFilter: "",
            extraOperation: function (\Illuminate\Database\Eloquent\Builder &$query, $option) use ($item) {
                $query->where('item_id', $item->id);
                $query->with(['attributeOptions.translations', 'attributeOptions.attribute.translations', 'media']);
            },
        );
        // $variations = $item->variations()
        //     ->with(['attributeOptions.translations', 'attributeOptions.attribute.translations', 'media'])
        //     ->get();

        $result['data'] = collect($result['data'])->map(function ($item) use ($request) {
            return (new ItemVariationResource($item))->withFields(request()->get('fields'))->toArray(request());
        })->all();

        return  CmsResponse::success(
            data: $result['data'],
            pagination: $result['pagination'],
        );
    }

    /**
     * إضافة تنويعة جديدة
     */
    public function store(StoreItemVariationRequest $request, Item $item)
    {
        // $this->authorize('create', ItemVariation::class);

        $variation = $this->repository->store($item, $request->validated());

        return  CmsResponse::success(
            message: __('cms.messages.added_successfully'),
            data: (new ItemVariationResource($variation))->withFields(request()->get('fields'))->toArray(request())
        );
    }

    /**
     * عرض تفاصيل تنويعة واحدة
     */
    public function show(Item $item, ItemVariation $variation)
    {
        $this->ensureOwnership($item, $variation);

        $variation->load(['attributeOptions.translations', 'attributeOptions.attribute.translations', 'media']);

        return  CmsResponse::success(
            data: (new ItemVariationResource($variation))->withFields(request()->get('fields'))->toArray(request())
        );
    }

    /**
     * تحديث تنويعة
     */
    public function update(UpdateItemVariationRequest $request, Item $item, ItemVariation $variation)
    {
        $this->ensureOwnership($item, $variation);

        // $this->authorize('update', $variation);

        $updatedVariation = $this->repository->update($variation, $request->validated());

        return  CmsResponse::success(
            message: __('cms.messages.updated_successfully'),
            data: (new ItemVariationResource($updatedVariation))->withFields(request()->get('fields'))->toArray(request())
        );
    }

    /**
     * حذف تنويعة
     */
    public function destroy(Item $item, ItemVariation $variation)
    {
        $this->ensureOwnership($item, $variation);

        // $this->authorize('delete', $variation);

        $this->repository->delete($variation);

        return  CmsResponse::success(
            message: __('cms.messages.deleted_successfully')
        );
    }

    /**
     * التحقق من تبعية الـ Variation للـ Item
     */
    private function ensureOwnership(Item $item, ItemVariation $variation): void
    {
        if ($variation->item_id !== $item->id) {
            abort(404);
        }
    }
}
