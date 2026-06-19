<?php

namespace App\Models\Item;

use App\Models\GeneralModel;
use App\Models\Item\Item;
use HMsoft\Cms\Data\ColumnSortData;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use HMsoft\Cms\Traits\Translations\HasTranslations;
use HMsoft\Cms\Traits\Media\HasCmsMedia;
use Illuminate\Support\Collection;

class ItemAddon extends GeneralModel
{
    use HasTranslations, HasCmsMedia;

    protected $table = 'item_addons';
    public $timestamps = false;
    protected $guarded = ['id'];

    protected array $cmsMediaFields = ['image'];


    protected $casts = [
        'price' => 'decimal:2',
        'is_required' => 'boolean',
        'sort_number' => 'integer',
    ];


    public function getTranslationModelName(): string
    {
        return ItemAddonTranslation::class;
    }

    public function getTranslationRelationKey(): string
    {
        return 'item_addon_id';
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    public function options(): HasMany
    {
        return $this->hasMany(ItemAddonOption::class, 'item_addon_id');
    }


    public function cmsDefaultSorts(): Collection
    {
        return collect([
            new ColumnSortData(id: 'sort_number', desc: true)
        ]);
    }


    // =================================================================
    // AutoFilterable Settings
    // =================================================================

    public function defineRelationships(): array
    {
        return [
            'translations' => 'translations',
            'item'         => 'item',
            // 💡 التحميل المتسلسل: إذا طلب الخيارات، احمل الخيارات وترجماتها
            'options'      => ['options', 'options.translations'],
        ];
    }

    public function defineFieldSelectionMap(): array
    {
        return array_merge(parent::defineFieldSelectionMap(), [
            'title' => 'translations.title',
            'image_url' => 'image',
        ]);
    }

    public function defineFilterableAttributes(): array
    {
        return array_merge(parent::defineFilterableAttributes(), [
            'translations.title',
            'type',
            'price',
            'is_required',
        ]);
    }

    public function defineSortableAttributes(): array
    {
        return array_merge(parent::defineSortableAttributes(), [
            'translations.title',
            'price',
            'sort_number',
        ]);
    }

    public function defineGlobalSearchRelatedAttributes(): array
    {
        return [
            'translations' => ['title'],
        ];
    }
}
