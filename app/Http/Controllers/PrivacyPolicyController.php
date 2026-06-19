<?php

namespace App\Http\Controllers;

use App\Http\Requests\PrivacyPolicyUpdateRequest;
use HMsoft\Cms\Repositories\Contracts\LegalRepositoryInterface;
use HMsoft\Cms\Models\Legal\Legal;
use HMsoft\Cms\Facades\CmsResponse;
use HMsoft\Cms\Http\Resources\Api\LegalResource;
use HMsoft\Cms\Models\Shared\Feature;
use HMsoft\Cms\Repositories\Contracts\FeatureRepositoryInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;

class PrivacyPolicyController extends Controller
{

    public function __construct(
        protected LegalRepositoryInterface $legalRepo,
        protected FeatureRepositoryInterface $featureRepo,
    ) {}

    /**
     * Get all data for the "About" page
     */
    public function index(Request $request)
    {

        $policy = Legal::where('type', 'privacy_policy')->with('translations', 'features.translations')->first();

        if ($policy) {
            $policy = (new LegalResource($policy))->toArray($request);
        }

        return CmsResponse::success(data: $policy);
    }

    /**
     * Update all sections
     */
    public function update(PrivacyPolicyUpdateRequest $request)
    {
        return DB::transaction(function () use ($request) {

            $data = $request->validated();

            $features = $request->get('features') ?? null;

            $policy = Legal::updateOrCreate(
                ['type' => 'privacy_policy'],
                ['type' => 'privacy_policy']
            );
            $this->legalRepo->update($policy, $data);

            if ($features) {
                $processedIds = [];

                foreach ($data['features'] as $featureData) {
                    if (!empty($featureData['id'])) {
                        $feature = Feature::find($featureData['id']);
                        if ($feature) {
                            $this->featureRepo->update($feature, $featureData);
                            $processedIds[] = $feature->id;
                        }
                    } else {
                        $featureData['owner_id'] = $policy->id;
                        $featureData['owner_type'] = $policy->getMorphClass();
                        $newFeature = $this->featureRepo->store($featureData);
                        $processedIds[] = $newFeature->id;
                    }
                }

                $policy->features()->whereNotIn('id', $processedIds)->delete();
            }

            return CmsResponse::success(message: __('cms.messages.updated_successfully'));
        });
    }
}
