<?php

namespace HMsoft\Cms\Models\Shared;

use HMsoft\Cms\Models\GeneralModel;
use Illuminate\Database\Eloquent\Relations\HasMany;
use HMsoft\Cms\Traits\Categories\Categorizable;
use HMsoft\Cms\Traits\Media\HasCmsMedia;

/**
 * Polymorphic Download Model.
 * Can be attached to any model (e.g., Post, Product).
 */
class DownloadItem extends GeneralModel
{
    use Categorizable, HasCmsMedia;

    /**
     * The table associated with the model.
     * @var string
     */
    protected $table = 'download_items';

    /**
     * The attributes that aren't mass assignable.
     * @var array<string>|bool
     */
    protected $guarded = ['id'];

    /**
     * The attributes that should be cast.
     * @var array
     */
    protected function casts(): array
    {
        return [
            'sort_number' => 'integer',
            'is_active' => 'boolean',
        ];
    }


    /**
     * Get all of the translations for the download.
     */
    public function translations(): HasMany
    {
        return $this->hasMany(DownloadItemTranslation::class, 'download_item_id');
    }

    public function translation()
    {
        return $this->hasOne(DownloadItemTranslation::class, 'download_item_id')
            ->where('locale', app()->getLocale());
    }

    public function downloads()
    {
        return $this->hasMany(Download::class, 'download_item_id');
    }


    /**
     * Get all of the links for the DownloadItem
     *
     * @return \Illuminate\Database\Eloquent\Relations\HasMany
     */
    public function links(): HasMany
    {
        return $this->hasMany(DownloadItemLink::class, 'download_item_id', 'id');
    }

    protected function getRelationshipsExtra(): array
    {
        return [
            'translation' => 'translation',
            'translations' => 'translations',
            'categories' => 'categories',
            'downloads' => 'downloads',
        ];
    }

    public function getFieldSelectionMapExtra(): array
    {
        return [
            'title' => 'translation.title',
        ];
    }

    public function getFilterableExtra(): array
    {
        return [
            'title',
            'categories.id',
        ];
    }

    public function getSortableExtra(): array
    {
        return [
            'title',
        ];
    }

    public function defineGlobalSearchRelatedAttributes(): array
    {
        return [
            'translation' => ['title'],
        ];
    }
}
