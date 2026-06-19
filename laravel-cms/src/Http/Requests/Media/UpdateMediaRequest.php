<?php

namespace HMsoft\Cms\Http\Requests\Media;

use HMsoft\Cms\Http\Requests\MyRequest;
use HMsoft\Cms\Traits\Media\InteractsWithMediaRules;

class UpdateMediaRequest extends MyRequest
{
    use InteractsWithMediaRules;

    public function rules(): array
    {
        return array_merge([
            'file' => 'nullable|file',
            'is_default' => 'nullable|boolean',
            'sort_number' => 'nullable|integer',
            'media_type' => 'nullable|string',
        ], $this->getMediaMetadataRules(''));
    }
}
