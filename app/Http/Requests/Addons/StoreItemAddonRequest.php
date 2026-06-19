<?php

namespace App\Http\Requests\Addons;

use App\Traits\ItemAddons\ItemAddonValidationRules;
use HMsoft\Cms\Http\Requests\MyRequest;

class StoreItemAddonRequest extends MyRequest
{
    use ItemAddonValidationRules;

    public function rules(): array
    {
        return $this->storeRules();
    }
}
