<?php

namespace HMsoft\Cms\Models\OurValue;

use Illuminate\Database\Eloquent\Model;

class OurValueTranslation extends Model
{
    protected $table = "our_values_translations";

    public $timestamps = false;


    protected $guarded  = [
        'id',
    ];
}
