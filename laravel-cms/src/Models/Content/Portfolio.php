<?php

namespace HMsoft\Cms\Models\Content;

use HMsoft\Cms\Models\GeneralModel;
use HMsoft\Cms\Models\Shared\Attribute as CustomAttribute;
use HMsoft\Cms\Models\Shared\Category;
use HMsoft\Cms\Models\Sector\Sector;
use HMsoft\Cms\Traits\Attributes\HasAttributeValues;
use HMsoft\Cms\Traits\Categories\Categorizable;
use HMsoft\Cms\Traits\Downloads\HasDownloads;
use HMsoft\Cms\Traits\Faqs\HasFaqs;
use HMsoft\Cms\Traits\Features\HasFeatures;
use HMsoft\Cms\Traits\General\FileManagerTrait;
use HMsoft\Cms\Traits\General\Linkable;
use HMsoft\Cms\Traits\Keywords\HasKeywords;
use HMsoft\Cms\Traits\Media\HasCmsMedia;
use HMsoft\Cms\Traits\Plans\HasPlans;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Portfolio extends GeneralModel
{
    use
        FileManagerTrait,
        Categorizable,
        HasFeatures,
        Linkable,
        HasCmsMedia,
        HasFaqs,
        HasDownloads,
        HasPlans,
        HasKeywords,
        HasAttributeValues;

    protected $table = 'portfolios';

    protected $guarded = ['id'];


    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'show_in_footer' => 'boolean',
            'show_in_header' => 'boolean',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
            'parent_id' => 'integer',
            'owner_id' => 'integer',
        ];
    }

    public function getMorphClass()
    {
        return 'portfolio';
    }

    // =================================================================
    // RELATIONS
    // =================================================================

    public function categories()
    {
        return $this->morphToMany(
            Category::class,
            'owner',
            'categorizables',
            'owner_id',
            'category_id'
        );
    }
  

    public function sector(): BelongsTo
    {
        return $this->belongsTo(Sector::class);
    }

    /**
     * Get all translations for the Post.
     */
    public function translations(): HasMany
    {
        return $this->hasMany(PortfolioTranslation::class, 'blog_id');
    }

    public function translation()
    {
        return $this->hasOne(PortfolioTranslation::class, 'blog_id')
            ->where('locale', app()->getLocale());
    }
 

    /**
     * Scope a query to only include attributes of a given type.
     */
    public function scopeOfType(Builder $query, string $type): void
    {
        $query->where('owner_type', $type);
    }

    /*
    |--------------------------------------------------------------------------
    | AutoFilterable Interface Implementation (The New Advanced Way)
    |--------------------------------------------------------------------------
    */

    public function getRelationshipsExtra(): array
    {
        return [
            // 'Public API Name' => 'eloquentMethodName'
            'translations' => 'translations',
            'translation' => 'translation',
            'categories' => 'categories',
            'sector' => 'sector',
            'organizations' => 'organizations',
            'partners' => 'partners',
            'sponsors' => 'sponsors',
            'media' => 'media',
            'keywords' => 'keywords',
            'features' => 'features',
            'downloads' => 'downloads',
            'plans' => 'plans',
            'faqs' => 'faqs',
            'attributeValues' => 'attributeValues',
        ];
    }

    public function getFieldSelectionMapExtra(): array
    {
        return [
            'title' => 'translation.title',
            'content' => 'translation.content',
            'short_content' => 'translation.short_content',
            'category_id' => 'categories.id',
            'sector_id' => 'sector.id',
        ];
    }

    public function getFilterableExtra(): array
    {

        $relatedAttributes = [
            'translation.title', // <-- Allow filtering by the translated title
            'categories.id',      // <-- Allow filtering by category ID
            'category_id',
            'sector_id',
        ];

        // Logic for custom attributes remains the same
        $customAttributeIds = CustomAttribute::ofScope('portfolio')->where('is_filterable', true)
            ->pluck('id')
            ->toArray();

        $customAttributeFilters = array_map(fn($id) => 'attribute_' . $id, $customAttributeIds);

        return array_merge($relatedAttributes, $customAttributeFilters);
    }

    public function getSortableExtra(): array
    {

        $relatedAttributes = [
            'translation.title', // <-- Allow sorting by the translated title
        ];

        // Logic for custom attributes remains the same
        $customAttributeIds = CustomAttribute::ofScope('portfolio')->where('is_filterable', true)
            ->pluck('id')
            ->toArray();

        $customAttributeFilters = array_map(fn($id) => 'attribute_' . $id, $customAttributeIds);

        return array_merge($customAttributeFilters, $relatedAttributes);
    }
    public function defineGlobalSearchBaseAttributes(): array
    {
        return [];
    }

    public function defineGlobalSearchRelatedAttributes(): array
    {
        return [
            // Search in the 'title' and 'content' columns of the 'translations' relation
            'translation' => ['title', 'content', 'short_content'],

            // You could even search in deeply nested relations
            // 'categories.translation' => ['name', 'description']
        ];
    }
}
