<?php

namespace HMsoft\Cms\Traits\Attributes;

use HMsoft\Cms\Models\Shared\AttributeValue;
use Illuminate\Database\Eloquent\Relations\MorphMany;

trait HasAttributeValues
{
    /**
     * Get all of the attribute values for the model (Polymorphic).
     */
    public function attributeValues(): MorphMany
    {
        return $this->morphMany(AttributeValue::class, 'owner');
    }

    // 1. علاقة للصفات النصية فقط
    public function textAttributeValues()
    {
        return $this->morphMany(AttributeValue::class, 'owner')
            ->whereIn('attribute_type', ['text', 'textarea']);
    }

    // 2. علاقة للصفات ذات الاختيار الفردي فقط (المخزنة كأرقام في عمود value)
    public function singleOptionAttributeValues()
    {
        return $this->morphMany(AttributeValue::class, 'owner')
            ->whereIn('attribute_type', ['select', 'radio']);
    }

    // 3. علاقة للصفات ذات الاختيارات المتعددة (المخزنة في جدول selected_options)
    public function multiOptionAttributeValues()
    {
        return $this->morphMany(AttributeValue::class, 'owner')
            ->whereIn('attribute_type', ['checkbox']);
    }
}
