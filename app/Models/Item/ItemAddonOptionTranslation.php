<?php

namespace App\Models\Item;

use App\Models\GeneralModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ItemAddonOptionTranslation extends GeneralModel
{
    protected $table = 'item_addon_option_translations';
    public $timestamps = false;

    protected $fillable = [
        'item_addon_option_id',
        'locale',
        'title',
    ];

    public function option(): BelongsTo
    {
        return $this->belongsTo(ItemAddonOption::class, 'item_addon_option_id');
    }
}
