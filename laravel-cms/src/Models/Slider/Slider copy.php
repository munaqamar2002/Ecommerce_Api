<?php

namespace HMsoft\Cms\Models\Slider;

use HMsoft\Cms\Enums\SliderTypeEnum;
use HMsoft\Cms\Models\GeneralModel;
use HMsoft\Cms\Models\Shared\Category;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Class Slider
 *
 * @property int $id Primary
 * @property mixed $is_active
 * @property string $image
 * @property mixed $type
 * @property mixed $published
 * @property mixed $resource_type
 * @property int $resource_id
 * @property mixed $background_color
 * @property \Carbon\Carbon $from_time
 * @property \Carbon\Carbon $to_time
 * @property int $sort_number
 * @property \Carbon\Carbon $created_at
 * @property \Carbon\Carbon $updated_at
 * @property int $created_by
 * @property int $updated_by
 *
 * @package HMsoft\Cms\Models
 */
class Slider extends GeneralModel
{

    /**
     * Table Name In Database.
     */
    protected $table = "sliders";

    /**
     * The attributes that aren't mass assignable.
     *
     * @var array<string>|bool
     */
    protected $guarded = ['id'];

    protected $appends = ['image_url'];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'id'          => 'integer',
            'sort_number' => 'integer',
            'is_active'   => 'boolean',
            'from_time'   => 'datetime',
            'to_time'     => 'datetime',
            'created_at'  => 'datetime',
            'updated_at'  => 'datetime',
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | AutoFilterable Interface Implementation (The New Advanced Way)
    |--------------------------------------------------------------------------
    */

    /**
     * {@inheritdoc}
     * This is the most important new method. It tells the JoinManager which
     * relationships are available for joining. The key is the API-friendly name,
     * and the value is the actual Eloquent method name on this model.
     */
    public function defineRelationships(): array
    {
        return [
            'translations' => 'translations',
            'resource'     => 'resource',
        ];
    }

    public function defineFieldSelectionMap(): array
    {
        $defaultMap = parent::defineFieldSelectionMap();

        return array_merge($defaultMap, [
            'id'               => 'id',
            'type'             => 'type',
            'is_active'        => 'is_active',
            'media_type'       => 'media_type',
            'media'            => 'media',
            'sort_number'      => 'sort_number',

            'resource_type'    => 'resource_type',
            'resource_id'      => 'resource_id',

            'from_time'        => 'from_time',
            'to_time'          => 'to_time',

            'styles.background_color' => 'background_color',
            'styles.text_color'       => 'text_color',
            'styles.content_position' => 'content_position',

            'texts.title'       => 'translations.title',
            'texts.sub_title'   => 'translations.sub_title',
            'texts.button_text' => 'translations.button_text',
            'texts.content'     => 'translations.content',
            'texts.url'         => 'translations.url',
        ]);
    }

    public function defineFilterableAttributes(): array
    {
        return array_merge(parent::defineFilterableAttributes(), [
            'is_active',
            'type',
            'resource_type',
            'resource_id',
            'media_type',
            'content_position',
            'created_at',
        ]);
    }

    public function defineSortableAttributes(): array
    {
        return array_merge(parent::defineSortableAttributes(), [
            'sort_number',
            'created_at',
            'from_time',
            'to_time'
        ]);
    }

    public function defineGlobalSearchTranslationAttributes(): array
    {
        return ['title', 'content', 'sub_title'];
    }

    public function defineTranslationTableName(): ?string
    {
        return 'sliders_translations';
    }

    public function defineForeignKeyInTranslationTable(): ?string
    {
        return 'slider_id';
    }

    /**
     * Get all of the translations for the Slider
     *
     * @return \Illuminate\Database\Eloquent\Relations\HasMany
     */
    public function translations(): HasMany
    {
        return $this->hasMany(SliderTranslation::class, foreignKey: 'slider_id', localKey: 'id');
    }

    public function scopePublished(Builder $query)
    {
        $query->where('published', true);
    }

    public function scopePopup(Builder $query)
    {
        $query->where('type', SliderTypeEnum::popup);
    }

    public function scopeHeader(Builder $query)
    {
        $query->where('type', SliderTypeEnum::header);
    }

    public function scopeFooter(Builder $query)
    {
        $query->where('type', SliderTypeEnum::footer);
    }

    public function scopeActive(Builder $query)
    {
        $query->where('is_active', true);
    }

    /**
     * Get the category that owns the Slider
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function category(): BelongsTo
    {
        return   $this->belongsTo(Category::class, 'resource_id', 'id');
    }

    public function scopeActiveInPeriod(Builder $query)
    {
        $now = now();
        $query->where('is_active', true)
            ->where(function ($wq) use ($now) {
                $wq->whereRaw(
                    "(from_time IS NULL AND to_time IS NULL)"
                )->orWhereRaw(
                    "(
                    ( from_time IS NOT NULL AND to_time IS NOT NULL) AND ('$now' <= to_time AND '$now' >= from_time )
                )"
                )->orWhereRaw(
                    "(
                    ( from_time IS NOT NULL AND to_time IS NULL) AND  ( '$now' >= from_time)
                )"
                )->orWhereRaw(
                    "(
                    ( from_time IS  NULL AND to_time IS NOT NULL) AND  ('$now' <= to_time)
                )"
                );
            });
    }
}
