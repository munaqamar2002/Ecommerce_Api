<?php

namespace HMsoft\Cms\Http\Requests\Media;

use HMsoft\Cms\Http\Requests\MyRequest;
use HMsoft\Cms\Traits\Media\MediaValidationRules;

class BulkUploadMediaRequest extends MyRequest
{
    use MediaValidationRules;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return $this->getUploadMediaRules();
    }

    public function withValidator($validator)
    {
        $validator->after(function ($validator) {
            $defaultCount = collect($this->input('media', []))
                ->where('is_default', true)
                ->count();

            if ($defaultCount > 1) {
                $validator->errors()->add('media', __('cms.messages.only_one_default_media'));
            }
        });
    }
}
