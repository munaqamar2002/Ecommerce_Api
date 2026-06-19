<?php

namespace App\Models;

use HMsoft\Cms\Models\GeneralModel as CmsGeneralModel;

class GeneralModel extends CmsGeneralModel
{
    public function shouldApplyActiveScope(): bool
    {
        return !request()->isDashboardAndAdmin();
    }
}
