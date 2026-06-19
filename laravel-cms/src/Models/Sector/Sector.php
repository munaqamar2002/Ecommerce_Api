<?php

namespace HMsoft\Cms\Models\Sector;

use HMsoft\Cms\Models\Content\Post;
use HMsoft\Cms\Models\GeneralModel;
use HMsoft\Cms\Models\Shared\Category;
use HMsoft\Cms\Traits\Media\HasCmsMedia;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Sector extends GeneralModel
{

    use HasCmsMedia;

    /**
     * Table Name In Database.
     */
    protected $table = "sectors";

    protected array $cmsMediaFields = ['image'];

    public string $cmsMediaSet = 'items';

    /**
     * The attributes that aren't mass assignable.
     *
     * @var array<string>|bool
     */
    protected $guarded = ['id'];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
            'publish_at' => 'datetime',
        ];
    }

    /**
     * Get all of the translations for the Sector
     *
     * @return \Illuminate\Database\Eloquent\Relations\HasMany
     */
    public function translations(): HasMany
    {
        return $this->hasMany(SectorTranslation::class, 'sector_id');
    }

    public function translation()
    {
        return $this->hasOne(SectorTranslation::class, 'sector_id')
            ->where('locale', app()->getLocale());
    }


    public function categories(): HasMany
    {
        return $this->hasMany(Category::class, 'sector_id');
    }


    /*
    |--------------------------------------------------------------------------
    | AutoFilterable Interface Implementation (The New Advanced Way)
    |--------------------------------------------------------------------------
    */

    public function defineRelationships(): array
    {
        return [
            // 'Public API Name' => 'eloquentMethodName'
            'translation' => 'translation',
            'categories' => 'categories',
        ];
    }

    public function defineFieldSelectionMap(): array
    {
        $defaultMap = parent::defineFieldSelectionMap();

        $customMap = [
            // 'Public API Name' => 'relationship_name.column_name' OR 'base_column'
            'title' => 'translation.title',
            'content' => 'translation.content',
            'short_content' => 'translation.short_content',
            'image_url' => 'image',
        ];

        return array_merge($defaultMap, $customMap);
    }


    public function defineFilterableAttributes(): array
    {
        $baseColumns = parent::defineFilterableAttributes();

        $relatedAttributes = [
            'translation.title',
            'translation.content',
            'translation.short_content',
        ];

        return array_merge($baseColumns, $relatedAttributes);
    }

    public function defineSortableAttributes(): array
    {
        $baseColumns = parent::defineSortableAttributes();

        $relatedAttributes = [
            'translation.title',
            'translation.content',
            'translation.short_content',
        ];

        return array_merge($baseColumns, $relatedAttributes);
    }

    public function defineGlobalSearchBaseAttributes(): array
    {
        return [];
    }

    public function defineGlobalSearchTranslationAttributes(): array
    {
        return [
            'translation' => ['title', 'content', 'short_content'],
        ];
    }
}
