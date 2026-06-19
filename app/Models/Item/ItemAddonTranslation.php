<?php

namespace App\Models\Item;

use App\Models\GeneralModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ItemAddonTranslation extends GeneralModel
{
    protected $table = 'item_addon_translations';
    public $timestamps = false;

    protected $fillable = [
        'item_addon_id',
        'locale',
        'title',
    ];

    public function addon(): BelongsTo
    {
        return $this->belongsTo(ItemAddon::class, 'item_addon_id');
    }
}
