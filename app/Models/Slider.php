<?php

namespace App\Models;

use HMsoft\Cms\Contracts\Activable;
use HMsoft\Cms\Data\ColumnSortData;
use HMsoft\Cms\Facades\CmsResponse;
use HMsoft\Cms\Models\Slider\Slider as SharedSlider;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

class Slider extends SharedSlider implements Activable
{


    public function cmsDefaultSorts(): Collection
    {
        return collect([
            new ColumnSortData(id: 'sort_number', desc: true)
        ]);
    }


    public function defineSortableAttributes(): array
    {
        $baseColumns = parent::defineSortableAttributes();

        $relatedAttributes = [
            'translations.title',
            'title',
        ];

        return array_merge($baseColumns, $relatedAttributes);
    }


    protected static function booted()
    {
        parent::booted();

        static::saving(function ($slider) {
            $type = $slider->resource_type;
            $resId = $slider->resource_id;

            if (!empty($type) && !empty($resId) && !in_array(strtolower((string)$type), ['url', 'link', 'none'])) {

                $query = static::where('resource_type', $type)
                    ->where('resource_id', $resId);

                if ($slider->exists) {
                    $query->where('id', '!=', $slider->id);
                }

                if ($query->exists()) {

                    /** @var \Symfony\Component\HttpFoundation\Response $response */
                    $response = CmsResponse::error(
                        message: 'هذا المورد مرتبط بسلايدر بالفعل، لا يمكن ربطه بأكثر من سلايدر.',
                        errors: [
                            'resource_id' => ['هذا المورد مرتبط بسلايدر بالفعل، لا يمكن ربطه بأكثر من سلايدر.']
                        ],
                        state: 422
                    );

                    throw new HttpResponseException($response);
                }
            }
        });
    }
}
