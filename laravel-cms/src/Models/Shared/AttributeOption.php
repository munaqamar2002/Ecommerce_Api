<?php

namespace HMsoft\Cms\Models\Shared;

use HMsoft\Cms\Models\GeneralModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AttributeOption extends GeneralModel
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'attribute_options';

    /**
     * The attributes that aren't mass assignable.
     *
     * @var array<string>|bool
     */
    protected $guarded = ['id'];

    /**
     * Get the attributes that should be cast.
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'sort_number' => 'integer',
        ];
    }

    /**
     * Get the attribute that this option belongs to.
     */
    public function attribute(): BelongsTo
    {
        return $this->belongsTo(Attribute::class, 'attribute_id');
    }

    /**
     * Get all of the translations for the option.
     */
    public function translations(): HasMany
    {
        return $this->hasMany(AttributeOptionTranslation::class, 'attribute_option_id');
    }

    public function translation()
    {
        return $this->hasOne(AttributeOptionTranslation::class, 'attribute_option_id')
            ->where('locale', app()->getLocale());
    }



    /**
     * تحديد العلاقات التي يتم تحميلها تلقائياً عند طلبها في الـ fields
     */
    protected function getRelationshipsExtra(): array
    {
        return [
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
            'title',
        ];
    }


    public function defineGlobalSearchRelatedAttributes(): array
    {
        return [
            'translation' => ['title'],
        ];
    }
}
