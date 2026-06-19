<?php

namespace App\Http\Controllers;

use App\Http\Requests\Addons\StoreItemAddonRequest;
use App\Http\Requests\Addons\UpdateItemAddonRequest;
use App\Http\Resources\ItemAddonResource;
use App\Models\Item\Item;
use App\Models\Item\ItemAddon;
use App\Repositories\Contracts\ItemAddonRepositoryInterface;
use HMsoft\Cms\Facades\CmsResponse;
use HMsoft\Cms\Services\Filters\AutoFilterAndSortService;
use Illuminate\Http\Request;

class ItemAddonController extends Controller
{
    public function __construct(
        private readonly ItemAddonRepositoryInterface $repository
    ) {}

    /**
     * جلب كافة الإضافات التابعة لمنتج معين
     */
    public function index(Request $request, Item $item)
    {
        // // يمكنك إضافة صلاحيات هنا
        // // $this->authorize('viewAny', [ItemAddon::class, $item]);

        // $addons = $item->addons()
        //     ->with(['translations', 'options.translations'])
        //     ->orderBy('sort_number')
        //     ->get();

        $result = AutoFilterAndSortService::dynamicSearchFromRequest(
            model: ItemAddon::class,
            filters: [],
            sorting: [],
            globalFilter: "",
            extraOperation: function (\Illuminate\Database\Eloquent\Builder &$query, $option) use ($item) {
                $query->where('item_id', $item->id);
                $query->with(['translations', 'options.translations']);
            },
        );
        $result['data'] = collect($result['data'])->map(function ($item) use ($request) {
            return (new ItemAddonResource($item))->withFields(request()->get('fields'))->toArray(request());
        })->all();

        return  CmsResponse::success(
            data: $result['data'],
            pagination: $result['pagination'],
        );


        return  CmsResponse::success(
            data: ItemAddonResource::collection($addons)
        );
    }

    /**
     * إضافة جديد للمنتج
     */
    public function store(StoreItemAddonRequest $request, Item $item)
    {
        // $this->authorize('create', ItemAddon::class);

        $addon = $this->repository->store($item, $request->validated());

        return  CmsResponse::success(
            message: __('cms.messages.added_successfully'), // تأكد من وجود مفتاح الترجمة هذا أو استخدم 'Saved successfully'
            data: (new ItemAddonResource($addon))->withFields(request()->get('fields'))->toArray(request())
        );
    }

    /**
     * عرض تفاصيل إضافة واحدة
     */
    public function show(Item $item, ItemAddon $addon)
    {
        $this->ensureOwnership($item, $addon);

        $addon->load(['translations', 'options.translations']);

        return  CmsResponse::success(
            data: (new ItemAddonResource($addon))->withFields(request()->get('fields'))->toArray(request())
        );
    }

    /**
     * تعديل إضافة موجودة
     */
    public function update(UpdateItemAddonRequest $request, Item $item, ItemAddon $addon)
    {
        $this->ensureOwnership($item, $addon);

        // $this->authorize('update', $addon);

        $updatedAddon = $this->repository->update($addon, $request->validated());

        return  CmsResponse::success(
            message: __('cms.messages.updated_successfully'),
            data: (new ItemAddonResource($updatedAddon))->withFields(request()->get('fields'))->toArray(request())
        );
    }

    /**
     * حذف إضافة
     */
    public function destroy(Item $item, ItemAddon $addon)
    {
        $this->ensureOwnership($item, $addon);

        // $this->authorize('delete', $addon);

        $this->repository->delete($addon);

        return  CmsResponse::success(
            message: __('cms.messages.deleted_successfully')
        );
    }

    /**
     * التأكد من أن الإضافة تابعة للمنتج الممرر في الرابط
     * (Nested Resource Security)
     */
    private function ensureOwnership(Item $item, ItemAddon $addon): void
    {
        if ($addon->item_id !== $item->id) {
            abort(404);
        }
    }
}
