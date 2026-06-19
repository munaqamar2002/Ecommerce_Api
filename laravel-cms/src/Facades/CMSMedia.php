<?php

namespace HMsoft\Cms\Facades;

use Illuminate\Support\Facades\Facade;

/**
 * @method static string getUrl(\Illuminate\Database\Eloquent\Model $model, string $field)
 * @method static string upload(\Illuminate\Http\UploadedFile $file, string $directory, string $disk = null, string $sizeSet = null)
 * @method static bool deleteFile(string $path, string $disk = null)
 * @method static string getPlaceholder(\Illuminate\Database\Eloquent\Model $model, string $field)
 * @method static void deleteFiles(array $paths, ?string $disk = null)
 */
class CMSMedia extends Facade
{
    /**
     * الحصول على الاسم المسجل للمكون في الـ Container.
     */
    protected static function getFacadeAccessor()
    {
        return 'cms-media';
    }
}