<?php

namespace HMsoft\Cms\Http\Requests\Media;

use HMsoft\Cms\Http\Requests\MyRequest;
use HMsoft\Cms\Traits\Media\InteractsWithMediaRules;

class UploadMediaRequest extends MyRequest
{
    use InteractsWithMediaRules;

    public function rules(): array
    {
        return array_merge([
            'media' => 'required|array',
            'media.*.file' => 'required|file',
            'media.*.is_default' => 'nullable',
            'media.*.media_type' => 'nullable|string',
        ], $this->getMediaMetadataRules('media.*.'));
    }
}
