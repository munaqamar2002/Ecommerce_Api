<?php

namespace HMsoft\Cms\Http\Requests\Media;

use HMsoft\Cms\Http\Requests\MyRequest;
use HMsoft\Cms\Traits\Media\InteractsWithMediaRules;

class UpdateMediaAllRequest extends MyRequest
{
    use InteractsWithMediaRules;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return array_merge([
            'media' => 'required|array',
            'media.*.id' => 'nullable|integer|exists:media,id',
            'media.*.file' => 'nullable|file',
            'media.*.is_default' => 'nullable|boolean',
            'media.*.sort_number' => 'nullable|integer',
            'media.*.media_type' => 'nullable|string',

        ], $this->getMediaMetadataRules('media.*.'));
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
