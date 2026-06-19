<?php

namespace App\Http\Controllers;

use App\Http\Requests\User\StoreUserRequest;
use App\Http\Requests\User\UpdateAllUserRequest;
use App\Http\Requests\User\UpdateUserRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Repositories\Contracts\UserRepositoryInterface;
use HMsoft\Cms\Facades\CmsResponse;
use HMsoft\Cms\Services\Filters\AutoFilterAndSortService;
use Illuminate\Http\Request;

class UserController extends Controller
{
    public function __construct(
        private readonly UserRepositoryInterface $repo
    ) {}

    /**
     * Display a listing of the items.
     */
    public function index(Request $request)
    {

        $result = AutoFilterAndSortService::dynamicSearchFromRequest(
            model: User::class,
            extraOperation: function (\Illuminate\Database\Eloquent\Builder &$query) {
                $query->with([
                    'userCategory.translations',
                    'priceCategory.translations',
                    'attributeValues.attribute.translations',
                    'attributeValues.attribute.options.translations',
                    'attributeValues.selectedOptions.option.translations',
                ]);
            },
        );

        $result['data'] = collect($result['data'])->map(function ($item) {
            return (new UserResource($item))->withFields(request()->get('fields'))->toArray(request());
        })->all();

        return  CmsResponse::success(
            data: $result['data'],
            pagination: $result['pagination'],
        );
    }

    /**
     * Store a newly created item in storage.
     */
    public function store(StoreUserRequest $request)
    {
        $user = $this->repo->store($request->validated());
        return  CmsResponse::success(
            message: __('cms.messages.added_successfully'), // Use your translation helper
            data: (new UserResource($this->repo->show($user)))->withFields(request()->get('fields'))->toArray(request()),
        );
    }

    /**
     * Display the specified item.
     */
    public function show(User $user)
    {
        $user = $this->repo->show($user);
        $user->load([
            'userCategory.translations',
            'priceCategory.translations',
        ]);
        return  CmsResponse::success(data: (new UserResource($user))->withFields(request()->get('fields'))->toArray(request()));
    }

    /**
     * Update the specified item in storage.
     */
    public function update(UpdateUserRequest $request, User $user)
    {
        $updatedUser = $this->repo->update($user, $request->validated());

        if ($request->hasFile('image')) {
            $this->repo->syncImage($updatedUser, $request->file('image'));
        }

        return  CmsResponse::success(
            message: __('cms.messages.updated_successfully'),
            data: (new UserResource($updatedUser))->withFields(request()->get('fields'))->toArray(request())
        );
    }

    /**
     * Update multiple items.
     */
    public function updateAll(UpdateAllUserRequest $request)
    {
        $updatedUsers = [];
        foreach ($request->all() as $userData) {
            if (isset($userData['id'])) {
                $user = User::findOrFail($userData['id']);
                $updatedUsers[] = $this->repo->update($user, $userData);
            }
        }

        return  CmsResponse::success(
            message: __('cms.messages.updated_successfully'),
            data: collect($updatedUsers)->map(function ($user) {
                return (new UserResource($user))->withFields(request()->get('fields'))->toArray(request());
            })->all(),
        );
    }

    /**
     * Remove the specified item from storage.
     */
    public function destroy(User $user)
    {
        $this->repo->delete($user);
        return  CmsResponse::success(
            message: __('cms.messages.deleted_successfully'),
        );
    }

    /**
     * رفع الصورة الأساسية للمستخدم
     */
    public function uploadImage(Request $request, User $user)
    {
        $validated = $request->validate([
            'image' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
            'delete_image' => 'nullable|boolean',
        ]);

        $updatedUser = $this->repo->syncImage(
            $user,
            $request->file('image'),
            delete: $request->boolean('delete_image')
        );

        $message = $request->boolean('delete_image')
            ? 'cms.messages.image_deleted_successfully'
            : 'cms.messages.image_updated_successfully';

        return CmsResponse::success(
            message: __($message),
            data: (new UserResource($updatedUser))->withFields(request()->get('fields'))->toArray(request())
        );
    }

    public function bulkDelete(Request $request)
    {
        $request->validate([
            'ids'   => 'required|array',
            'ids.*' => 'exists:users,id'
        ]);

        $deleted = $this->repo->bulkDelete($request->ids);

        if ($deleted) {
            return CmsResponse::success(message: __('cms.messages.deleted_successfully'));
        }

        return CmsResponse::error(message: __('cms.messages.error_occurred'), state: 422);
    }
}
