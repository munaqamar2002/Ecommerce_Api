<?php

namespace App\Models;

use App\Http\Resources\CategoryResource;
use App\Models\Item\Item;
use HMsoft\Cms\Contracts\Activable;
use HMsoft\Cms\Contracts\Sliderable;
use HMsoft\Cms\Data\ColumnSortData;
use HMsoft\Cms\Models\Shared\Attribute;
use HMsoft\Cms\Models\Shared\Category as SharedCategory;
use HMsoft\Cms\Models\Slider\Slider;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use Illuminate\Database\Eloquent\Relations\MorphToMany;
use Illuminate\Support\Collection;


class Category extends SharedCategory  implements Sliderable, Activable
{

    protected bool $cmsNoPlaceholder = true;

    public function cmsDefaultSorts(): Collection
    {
        return collect([
            new ColumnSortData(id: 'sort_number', desc: true)
        ]);
    }

    public function items(): MorphToMany
    {
        return $this->morphedByMany(
            Item::class,       // The related model
            'owner',           // Polymorphic prefix: owner_id + owner_type
            'categorizables',  // Pivot table
            'category_id',     // Foreign key on pivot pointing to this model
            'owner_id'         // Foreign key on pivot pointing to related model
        );
    }

    public function attributes(): BelongsToMany
    {
        return $this->belongsToMany(
            Attribute::class,
            'attribute_category',
            'category_id',
            'attribute_id'
        );
    }

    /**
     * جلب السلايدر المرتبط بهذا المنتج (إن وجد)
     */
    public function slider_data(): MorphOne
    {
        // نستخدم 'resource' لأن أسماء الأعمدة في قاعدة البيانات هي resource_id و resource_type
        return $this->morphOne(Slider::class, 'resource');
    }


    public function getTerminalPaths(): array
    {
        return [
            'translations',
            'image',
        ];
    }

    public function defineRelationships(): array
    {
        return [
            // 'Public API Name' => 'eloquentMethodName'
            'translations' => 'translations',
            'attributes.options' => [
                'attributes.options',
                'attributes.options.translations',
            ],
            'children' => [
                'children',
                'children.translations',
            ],
            'parent' => [
                'parent',
                'parent.translations',
            ],
            'attributes' => [
                'attributes',
                'attributes.translations',
                'attributes.options',
                'attributes.options.translations',
            ],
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
            // 'Public API Name' => 'relationship_name.column_name' OR 'base_column'
            'title' => 'translations.title',
            'image_url' => 'image',
            'attributes.options.id' => 'attributes.options.id',
        ];

        return array_merge($defaultMap, $customMap);
    }

    public function defineFilterableAttributes(): array
    {
        $baseColumns = parent::defineFilterableAttributes();

        $relatedAttributes = [
            'translations.title',
            'title',
        ];

        return array_merge($baseColumns, $relatedAttributes);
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

    public function defineGlobalSearchRelatedAttributes(): array
    {
        return [
            'translations' => ['title'],
        ];
    }

    public function getSliderFallbackImage()
    {
        return $this->getMediaObject('media');
    }

    public function sliderResource()
    {
        return new CategoryResource($this);
    }
}
