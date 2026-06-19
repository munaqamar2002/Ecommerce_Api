<?php

namespace App\Models\Item;

use App\Models\GeneralModel;
use HMsoft\Cms\Data\ColumnSortData;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

class ItemAddonOption extends GeneralModel
{
    protected $table = 'item_addon_options';
    public $timestamps = false;
    protected $guarded = ['id'];

    protected $casts = [
        'price' => 'decimal:2',
        'is_default' => 'boolean',
        'sort_number' => 'integer',
    ];

    public function addon(): BelongsTo
    {
        return $this->belongsTo(ItemAddon::class, 'item_addon_id');
    }

    public function translations(): HasMany
    {
        return $this->hasMany(ItemTranslation::class, 'item_addon_option_id');
    }

    public function translation()
    {
        return $this->hasOne(ItemTranslation::class, 'item_addon_option_id')
            ->where('locale', app()->getLocale());
    }

    // =================================================================
    // AutoFilterable Settings
    // =================================================================


    public function cmsDefaultSorts(): Collection
    {
        return collect([
            new ColumnSortData(id: 'sort_number', desc: true)
        ]);
    }


    public function getRelationshipsExtra(): array
    {
        return [
            'translations' => 'translations',
            'translation' => 'translation',
            'addon'        => 'addon',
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
            'price',
            'is_default',
        ];
    }

    public function getSortableExtra(): array
    {
        return [
            'title',
            'price',
            'sort_number',
        ];
    }

    public function defineGlobalSearchRelatedAttributes(): array
    {
        return [
            'translation' => ['title'],
        ];
    }
}
