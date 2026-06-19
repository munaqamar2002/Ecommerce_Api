<?php

namespace App\Models\Brand;

use App\Http\Resources\BrandResource;
use HMsoft\Cms\Traits\Media\HasCmsMedia;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Models\Item\Item;
use App\Models\GeneralModel;
use HMsoft\Cms\Contracts\Activable;
use HMsoft\Cms\Contracts\Sliderable;
use HMsoft\Cms\Data\ColumnSortData;
use HMsoft\Cms\Models\Slider\Slider;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use Illuminate\Support\Collection;

class Brand extends GeneralModel implements Sliderable, Activable
{
    use HasCmsMedia;

    protected $table = "brands";
    protected $guarded = ['id'];
    protected array $cmsMediaFields = ['image'];
    public string $cmsMediaSet = 'brands';


    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
            'sort_number' => 'integer',
        ];
    }

    public function translations(): HasMany
    {
        return $this->hasMany(BrandTranslation::class, 'brand_id');
    }

    public function translation()
    {
        return $this->hasOne(BrandTranslation::class, 'brand_id')
            ->where('locale', app()->getLocale());
    }

    public function items(): HasMany
    {
        return $this->hasMany(Item::class, 'brand_id');
    }

    /**
     * جلب السلايدر المرتبط بهذا المنتج (إن وجد)
     */
    public function slider_data(): MorphOne
    {
        // نستخدم 'resource' لأن أسماء الأعمدة في قاعدة البيانات هي resource_id و resource_type
        return $this->morphOne(Slider::class, 'resource');
    }

    public function cmsDefaultSorts(): Collection
    {
        return collect([
            new ColumnSortData(id: 'sort_number', desc: true)
        ]);
    }


    public function defineRelationships(): array
    {
        return [
            'translations' => 'translations',
            'translation' => 'translation',
            'slider_data' => [
                'slider_data',
                'slider_data.translations'
            ],
        ];
    }

    public function defineFieldSelectionMap(): array
    {
        $defaultMap = parent::defineFieldSelectionMap();

        $customMap = [
            // 'name' => 'translations.name',
            'name'      => 'translation.name',
            'image_url' => 'image',
        ];

        return array_merge($defaultMap, $customMap);
    }

    public function defineFilterableAttributes(): array
    {
        $baseColumns = parent::defineFilterableAttributes();

        $relatedAttributes = [
            'name',
        ];

        return array_merge($baseColumns, $relatedAttributes);
    }

    public function defineSortableAttributes(): array
    {
        $baseColumns = parent::defineSortableAttributes();

        $relatedAttributes = [
            'name',
            'items_count',
        ];

        return array_merge($baseColumns, $relatedAttributes);
    }

    public function defineGlobalSearchRelatedAttributes(): array
    {
        return [
            'translation' => ['name'],
        ];
    }

    public function getSliderFallbackImage()
    {
        return $this->getMediaObject('media');
    }

    public function sliderResource()
    {
        // $this->loadMissing(['translations', 'media']);
        return new BrandResource($this);
    }
}
