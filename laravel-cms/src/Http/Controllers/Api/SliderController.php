<?php

namespace HMsoft\Cms\Http\Controllers\Api;

use HMsoft\Cms\Http\Controllers\Controller;
use HMsoft\Cms\Http\Requests\Slider\{Store, Update};
use HMsoft\Cms\Http\Resources\Api\SliderResource;
use HMsoft\Cms\Models\Slider\Slider;
use HMsoft\Cms\Repositories\Contracts\SliderRepositoryInterface;
use HMsoft\Cms\Services\Filters\AutoFilterAndSortService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class SliderController extends Controller
{
    protected $cmsResponse;
    protected $cmsLang;

    public function __construct(
        private readonly SliderRepositoryInterface $repository
    ) {
        $this->cmsResponse = app(\HMsoft\Cms\Support\CmsResponse::class);
        $this->cmsLang = app(\HMsoft\Cms\Support\CmsLang::class);
    }

    public function index(Request $request)
    {
        $type = $request->route('type');

        $result = AutoFilterAndSortService::dynamicSearchFromRequest(
            model: resolve(Slider::class),
            extraOperation: function (\Illuminate\Database\Eloquent\Builder &$query) use ($type) {
                if ($type) {
                    $query->where('type', $type);
                }
                $query->with(['translations', 'resource']); // قمنا بإضافة resource لجلب العلاقة الديناميكية إن وجدت
            },
        );

        $result['data'] = collect($result['data'])->map(function ($item) {
            return resolve(SliderResource::class, ['resource' => $item])->withFields(request()->get('fields'));
        })->all();

        return $this->cmsResponse->success(
            data: $result['data'],
            pagination: $result['pagination']
        );
    }

    public function store(Store $request)
    {
        // المستودع (Repository) سيتكفل بمعالجة الميديا والترجمات تلقائياً
        $slider = $this->repository->store($request->validated());

        return $this->cmsResponse->success(
            message: $this->cmsLang->translate('cms.messages.added_successfully'),
            data: resolve(SliderResource::class, ['resource' => $this->repository->show($slider)])->withFields(request()->get('fields')),
            code: Response::HTTP_CREATED
        );
    }

    public function show(Slider $slider)
    {
        return $this->cmsResponse->success(
            data: resolve(SliderResource::class, ['resource' => $this->repository->show($slider)])->withFields(request()->get('fields'))
        );
    }

    public function update(Update $request, Slider $slider): JsonResponse
    {
        $updatedSlider = $this->repository->update($slider, $request->validated());

        return $this->cmsResponse->success(
            message: $this->cmsLang->translate('cms.messages.updated_successfully'),
            data: resolve(SliderResource::class, ['resource' => $updatedSlider])->withFields(request()->get('fields'))
        );
    }

    public function updateAll(Request $request): JsonResponse
    {
        $updatedSliders = [];
        foreach ($request->all() as $sliderData) {
            if (isset($sliderData['id'])) {
                $slider = Slider::findOrFail($sliderData['id']);
                // تحديث سريع للترتيب أو الحالة
                $updatedSliders[] = $this->repository->update($slider, $sliderData);
            }
        }

        return $this->cmsResponse->success(
            message: $this->cmsLang->translate('cms.messages.updated_successfully'),
            data: collect($updatedSliders)->map(function ($item) {
                return resolve(SliderResource::class, ['resource' => $item])->withFields(request()->get('fields'));
            })->all(),
        );
    }

    public function updateMedia(Request $request, Slider $slider): JsonResponse
    {
        $rules = [
            'media_type'   => ['required', 'in:image,video'],
            'delete_media' => ['sometimes', 'boolean'],
            'media'        => ['required_without:delete_media'],
        ];

        $validated = $request->validate($rules);

        $updatedSlider = $this->repository->update($slider, $validated);

        return $this->cmsResponse->success(
            message: $this->cmsLang->translate('cms.messages.updated_successfully'),
            data: resolve(SliderResource::class, ['resource' => $updatedSlider])->withFields(request()->get('fields')),
        );
    }

    public function destroy(Slider $slider): JsonResponse
    {
        $this->repository->delete($slider);
        return $this->cmsResponse->success(message: $this->cmsLang->translate('cms.messages.deleted_successfully'));
    }

    public function bulkDelete(Request $request): JsonResponse
    {
        $request->validate([
            'ids'   => 'required|array',
            'ids.*' => 'exists:sliders,id'
        ]);

        $deleted = $this->repository->bulkDelete($request->ids);

        if ($deleted) {
            return $this->cmsResponse->success(message: $this->cmsLang->translate('cms.messages.deleted_successfully'));
        }

        return $this->cmsResponse->error(message: 'فشلت عملية الحذف.', state: 422);
    }
}
