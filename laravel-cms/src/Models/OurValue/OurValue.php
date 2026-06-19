<?php

namespace HMsoft\Cms\Models\OurValue;

use HMsoft\Cms\Models\GeneralModel;
use HMsoft\Cms\Traits\Translations\HasTranslations;
use HMsoft\Cms\Traits\Media\HasCmsMedia;

class OurValue extends GeneralModel
{
    use HasTranslations, HasCmsMedia;

    protected $table = 'our_values';
    protected $guarded = ['id'];

    protected array $cmsMediaFields = ['image'];

    public function getTranslationModelName(): string
    {
        return OurValueTranslation::class;
    }

    public function getTranslationRelationKey(): string
    {
        return 'our_value_id';
    }
}
