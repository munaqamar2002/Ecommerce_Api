<?php

namespace App\Http\Controllers;

use HMsoft\Cms\Repositories\Contracts\OurValueRepositoryInterface;
use HMsoft\Cms\Http\Resources\Api\OurValueResource;
use HMsoft\Cms\Traits\General\CURDTrait;
use HMsoft\Cms\Traits\OurValue\OurValueValidationRules;
use HMsoft\Cms\Facades\CmsResponse;
use Illuminate\Http\Request;

class OurValueController extends Controller
{
    // Use the Trait for the ready-made operations and rules from the library
    use CURDTrait, OurValueValidationRules;

    public function __construct(
        protected OurValueRepositoryInterface $repo
    ) {
        // Define the resource and search
        $this->resource = OurValueResource::class;
        $this->relations = ['translations'];
    }

    /**
     * The rules for the addition
     */
    protected function storeRules(): array
    {
        return $this->ourValueRules('store');
    }

    /**
     * The rules for the update
     */
    protected function updateRules(): array
    {
        return $this->ourValueRules('update');
    }

    /**
     * Update all (bulk sorting or collective modification)
     */
    public function updateAll(Request $request)
    {
        $updatedItems = [];
        foreach ($request->all() as $itemData) {
            if (isset($itemData['id'])) {
                $model = $this->repo->find($itemData['id']);
                $updatedItems[] = $this->repo->update($model, $itemData);
            }
        }
        return CmsResponse::success(message: __('cms.messages.updated_successfully'));
    }
}
