<?php

namespace App\Models\Item;

use App\Models\GeneralModel;
use HMsoft\Cms\Data\ColumnSortData;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Collection;

class ItemRelationship extends GeneralModel
{
    protected $table = 'item_relationships';
    public $timestamps = false;
    protected $guarded = ['id'];

    protected $casts = [
        'sort_number' => 'integer',
    ];

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class, 'item_id');
    }

    public function relatedItem(): BelongsTo
    {
        return $this->belongsTo(Item::class, 'related_item_id');
    }



    public function cmsDefaultSorts(): Collection
    {
        return collect([
            new ColumnSortData(id: 'sort_number', desc: true)
        ]);
    }

    public function getSortableExtra(): array
    {
        return [
            'sort_number',
        ];
    }

    protected static function booted()
    {
        static::created(function ($relationship) {
            if ($relationship->type === 'related') {
                static::firstOrCreate([
                    'item_id'         => $relationship->related_item_id,
                    'related_item_id' => $relationship->item_id,
                    'type'            => 'related'
                ]);
            }
        });

        static::deleted(function ($relationship) {
            if ($relationship->type === 'related') {
                static::where([
                    'item_id'         => $relationship->related_item_id,
                    'related_item_id' => $relationship->item_id,
                    'type'            => 'related'
                ])->delete();
            }
        });
    }
}
