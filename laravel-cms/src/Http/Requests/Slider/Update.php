<?php

namespace HMsoft\Cms\Http\Requests\Slider;

use HMsoft\Cms\Http\Requests\MyRequest;
use HMsoft\Cms\Traits\Slider\SliderValidationRules;
use Illuminate\Validation\Rule;

class Update extends MyRequest
{
    use SliderValidationRules;
    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize()
    {
        return true;
    }


    public function messages()
    {
        $file = 'cms.sliders.validation.update.messages';
        return is_array(trans($file)) ? trans($file) : [];
    }

    public function attributes()
    {
        $file = 'cms.sliders.validation.update.attributes';
        return is_array(trans($file)) ? trans($file) : [];
    }


    public function prepareForValidation()
    {
        $resourceType = $this->input('resource_type');
        $resourceId = $this->input('resource_id');

        // 1. إذا كان النوع none أو فارغاً، نضمن تصفير الـ id لكي لا تُحفظ بيانات وهمية
        if (empty($resourceType) || $resourceType === 'none') {
            $resourceType = null;
            $resourceId = null;
        }

        // 2. إذا كان النوع url، ولكن تم إرسال الـ ID فارغاً
        if (in_array(strtolower((string)$resourceType), ['url', 'link']) && empty($resourceId)) {
            $resourceId = null;
        }

        $this->merge([
            // دعم التوافقية: إذا أرسل الفرونت status نأخذها، وإلا نأخذ is_active
            'is_active' => filter_var($this->input('is_active'), FILTER_VALIDATE_BOOLEAN),
            'resource_type' => $resourceType,
            'resource_id' => $resourceId,
        ]);
    }

    public function rules()
    {
        return $this->sliderRules('update');
    }
}
