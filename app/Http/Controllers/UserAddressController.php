<?php

namespace App\Http\Controllers;

use App\Http\Requests\UserAddress\StoreUserAddressRequest;
use App\Http\Requests\UserAddress\UpdateUserAddressRequest;
use App\Http\Resources\UserAddressResource;
use App\Models\UserAddress\UserAddress;
use App\Repositories\Contracts\UserAddressRepositoryInterface;
use HMsoft\Cms\Facades\CmsResponse;
use HMsoft\Cms\Services\Filters\AutoFilterAndSortService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class UserAddressController extends Controller
{
    protected $repository;

    public function __construct(UserAddressRepositoryInterface $repository)
    {
        $this->repository  = $repository;
    }

    /**
     * List all user addresses for the authenticated user.
     */
    public function index(Request $request)
    {
        $userId = $request->user()->id;

        $result = AutoFilterAndSortService::dynamicSearchFromRequest(
            model: UserAddress::class,
            extraOperation: function (\Illuminate\Database\Eloquent\Builder &$query) use ($userId) {
                $query->where('user_id', $userId);
            },
        );

        return CmsResponse::success(
            data: UserAddressResource::collection($result['data']),
            pagination: $result['pagination']
        );
    }

    /**
     * Show a single address (must belong to auth user).
     */
    public function show(Request $request, string $userAddress)
    {
        $userAddress = UserAddress::findOrFail($userAddress);
        if ($userAddress->user_id !== $request->user()->id) {
            abort(Response::HTTP_FORBIDDEN);
        }

        return CmsResponse::success(
            data: new UserAddressResource($userAddress),
        );
    }

    /**
     * Create a new address for the authenticated user.
     */
    public function store(StoreUserAddressRequest $request)
    {
        $data = $request->validated();
        $data['user_id'] = $request->user()->id;
        $address = $this->repository->store(
            data: $data
        );

        return CmsResponse::success(
            message: __('cms.messages.added_successfully'),
            data: new UserAddressResource($address),
            code: Response::HTTP_CREATED,
        );
    }

    /**
     * Update an address.
     */
    public function update(UpdateUserAddressRequest $request, string $userAddress)
    {
        $userAddress = UserAddress::findOrFail($userAddress);
        if ($userAddress->user_id != $request->user()->id) {
            abort(Response::HTTP_FORBIDDEN);
        }

        $address = $this->repository->update($userAddress, $request->validated());

        return CmsResponse::success(
            message: __('cms.messages.updated_successfully'),
            data: new UserAddressResource($address),
        );
    }

    /**
     * Delete an address.
     */
    public function destroy(Request $request, string $userAddress)
    {
        $userAddress = UserAddress::findOrFail($userAddress);
        if ($userAddress->user_id != $request->user()->id) {
            abort(Response::HTTP_FORBIDDEN);
        }

        $this->repository->delete($userAddress);

        return CmsResponse::success(
            message: __('cms.messages.deleted_successfully'),
        );
    }


    public function bulkDelete(Request $request)
    {
        $request->validate([
            'ids'   => 'required|array',
            'ids.*' => 'exists:user_addresses,id'
        ]);

        $deleted = $this->repository->bulkDelete($request->ids);

        if ($deleted) {
            return CmsResponse::success(message: __('cms.messages.deleted_successfully'));
        }

        return CmsResponse::error(message: __('cms.messages.error_occurred'), state: 422);
    }
}
