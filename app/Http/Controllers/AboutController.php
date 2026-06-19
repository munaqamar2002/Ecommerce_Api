<?php

namespace App\Http\Controllers;

use App\Http\Requests\AboutUpdateRequest;
use HMsoft\Cms\Repositories\Contracts\LegalRepositoryInterface;
use HMsoft\Cms\Repositories\Contracts\OurValueRepositoryInterface;
use HMsoft\Cms\Repositories\Contracts\BusinessSettingRepositoryInterface;
use HMsoft\Cms\Models\Legal\Legal;
use HMsoft\Cms\Facades\CmsResponse;
use HMsoft\Cms\Http\Resources\Api\LegalResource;
use HMsoft\Cms\Http\Resources\Api\OurValueResource;
use HMsoft\Cms\Models\OurValue\OurValue;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;

class AboutController extends Controller
{

    public function __construct(
        protected LegalRepositoryInterface $legalRepo,
        protected OurValueRepositoryInterface $valueRepo,
        protected BusinessSettingRepositoryInterface $settingRepo
    ) {}

    /**
     * Get all data for the "About" page
     */
    public function index(Request $request)
    {

        $about = Legal::where('type', 'about')->with('translations')->first();

        if ($about) {
            $about = (new LegalResource($about))->toArray($request);
        }

        $mission = Legal::where('type', 'mission')->with('translations')->first();
        if ($mission) {
            $mission = (new LegalResource($mission))->toArray($request);
        }

        $our_values = OurValue::with('translations')->get()->map(function ($item) use ($request) {
            return (new OurValueResource($item))->toArray($request);
        });

        $settings = $this->settingRepo->all();

        return CmsResponse::success(data: [
            'about' => $about,
            'mission' => $mission,
            'our_values' => $our_values,
            'settings' => $settings,
        ]);
    }

    /**
     * Update all sections
     */
    public function update(AboutUpdateRequest $request)
    {
        return DB::transaction(function () use ($request) {
            $data = $request->validated();

            $about = $request->get('about') ?? null;

            $mission = $request->get('mission') ?? null;
            $our_values = $request->get('our_values') ?? null;
            $settings = $request->get('settings') ?? null;

            if ($about) {
                if ($request->hasFile('about.image')) {
                    $about['image'] = $request->file('about.image');
                }
                $createdAbout = Legal::updateOrCreate(['type' => 'about'], ['type' => 'about']);
                $this->legalRepo->update($createdAbout, $about);
            }

            if ($mission) {
                $createdMission = Legal::updateOrCreate(['type' => 'mission'], ['type' => 'mission']);
                $this->legalRepo->update($createdMission, $mission);
            }

            if ($our_values) {
                if (is_array($our_values)) {
                    $processedIds = [];
                    foreach ($our_values as $index => $valueData) {

                        if ($request->hasFile("our_values.$index.image")) {
                            $valueData['image'] = $request->file("our_values.$index.image");
                        }

                        if (!empty($valueData['id'])) {
                            $model = OurValue::find($valueData['id']);
                            if ($model) {
                                $this->valueRepo->update($model, $valueData);
                                $processedIds[] = $model->id;
                            }
                        } else {
                            $newModel = $this->valueRepo->store($valueData);
                            $processedIds[] = $newModel->id;
                        }
                    }
                    OurValue::whereNotIn('id', $processedIds)->delete();
                } else {
                    OurValue::query()->delete();
                }
            }

            if ($settings) {
                $this->settingRepo->updateAll($settings);
            }

            return CmsResponse::success(message: __('cms.messages.updated_successfully'));
        });
    }
}
