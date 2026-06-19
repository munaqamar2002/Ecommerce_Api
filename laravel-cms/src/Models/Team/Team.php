<?php

namespace HMsoft\Cms\Models\Team;

use HMsoft\Cms\Models\GeneralModel;
use Illuminate\Database\Eloquent\Relations\HasMany;
use HMsoft\Cms\Traits\Media\HasCmsMedia;

/**
 * Class Team
 *
 * @property int $id Primary
 * @property mixed $name
 * @property string $image
 * @property mixed $job
 * @property mixed $facebook_link
 * @property mixed $twitter_link
 * @property mixed $google_plus_link
 * @property mixed $vimeo_link
 * @property mixed $youtube_link
 * @property mixed $pinterest_link
 * @property \Carbon\Carbon $created_at
 * @property \Carbon\Carbon $updated_at
 *
 * @package HMsoft\Cms\Models
 */
class Team extends GeneralModel
{

    use HasCmsMedia;

    /**
     * Table Name In Database.
     */
    protected $table = "teams";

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
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }


    public function translations(): HasMany
    {
        return $this->hasMany(TeamTranslation::class, 'team_id');
    }

    public function translation()
    {
        return $this->hasOne(TeamTranslation::class, 'team_id')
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
            'translations' => 'translations',
            'translation' => 'translation',
        ];
    }

    public function getFieldSelectionMapExtra(): array
    {
        return [
            'name' => 'translation.name',
            'job' => 'translation.job',
            'image_url' => 'image',
        ];
    }

    public function getFilterableExtra(): array
    {
        return [
            'translation.name',
            'translation.job',
        ];
    }

    public function getSortableExtra(): array
    {
        return [
            'translationsname',
            'translationsjob',
        ];
    }

    public function defineGlobalSearchRelatedAttributes(): array
    {
        return [
            'translation' => ['name', 'job'],
        ];
    }
}
