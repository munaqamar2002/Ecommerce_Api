<?php

namespace App\Models\Item;

use App\Models\GeneralModel;
use HMsoft\Cms\Models\Shared\Category;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ItemPrice extends GeneralModel
{
    protected $table = 'item_tiered_prices';

    protected $guarded = [
        'id',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'item_id' => 'integer',
            'price_category_id' => 'integer',
            'cms_price_type' => 'string',
        ];
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class, 'item_id');
    }

    public function priceCategory(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'price_category_id');
    }

    public function userCategory(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'user_category_id');
    }
}
