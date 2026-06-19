<?php

namespace App\Http\Controllers;

use App\Http\Resources\ShippingCompanyResource;
use App\Models\ShippingCompany\ShippingCompany;
use App\Repositories\Contracts\ShippingCompanyRepositoryInterface;
use App\Http\Requests\ShippingCompany\StoreShippingCompanyRequest;
use App\Http\Requests\ShippingCompany\UpdateAllShippingCompanyRequest;
use App\Http\Requests\ShippingCompany\UpdateShippingCompanyRequest;
use HMsoft\Cms\Facades\CmsResponse;
use HMsoft\Cms\Services\Filters\AutoFilterAndSortService;
use Illuminate\Http\Request;

class ShippingCompanyController extends Controller
{

    public function __construct(
        private readonly ShippingCompanyRepositoryInterface $repository
    ) {}

    public function index(Request $request)
    {
        $result = AutoFilterAndSortService::dynamicSearchFromRequest(
            model: ShippingCompany::class,
            extraOperation: function (\Illuminate\Database\Eloquent\Builder &$query) {
                $query->with(['translations']);
            },
        );

        $result['data'] = collect($result['data'])->map(function ($item) {
            return (new ShippingCompanyResource($item))->withFields(request()->get('fields'))->toArray(request());
        })->all();

        return CmsResponse::success(
            data: $result['data'],
            pagination: $result['pagination']
        );
    }

    public function store(StoreShippingCompanyRequest $request)
    {
        $shippingCompany = $this->repository->store($request->validated());

        return CmsResponse::success(
            message: __('cms.messages.added_successfully'),
            data: (new ShippingCompanyResource($this->repository->show($shippingCompany)))->withFields(request()->get('fields'))->toArray(request()),
            code: 201
        );
    }

    public function show(ShippingCompany $shippingCompany)
    {
        return CmsResponse::success(
            data: (new ShippingCompanyResource($this->repository->show($shippingCompany)))->withFields(request()->get('fields'))->toArray(request())
        );
    }

    public function update(UpdateShippingCompanyRequest $request, ShippingCompany $shippingCompany)
    {
        $updatedShippingCompany = $this->repository->update($shippingCompany, $request->validated());

        return CmsResponse::success(
            message: __('cms.messages.updated_successfully'),
            data: (new ShippingCompanyResource($updatedShippingCompany))->withFields(request()->get('fields'))->toArray(request())
        );
    }

    public function updateAll(UpdateAllShippingCompanyRequest $request)
    {
        $updatedShippingCompanies = [];
        foreach ($request->all() as $shippingCompanyData) {
            if (isset($shippingCompanyData['id'])) {
                $shippingCompany = ShippingCompany::findOrFail($shippingCompanyData['id']);
                $updatedShippingCompanies[] = $this->repository->update($shippingCompany, $shippingCompanyData);
            }
        }

        return CmsResponse::success(
            message: __('cms.messages.updated_successfully'),
            data: collect($updatedShippingCompanies)->map(function ($item) {
                return (new ShippingCompanyResource($item))->withFields(request()->get('fields'))->toArray(request());
            })->all(),
        );
    }

    public function updateImage(Request $request, ShippingCompany $shippingCompany)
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
        $updatedShippingCompany = $this->repository->update($shippingCompany, $validated);

        return CmsResponse::success(
            message: __('cms.messages.image_updated_successfully'),
            data: (new ShippingCompanyResource($updatedShippingCompany))->withFields(request()->get('fields'))->toArray(request()),
        );
    }

    public function destroy(ShippingCompany $shippingCompany)
    {
        $this->repository->delete($shippingCompany);
        return CmsResponse::success(message: __('cms.messages.deleted_successfully'));
    }

    public function bulkDelete(Request $request)
    {
        $request->validate([
            'ids'   => 'required|array',
            'ids.*' => 'exists:shipping_companies,id'
        ]);

        $deleted = $this->repository->bulkDelete($request->ids);

        if ($deleted) {
            return CmsResponse::success(message: __('cms.messages.deleted_successfully'));
        }

        return CmsResponse::error(message: __('cms.messages.error_occurred'), state: 422);
    }
}
