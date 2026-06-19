<?php

namespace App\Models\Promotion;

use App\Models\GeneralModel;
use HMsoft\Cms\Contracts\Activable;
use HMsoft\Cms\Traits\General\IsAutoFilterable;
use HMsoft\Cms\Traits\Translations\HasTranslations;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PromotionRule extends GeneralModel implements Activable
{
    use IsAutoFilterable, HasTranslations;

    protected $table = 'promotion_rules';

    protected $guarded = ['id'];


    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'is_stackable' => 'boolean',
            'start_date' => 'datetime',
            'end_date' => 'datetime',
            'usage_limit_per_user' => 'integer',
            'usage_limit_total' => 'integer',
            'priority' => 'integer',
        ];
    }


    public function translations(): HasMany
    {
        return $this->hasMany(PromotionRuleTranslation::class, 'promotion_rule_id');
    }

    public function translation()
    {
        return $this->hasOne(PromotionRuleTranslation::class, 'promotion_rule_id')
            ->where('locale', app()->getLocale());
    }

    /**
     * تحديد العلاقات التي يتم تحميلها تلقائياً عند طلبها في الـ fields
     */
    protected function getRelationshipsExtra(): array
    {
        return [
            'scopes' => 'scopes',
            'usages' => 'usages',
            'translations' => 'translations',
            'translation' => 'translation',
        ];
    }

    /**
     * ربط الأسماء المستعارة بالعلاقات لسهولة الاستخدام في الـ API
     */
    protected function getFieldSelectionMapExtra(): array
    {
        return [
            'scopes' => 'scopes',
            'usage_history' => 'usages',
            'title' => 'translation.title',
        ];
    }

    protected function getSortableExtra(): array
    {
        return [
            'title',
        ];
    }

    /**
     * حقول إضافية للفلترة (بجانب أعمدة الجدول الأساسية والحقول الديناميكية)
     */
    protected function getFilterableExtra(): array
    {
        return [
            'is_active',
            'benefit_type',
            'title',
        ];
    }


    public function defineGlobalSearchRelatedAttributes(): array
    {
        return [
            'translation' => ['title'],
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Relations
    |--------------------------------------------------------------------------
    */

    public function scopes(): HasMany
    {
        return $this->hasMany(PromotionRuleScope::class);
    }

    public function usages(): HasMany
    {
        return $this->hasMany(PromotionRuleUsage::class);
    }
}
