<?php

namespace App\Models\Item;

use App\Models\GeneralModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ItemTranslation extends GeneralModel
{
    
    protected $table = 'item_translations';
    public $timestamps = false;

    protected $fillable = [
        'item_id',
        'locale',
        'title',
        'short_content',
        'content',
        'slug',
        'meta_title',
        'meta_description',
        'meta_keywords',
    ];

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }
}
