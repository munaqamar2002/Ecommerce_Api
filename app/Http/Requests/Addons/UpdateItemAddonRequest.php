<?php

namespace App\Http\Requests\Addons;

use HMsoft\Cms\Http\Requests\MyRequest;
use App\Traits\ItemAddons\ItemAddonValidationRules;

class UpdateItemAddonRequest extends MyRequest
{
    use ItemAddonValidationRules;

    public function rules(): array
    {
        return $this->updateRules();
    }
}
