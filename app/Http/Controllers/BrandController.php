<?php

namespace App\Http\Controllers;

use App\Repositories\Contracts\BrandRepositoryInterface;
use App\Http\Requests\Brands\{StoreBrandRequest, UpdateBrandRequest, UpdateAllBrandRequest};
use App\Http\Resources\BrandResource;
use App\Models\Brand\Brand;
use HMsoft\Cms\Facades\CmsResponse;
use HMsoft\Cms\Services\Filters\AutoFilterAndSortService;
use App\Services\AppNotificationService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;
use App\Enums\{NotificationTypeEnum, ResourceTypeEnum};

class BrandController extends Controller
{

    public function __construct(
        private readonly BrandRepositoryInterface $repository
    ) {}

    public function index(Request $request)
    {
        $currentUserIsAdmin = $request->isDashboardAndAdmin();
        $result = AutoFilterAndSortService::dynamicSearchFromRequest(
            model: Brand::class,
            extraOperation: function (\Illuminate\Database\Eloquent\Builder &$query) use ($currentUserIsAdmin) {
                $query->with(['translations', 'slider_data.translations']);
                $query->withCount([
                    'items' => function ($q) use ($currentUserIsAdmin) {
                        if (!$currentUserIsAdmin) {
                            $q->activeInPeriod();
                        }
                    }
                ]);
                // $query->withCount('items', function ($query) use ($currentUserIsAdmin) {
                //     if (!$currentUserIsAdmin) {

                //         // $query->activeInPeriod();
                //     }
                // });
            },
        );

        $result['data'] = collect($result['data'])->map(function ($item) {
            return (new BrandResource($item))->withFields(request()->get('fields'))->toArray(request());
        })->all();

        return CmsResponse::success(
            data: $result['data'],
            pagination: $result['pagination']
        );
    }

    public function store(StoreBrandRequest $request, AppNotificationService $notifier)
    {
        $brand = $this->repository->store($request->validated());

        try {

            $brandName = $brand->translations()->value('name') ?? 'ماركة جديدة';

            $notifier->sendBroadcast(
                title: 'متوفر ماركة جديدة 🌟',
                body: "{$brandName} متوفر الان",
                type: NotificationTypeEnum::BROADCAST->value,
                extraData: [
                    'brand_id' => $brand->id,
                ],
                resourceId: $brand->id,
                resourceType: ResourceTypeEnum::BRAND->value
            );
        } catch (\Exception $e) {
            // Log the error so you can see it in storage/logs/laravel.log,
            // but don't fail the Brand creation request!
            Log::error("Failed to send broadcast notification for new brand: " . $e->getMessage());
        }

        return CmsResponse::success(
            message: __('cms.messages.added_successfully'),
            data: (new BrandResource($this->repository->show($brand)))->withFields(request()->get('fields'))->toArray(request()),
            code: Response::HTTP_CREATED
        );
    }

    public function show(Brand $brand)
    {
        $brand = $this->repository->show($brand);

        return CmsResponse::success(
            data: (new BrandResource($this->repository->show($brand)))->withFields(request()->get('fields'))->toArray(request())
        );
    }

    public function update(UpdateBrandRequest $request, Brand $brand)
    {
        $updatedBrand = $this->repository->update($brand, $request->validated());
        return CmsResponse::success(
            message: __('cms.messages.updated_successfully'),
            data: (new BrandResource($updatedBrand))->withFields(request()->get('fields'))->toArray(request())
        );
    }

    public function updateAll(UpdateAllBrandRequest $request)
    {
        $updatedBrands = [];
        foreach ($request->all() as $brandData) {
            if (isset($brandData['id'])) {
                $brand = Brand::findOrFail($brandData['id']);
                $updatedBrands[] = $this->repository->update($brand, $brandData);
            }
        }

        return CmsResponse::success(
            message: __('cms.messages.updated_successfully'),
            data: collect($updatedBrands)->map(function ($item) {
                return (new BrandResource($item))->withFields(request()->get('fields'))->toArray(request());
            })->all(),
        );
    }

    public function updateImage(Request $request, Brand $brand)
    {
        $rules = [
            'delete_image' => ['sometimes', 'boolean'],
        ];

        if ($request->hasFile('image')) {
            $rules['image'] = ['required', 'image', 'max:2048'];
        } elseif ($request->filled('image')) {
            $rules['image'] = ['required', 'string', 'max:255'];
        }

        $validated = $request->validate($rules);
        $updatedBrand = $this->repository->update($brand, $validated);

        return CmsResponse::success(
            message: __('cms.messages.image_updated_successfully'),
            data: (new BrandResource($updatedBrand))->withFields(request()->get('fields'))->toArray(request()),
        );
    }

    public function destroy(Brand $brand)
    {
        $this->repository->delete($brand);
        return CmsResponse::success(message: __('cms.messages.deleted_successfully'));
    }

    public function bulkDelete(Request $request)
    {
        $request->validate([
            'ids'   => 'required|array',
            'ids.*' => 'exists:brands,id'
        ]);

        $deleted = $this->repository->bulkDelete($request->ids);

        if ($deleted) {
            return CmsResponse::success(message: __('cms.messages.deleted_successfully'));
        }

        return CmsResponse::error(message: __('cms.messages.error_occurred'), state: 422);
    }
}
