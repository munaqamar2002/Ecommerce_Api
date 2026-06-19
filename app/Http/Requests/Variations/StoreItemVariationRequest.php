<?php

namespace HMsoft\Cms\Http\Requests\Shop\Variations;

use App\Traits\Item\ItemVariationValidationRules;
use HMsoft\Cms\Http\Requests\MyRequest;

class StoreItemVariationRequest extends MyRequest
{
    use ItemVariationValidationRules;


    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return $this->storeRules();
    }
}
