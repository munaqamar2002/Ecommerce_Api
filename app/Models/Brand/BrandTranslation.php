<?php

namespace App\Models\Brand;

use App\Models\GeneralModel;

class BrandTranslation extends GeneralModel
{
    public $timestamps = false;
    protected $fillable = ['locale', 'name', 'description'];
}
