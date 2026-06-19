<?php

namespace HMsoft\Cms\Models\Organizations;

use HMsoft\Cms\Models\GeneralModel;
use HMsoft\Cms\Traits\Media\HasCmsMedia;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Class Organization
 *
 * @property int $id Primary
 * @property string $image
 * @property \Carbon\Carbon $created_at
 * @property \Carbon\Carbon $updated_at
 * @property int $created_by
 * @property int $updated_by
 *
 * @package HMsoft\Cms\Models
 */
class Organization extends GeneralModel
{

    use HasCmsMedia;

    protected $table = "organizations";
    protected $guarded = ['id'];



    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'id' => 'integer',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
            'publish_at' => 'datetime',
        ];
    }

    public  function getMorphClass()
    {
        return 'organization';
    }

    public function scopeOfType($query, $type)
    {
        return $query->where('type', $type);
    }


    // =================================================================
    // RELATIONS
    // =================================================================

    /**
     * Get all of the translations for the Organization 
     *
     * @return \Illuminate\Database\Eloquent\Relations\HasMany
     */
    public function translations(): HasMany
    {
        return $this->hasMany(OrganizationTranslation::class, 'organization_id');
    }

    public function translation()
    {
        return $this->hasOne(OrganizationTranslation::class, 'organization_id')
            ->where('locale', app()->getLocale());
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
        ];
    }

    public function defineFieldSelectionMap(): array
    {
        $defaultMap = parent::defineFieldSelectionMap();

        $customMap = [
            // 'Public API Name' => 'relationship_name.column_name' OR 'base_column'
            'name'             => 'translation.name',
            'content'          => 'translation.content',
            'short_content'    => 'translation.short_content',
            'image_url'        => 'image',
        ];

        return array_merge($defaultMap, $customMap);
    }

    public function defineFilterableAttributes(): array
    {
        $baseColumns = parent::defineFilterableAttributes();

        $relatedAttributes = [
            'translation.name',
            'translation.content',
            'translation.short_content',
        ];

        return array_merge($baseColumns, $relatedAttributes);
    }

    public function defineGlobalSearchBaseAttributes(): array
    {
        return [];
    }

    public function defineGlobalSearchRelatedAttributes(): array
    {
        return [
            // Search in the 'title' and 'content' columns of the 'translation' relation
            'translation' => ['name', 'content', 'short_content'],
        ];
    }
}
