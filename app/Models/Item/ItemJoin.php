<?php

namespace App\Models\Item;

use App\Models\GeneralModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ItemJoin extends GeneralModel
{
    protected $table = 'item_joins';
    public $timestamps = false;
    protected $guarded = ['id'];

    protected $casts = [
        'quantity' => 'integer',
    ];

    public function childItem(): BelongsTo
    {
        return $this->belongsTo(Item::class, 'child_item_id');
    }

    public function parentItem(): BelongsTo
    {
        return $this->belongsTo(Item::class, 'parent_item_id');
    }

}
