<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use HMsoft\Cms\Models\GeneralModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;


class FcmToken extends GeneralModel
{
    protected $guarded = ['id'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
