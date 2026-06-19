<?php

namespace App\Models;

use App\Models\Item\Item;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Favorite extends GeneralModel
{
    protected $table = 'favorites';

    protected $guarded = ['id'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }
}

