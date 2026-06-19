<?php

namespace HMsoft\Cms\Models\Statistics;

use HMsoft\Cms\Models\GeneralModel;
use HMsoft\Cms\Traits\Media\HasCmsMedia;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Class Statistics
 *
 * @property int $id Primary
 * @property mixed $title
 * @property string $value
 * @property string $icon
 * @property string $type
 * @property int $sort_number
 * @property bool $is_active
 * @property \Carbon\Carbon $created_at
 * @property \Carbon\Carbon $updated_at
 * @property int $created_by
 * @property int $updated_by
 *
 * @package HMsoft\Cms\Models
 */
class Statistics extends GeneralModel
{

    use HasCmsMedia;

    /**
     * Table Name In Database.
     */
    protected $table = "statistics";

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
            'id' => 'integer',
            'sort_number' => 'integer',
            'is_active' => 'boolean',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    /**
     * Get all of the translations for the Statistics.
     */
    public function translations(): HasMany
    {
        return $this->hasMany(StatisticsTranslation::class, 'statistics_id');
    }

    public function translation()
    {
        return $this->hasOne(StatisticsTranslation::class, 'statistics_id')
            ->where('locale', app()->getLocale());
    }

    /*
    |--------------------------------------------------------------------------
    | AutoFilterable Interface Implementation (The New Advanced Way)
    |--------------------------------------------------------------------------
    */

    public function getRelationshipsExtra(): array
    {
        return [
            'translations' => 'translations',
            'translation' => 'translation',
        ];
    }

    public function getFieldSelectionMapExtra(): array
    {

        return [
            'title' => 'translations.title',
            'value' => 'translations.value',
            'icon' => 'icon',
            'type' => 'type',
        ];
    }

    public function getFilterableExtra(): array
    {
        return [
            'title',
            'value',
        ];
    }

    public function getSortableExtra(): array
    {
        return [
            'title',
            'value',
        ];
    }


    public function defineGlobalSearchRelatedAttributes(): array
    {
        return [
            'translation' => ['title'],
        ];
    }
}
