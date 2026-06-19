<?php

namespace App\Http\Controllers;

use App\Http\Requests\PromotionRule\StorePromotionRuleRequest;
use App\Http\Requests\PromotionRule\UpdateAllPromotionRuleRequest;
use App\Http\Requests\PromotionRule\UpdatePromotionRuleRequest;
use App\Http\Resources\PromotionRuleResource;
use App\Repositories\Contracts\PromotionRuleRepositoryInterface;
use App\Models\Promotion\PromotionRule;
use HMsoft\Cms\Facades\Cms;
use HMsoft\Cms\Facades\CmsResponse;
use HMsoft\Cms\Services\Filters\AutoFilterAndSortService;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class PromotionRuleController extends Controller
{
    /**
     * @param PromotionRuleRepositoryInterface $repository
     */
    public function __construct(private readonly PromotionRuleRepositoryInterface $repository)
    {
        // يمكنك إضافة الـ Middleware الخاص بالصلاحيات هنا كما في بقية المتحكمات
        // $this->middleware('auth:sanctum');
    }

    public function index(Request $request)
    {
        $result = AutoFilterAndSortService::dynamicSearchFromRequest(
            model: PromotionRule::class,
            extraOperation: function (\Illuminate\Database\Eloquent\Builder &$query) {
                $query->with(['translations']);
            },
        );

        $result['data'] = collect($result['data'])->map(function ($item) {
            return (new PromotionRuleResource($item))->withFields(request()->get('fields'))->toArray(request());
        })->all();

        return CmsResponse::success(
            data: $result['data'],
            pagination: $result['pagination']
        );
    }


    /**
     * إنشاء قاعدة ترويجية جديدة
     */
    public function store(StorePromotionRuleRequest $request)
    {
        $promotionRule = $this->repository->store($request->validated());

        return CmsResponse::success(
            message: __('cms.messages.added_successfully'),
            data: (new PromotionRuleResource($this->repository->show($promotionRule)))->withFields(request()->get('fields'))->toArray(request()),
            code: Response::HTTP_CREATED
        );
    }

    /**
     * عرض تفاصيل قاعدة محددة
     */
    public function show(PromotionRule $promotionRule)
    {
        return CmsResponse::success(
            data: (new PromotionRuleResource($this->repository->show($promotionRule)))->withFields(request()->get('fields'))->toArray(request())
        );
    }

    /**
     * تحديث قاعدة ترويجية
     */
    public function update(UpdatePromotionRuleRequest $request, PromotionRule $promotionRule)
    {
        $updatedRule = $this->repository->update($promotionRule, $request->validated());

        return CmsResponse::success(
            message: __('cms.messages.updated_successfully'),
            data: (new PromotionRuleResource($updatedRule))->withFields(request()->get('fields'))->toArray(request())
        );
    }

    /**
     * التحديث الجماعي (Update All)
     * يطبق نفس قواعد التحقق (Trait) على مجموعة من المعرفات
     */
    public function updateAll(UpdateAllPromotionRuleRequest $request)
    {
        $updatedBrands = [];
        foreach ($request->all() as $promotionData) {
            if (isset($promotionData['id'])) {
                $brand = PromotionRule::findOrFail($promotionData['id']);
                $updatedBrands[] = $this->repository->update($brand, $promotionData);
            }
        }

        return CmsResponse::success(
            message: __('cms.messages.updated_successfully'),
            data: collect($updatedBrands)->map(function ($item) {
                return (new PromotionRuleResource($item))->withFields(request()->get('fields'))->toArray(request());
            })->all(),
        );
    }

    /**
     * حذف قاعدة ترويجية (Soft Delete)
     */
    public function destroy(PromotionRule $promotionRule)
    {
        $this->repository->delete($promotionRule);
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
