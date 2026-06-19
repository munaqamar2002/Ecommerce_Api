<?php

namespace App\Models\Item;

use App\Models\GeneralModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use HMsoft\Cms\Models\Shared\AttributeOption;
use HMsoft\Cms\Traits\Media\HasCmsMedia;

class ItemVariation extends GeneralModel
{

    use HasCmsMedia;

    protected $table = 'item_variations';
    public $timestamps = false;
    protected $guarded = ['id'];

    protected array $cmsMediaFields = ['image'];


    protected $casts = [
        'price' => 'decimal:2',
        'stock_quantity' => 'integer',
        'manage_stock' => 'boolean',
        'is_active' => 'boolean',
    ];

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    public function getMorphClass()
    {
        return 'item_variation';
    }

    /**
     */
    public function attributeOptions(): BelongsToMany
    {
        return $this->belongsToMany(
            AttributeOption::class,
            'item_variation_options',
            'item_variation_id',
            'attribute_option_id'
        );
    }
}
