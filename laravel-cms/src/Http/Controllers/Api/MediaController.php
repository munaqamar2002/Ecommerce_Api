<?php

namespace HMsoft\Cms\Http\Controllers\Api;

use HMsoft\Cms\Facades\BindingService;
use HMsoft\Cms\Http\Controllers\Controller;
use HMsoft\Cms\Http\Requests\Media\BulkUploadMediaRequest;
use HMsoft\Cms\Http\Requests\Media\{UploadMediaRequest, UpdateMediaAllRequest, UpdateMediaRequest};
use HMsoft\Cms\Http\Resources\Api\MediaResource;
use HMsoft\Cms\Models\Shared\Medium;
use HMsoft\Cms\Repositories\Contracts\MediaRepositoryInterface;
use HMsoft\Cms\Services\Filters\AutoFilterAndSortService;
use HMsoft\Cms\Traits\General\ResolvesRouteOwner;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class MediaController extends Controller
{

    use ResolvesRouteOwner;

    protected $cmsResponse, $cmsLang;
    public function __construct(
        private readonly MediaRepositoryInterface $repository,
    ) {
        $this->cmsResponse = app(\HMsoft\Cms\Support\CmsResponse::class);
        $this->cmsLang = app(\HMsoft\Cms\Support\CmsLang::class);
    }

    /**
     * Display a listing of the resource, scoped by the owner type from the route.
     * @param Request $request
     * @return JsonResponse
     */
    public function index(Request $request): JsonResponse
    {

        /** @var Model $owner */
        $owner = $this->resolveOwner($request);

        // $this->authorize('viewAny', [Medium::class, $owner]);

        $result = AutoFilterAndSortService::dynamicSearchFromRequest(
            model: resolve(Medium::class),
            extraOperation: function (\Illuminate\Database\Eloquent\Builder &$query) use ($owner) {
                $query->where('owner_type', $owner->getMorphClass());
                $query->where('owner_id', $owner->id);
            },
        );

        return  $this->cmsResponse->success(
            data: $result['data']->map(function ($item) {
                return resolve(MediaResource::class, ['resource' => $item]);
            }),
            pagination: $result['pagination'],
        );
    }

    /**
     * Store a newly created resource in storage and attach it to the owner model.
     * @param UploadMediaRequest $request
     * @return JsonResponse
     */
    public function store(UploadMediaRequest $request): JsonResponse
    {
        // $this->authorize('create', Medium::class);

        /** @var Model $owner */
        $owner = $this->resolveOwner($request);

        $validated = $request->validated();
        $ownerData = [
            'owner_id' => $owner->id,
            'owner_type' => $owner->getMorphClass(),
        ];
        $validated = array_merge($validated, $ownerData);
        $media = $this->repository->store($owner, $validated);

        return  $this->cmsResponse->success(
            message: $this->cmsLang->translate('cms.messages.added_successfully'),
            data: $media->map(function ($item) {
                return resolve(MediaResource::class, ['resource' => $item]);
            }),
            code: Response::HTTP_CREATED
        );
    }

    /**
     * Store a newly created resource in storage and attach it to the owner model.
     * @param BulkUploadMediaRequest $request
     * @return JsonResponse
     */
    public function bulkUpload(BulkUploadMediaRequest $request): JsonResponse
    {

        // $this->authorize('create', Medium::class);

        /** @var Model $owner */
        $owner = $this->resolveOwner($request);

        $validated = $request->validated();

        $media = $this->repository->store($owner, $validated);

        return  $this->cmsResponse->success(
            message: $this->cmsLang->translate('cms.messages.added_successfully'),
            data: resolve(MediaResource::class, ['resource' => $media]),
            code: Response::HTTP_CREATED
        );
    }

    /**
     * Display the specified resource and check if it belongs to the owner model.
     * @param Request $request
     * @return JsonResponse
     */
    public function show(Request $request): JsonResponse
    {
        /** @var Model $owner */
        $owner = $this->resolveOwner($request);
        $medium = $this->resolveMedium($request);
        // $medium = $this->resolveRouteParameter($request, BindingService::param('medium'));

        // Check if the media belongs to the correct owner
        if ($medium->owner_type != $owner->getMorphClass() || $medium->owner_id != $owner->id) {
            abort(404);
        }

        return  $this->cmsResponse->success(
            message: $this->cmsLang->translate('cms.messages.retrieved_successfully'),
            data: resolve(MediaResource::class, ['resource' => $this->repository->show($owner, $medium)])
        );
    }

    /**
     * Update the specified resource in storage and check if it belongs to the owner model.
     *
     * @param Request $request
     * @param Medium $medium
     * @return JsonResponse
     */
    public function update(UpdateMediaRequest $request): JsonResponse
    {
        // $this->authorize('update', $medium);

        /** @var Model $owner */
        $owner = $this->resolveOwner($request);
        $medium = $this->resolveMedium($request);
        // $medium = $this->resolveRouteParameter($request,  BindingService::param('medium'));

        // Check if the media belongs to the correct owner
        if ($medium->owner_type != $owner->getMorphClass() || $medium->owner_id != $owner->id) {
            abort(404);
        }
        $updatedMedia = $this->repository->update($owner, $medium, $request->validated());

        return  $this->cmsResponse->success(
            message: $this->cmsLang->translate('cms.messages.updated_successfully'),
            data: resolve(MediaResource::class, ['resource' => $updatedMedia])
        );
    }

    /**
     * Remove the specified resource from storage and check if it belongs to the owner model.
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function destroy(Request $request): JsonResponse
    {
        // $this->authorize('delete', $medium);

        /** @var Model $owner */
        $owner = $this->resolveOwner($request);
        $medium = $this->resolveMedium($request);
        // $medium = $this->resolveRouteParameter($request, BindingService::param('medium'));

        // Check if the media belongs to the correct owner
        if ($medium->owner_type != $owner->getMorphClass() || $medium->owner_id != $owner->id) {
            abort(404);
        }

        $this->repository->delete($owner, $medium->id);

        return  $this->cmsResponse->success(
            message: $this->cmsLang->translate('cms.messages.deleted_successfully')
        );
    }


    /**
     * Update all media for the owner model.
     *
     * @param UpdateMediaAllRequest $request
     * @return JsonResponse
     */
    public function updateAll(UpdateMediaAllRequest $request): JsonResponse
    {
        // $this->authorize('manageMedia', $owner);

        /** @var Model $owner */

        $owner = $this->resolveOwner($request);

        $media = $this->repository->updateAll($owner, $request->validated()['media']);

        return  $this->cmsResponse->success(
            message: $this->cmsLang->translate('cms.messages.updated_successfully'),
            data: $media->map(function ($item) {
                return resolve(MediaResource::class, ['resource' => $item]);
            })
        );
    }


    protected function resolveMedium(Request $request): Medium
    {
        $parameters = $request->route()->parameters();

        $medium = collect($parameters)->first(fn($value) => $value instanceof Medium);

        if ($medium) {
            return $medium;
        }

        $defaultParamName = BindingService::param('medium');
        $mediumId = $request->route($defaultParamName);

        if (!$mediumId) {
            $mediumId = last($parameters);
        }

        if ($mediumId && !($mediumId instanceof Model)) {
            return Medium::findOrFail($mediumId);
        }

        abort(404, "Medium model could not be resolved from the route.");
    }
}
