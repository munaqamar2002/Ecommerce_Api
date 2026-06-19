<?php

namespace HMsoft\Cms\Repositories\Eloquent;

use HMsoft\Cms\Models\BusinessSetting;
use HMsoft\Cms\Repositories\Contracts\BusinessSettingRepositoryInterface;
use HMsoft\Cms\Traits\General\FileManagerTrait;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class BusinessSettingRepository implements BusinessSettingRepositoryInterface
{
    use FileManagerTrait;

    protected $cmsConfig;
    protected static array $customImageFolders = [];

    public function __construct(protected BusinessSetting $model)
    {
        $this->cmsConfig = app(\HMsoft\Cms\Support\CmsConfig::class);
    }

    /**
     * جلب جميع مفاتيح الصور ديناميكياً من الكونفج والمجلدات المخصصة
     */
    public static function getImageKeys(): array
    {
        $fields = config('cms_settings_schema.fields', []);
        $imageKeys = [];

        foreach ($fields as $key => $config) {
            if (isset($config['type']) && in_array($config['type'], ['image', 'file'])) {
                $imageKeys[] = $key;
            }
        }

        return array_unique(array_merge($imageKeys, array_keys(static::$customImageFolders)));
    }

    public static function registerImageSettings(array $settings): void
    {
        foreach ($settings as $key => $folder) {
            static::$customImageFolders[$key] = $folder;
        }
    }

    public function find(string $id): ?BusinessSetting
    {
        return $this->model->where('id', $id)->first();
    }

    public function all(): array
    {
        $cmsConfig = app(\HMsoft\Cms\Support\CmsConfig::class);
        $cmsFile = app(\HMsoft\Cms\Support\CmsFile::class);
        $assetDisk = $cmsFile->storageDisk('public');

        $settings = $this->model->select(['type', 'value'])->get();
        $web_config = $settings->pluck('value', 'type')->toArray();

        $imageKeys = static::getImageKeys();

        foreach ($imageKeys as $key) {
            if (isset($web_config[$key]) && !empty($web_config[$key])) {
                $fileName = $web_config[$key];
                $folder = static::getImageFolder($key);

                // إضافة التحقق من الروابط الكاملة (Defaults)
                if (str_starts_with($fileName, 'http')) {
                    $web_config[$key . '_url'] = $fileName;
                } else {
                    $fullPath = trim($folder, '/') . '/' . ltrim($fileName, '/');
                    $web_config[$key . '_url'] = $assetDisk->url($fullPath);
                }
            }
        }

        if (isset($web_config['cookie_setting'])) {
            $web_config['cookie_setting'] = (array) json_decode($web_config['cookie_setting'], true);
        }

        return $web_config;
    }

    public function update(string $id, array $data): bool
    {
        $model = $this->model->where('id', $id)->update($data);
        $this->refreshCache();
        return $model;
    }

    public function updateAll(array $data)
    {
        $allImages = static::getImageKeys();
        $updateData = collect($data)->except($allImages)->toArray();

        foreach ($allImages as $key) {
            $deleteKey = $key . "_delete_image";
            $oldImage = $this->model->where(['type' => $key])->value('value');

            // رفع صورة جديدة
            if (array_key_exists($key, $data) && $data[$key] instanceof \Illuminate\Http\UploadedFile) {
                $fileName = $this->updateAndUploadFile($key, $data[$key], $oldImage);
                $updateData[$key] = $fileName;
            }
            // حذف الصورة الحالية (يتم تفعيل هذا الشرط بفضل الـ Request الذي حول النص الفارغ لـ true)
            else if (array_key_exists($deleteKey, $data) && $data[$deleteKey] == true) {
                if ($oldImage) {
                    $this->deleteFileByFolderAndName($key, $oldImage);
                }
                $updateData[$key] = null;
            }
        }

        foreach ($updateData as $key => $value) {
            // تجاهل الـ flags الخاصة بالحذف حتى لا تُحفظ في قاعدة البيانات
            if (!str_ends_with($key, '_delete_image')) {
                $this->model->updateOrCreate(['type' => $key], ['value' => $value]);
            }
        }

        $this->refreshCache();
    }

    public function updateAndUploadFile($key, $file, string|null $oldFileName = null): bool|string
    {
        $folder = static::getImageFolder($key);
        return $oldFileName
            ? $this->updateFile("$folder/", $oldFileName, $file, disk: 'public')
            : $this->upload("$folder/", $file, disk: 'public');
    }

    public function deleteFileByFolderAndName($key, $file)
    {
        $folder = static::getImageFolder($key);
        $this->deleteFile($folder . '/' . $file, disk: 'public');
        return true;
    }

    public function handelImage($key, $image, $deleteImage): string|null
    {
        $oldImage = BusinessSetting::where(['type' => $key])->value('value');

        if (isset($image) && $deleteImage == false) {
            return $this->proceedImage($key, file: $image, oldFileName: $oldImage);
        } else if ($oldImage && $deleteImage == true) {
            $this->proceedImageDelete($key, $oldImage);
            return null;
        }

        return $oldImage;
    }

    public static function getImageFolder($key)
    {
        // 1. التحقق من السجل الديناميكي أولاً
        if (isset(static::$customImageFolders[$key])) {
            return static::$customImageFolders[$key];
        }

        // 2. التحقق من مسار الـ Folder داخل الـ Config الجديد
        $fields = config('cms_settings_schema.fields', []);
        if (isset($fields[$key]['folder'])) {
            $folder = $fields[$key]['folder'];
            // يمكنك تحويل القيم من الكونفج إلى مجلدات فعلية إن كانت أسماء مستعارة
            if ($folder === 'defaults') {
                return app(\HMsoft\Cms\Support\CmsConfig::class)->imageDir('defaults');
            }
            return $folder;
        }

        // 3. مسار افتراضي كإجراء احتياطي
        return 'business';
    }

    public function proceedImage($key, $file, string|null $oldFileName = null): bool|string
    {
        $folder = static::getImageFolder($key);
        $result = $oldFileName
            ? $this->updateFile("$folder/", $oldFileName, $file, disk: 'public')
            : $this->upload("$folder/", $file, disk: 'public');

        $this->refreshCache();
        return $result;
    }

    public function proceedImageDelete($key, $file)
    {
        $folder = static::getImageFolder($key);
        $this->deleteFile($folder . '/' . $file, disk: 'public');
        $this->refreshCache();
        return true;
    }

    public function refreshCache(): mixed
    {
        if (Schema::hasTable('business_settings')) {
            Cache::forget('business_settings');
            return Cache::rememberForever('business_settings', fn() => $this->all());
        }
        return [];
    }
}
