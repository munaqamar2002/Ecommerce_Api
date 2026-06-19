<?php

namespace HMsoft\Cms\Support;

use Illuminate\Support\Facades\Storage;
use Illuminate\Filesystem\FilesystemAdapter;

class CmsFile
{
    /**
     * جلب نسخة من قرص التخزين.
     */
    public static function storageDisk(?string $disk = null): FilesystemAdapter
    {
        return Storage::disk($disk ?? config('filesystems.default'));
    }
}
