<?php

namespace App\Models;

use App\Models\GeneralModel;

class Versions extends GeneralModel
{

    /**
     * Table Name In Database.
     */
    protected $table = "applications_version";

    /**
     * The attributes that aren't mass assignable.
     *
     * @var array<string>|bool
     */
    protected $guarded = ['id'];

    /**
     * Indicates if the IDs are auto-incrementing.
     *
     * @var bool
     */
    public $incrementing = false;

    protected static function boot()
    {
        parent::boot();
    }
}
