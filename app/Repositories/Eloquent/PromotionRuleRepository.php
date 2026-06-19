<?php

namespace App\Repositories\Eloquent;

use App\Models\Promotion\PromotionRule;
use App\Repositories\Contracts\PromotionRuleRepositoryInterface;
use HMsoft\Cms\Traits\Translations\HasTranslations;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class PromotionRuleRepository implements PromotionRuleRepositoryInterface
{
    use HasTranslations;

    public function __construct(private readonly PromotionRule $model) {}

    /**
     * إنشاء قاعدة ترويجية مع الترجمات والنطاقات (Scopes)
     */
    public function store(array $data): Model
    {
        return DB::transaction(function () use ($data) {
            // فصل بيانات الترجمة والنطاقات عن البيانات الأساسية
            $rule = $this->model->create(Arr::except($data, ['locales', 'scopes']));

            // مزامنة النطاقات (مثل تحديد أقسام معينة)
            if (isset($data['scopes'])) {
                $rule->scopes()->createMany($data['scopes']);
            }

            // مزامنة الترجمات (العناوين والوصف)
            $this->syncTranslations($rule, $data['locales'] ?? null);

            return $rule->load(['translations', 'scopes']);
        });
    }

    /**
     * تحديث القاعدة ومزامنة البيانات المرتبطة
     */
    public function update(Model $model, array $data): Model
    {
        return DB::transaction(function () use ($model, $data) {
            // تحديث البيانات الأساسية
            $model->update(Arr::except($data, ['locales', 'scopes']));

            // تحديث النطاقات (حذف القديم وإضافة الجديد)
            if (isset($data['scopes'])) {
                $model->scopes()->delete();
                $model->scopes()->createMany($data['scopes']);
            }

            // تحديث الترجمات
            $this->syncTranslations($model, $data['locales'] ?? null);

            return $model->refresh()->load(['translations', 'scopes']);
        });
    }

    /**
     * عرض تفاصيل القاعدة مع بياناتها المرتبطة
     */
    public function show(Model $model): Model
    {
        return $model->load(['translations', 'scopes']);
    }

    /**
     * حذف القاعدة (Soft Delete)
     */
    public function delete(Model $model): bool
    {
        return $model->delete();
    }

    /**
     * الحذف الجماعي للقواعد
     */
    public function bulkDelete(array $ids): bool
    {
        return $this->model->whereIn('id', $ids)->delete();
    }

    /**
     * الحذف النهائي من قاعدة البيانات
     */
    public function destroy(Model $model): bool
    {
        return $model->forceDelete();
    }
}
