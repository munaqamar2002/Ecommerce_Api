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


    /**
     * الحقول الأساسية للصور في المكتبة
     */
    protected static array $imageKeys = [
        'company_logo',
        'company_fav_icon',
        'footer_logo',
    ];

    /**
     * سجل المجلدات المخصصة للمفاتيح الإضافية
     */
    protected static array $customImageFolders = [];

    public static $defaultImages = [
        'default_brand_image',
        'default_category_image',
        'default_property_image',
        'default_city_image',
        'default_item_image',
        'default_service_image',
        'default_feature_image',
        'default_statistic_image',
        'default_blog_image',
        'default_rewad_image',
        'default_partner_image',
        'default_organization_image',
        'default_team_image',
        'default_slider_image',
        'default_portfolio_image',
        'default_user_image',
    ];

    public function __construct(protected BusinessSetting $model)
    {
        $this->cmsConfig = app(\HMsoft\Cms\Support\CmsConfig::class);
    }

    /**
     * دالة لتسجيل مفاتيح صور إضافية ومجلداتها من خارج المكتبة
     */
    public static function registerImageSettings(array $settings): void
    {
        foreach ($settings as $key => $folder) {
            if (!in_array($key, static::$imageKeys)) {
                static::$imageKeys[] = $key;
            }
            static::$customImageFolders[$key] = $folder;
        }
    }

    public static function getImageKeys(): array
    {
        return static::$imageKeys;
    }


    public function find(string $id): ?BusinessSetting
    {
        return $this->model->where('id', $id)->first();
    }

    /**
     * EN: Corrected 'all' method to include the specific folder in the generated URL.
     * AR: دالة 'all' المصححة لتضمين المجلد المحدد في الرابط المولد.
     */
    public function all(): array
    {
        $cmsConfig = app(\HMsoft\Cms\Support\CmsConfig::class);
        $cmsFile = app(\HMsoft\Cms\Support\CmsFile::class);
        $assetDisk = $cmsFile->storageDisk('public');

        $settings = $this->model->select(['type', 'value'])->get();
        $web_config = $settings->pluck('value', 'type')->toArray();

        // مصفوفة المفاتيح التي تعامل كصور (الأساسية + المسجلة ديناميكياً)
        $imageKeys = array_merge(static::$imageKeys, array_keys(static::$customImageFolders));

        foreach ($imageKeys as $key) {
            if (isset($web_config[$key]) && !empty($web_config[$key])) {
                $fileName = $web_config[$key];

                // 💡 جلب المجلد الصحيح للمفتاح الحالي (مثل payments/sham_cash)
                $folder = static::getImageFolder($key);

                // بناء المسار النسبي الصحيح (folder/filename.jpg)
                $fullPath = trim($folder, '/') . '/' . ltrim($fileName, '/');

                // توليد الرابط الكامل بناءً على المسار الصحيح
                $web_config[$key . '_url'] = $assetDisk->url($fullPath);
            }
        }

        // معالجة الصور الافتراضية (Defaults) كما هي
        $defaultImageFolderUrl = $assetDisk->url($cmsConfig->imageDir('defaults'));
        foreach (static::$defaultImages as $key) {
            if (isset($web_config[$key]) && !empty($web_config[$key])) {
                $web_config[$key] = $defaultImageFolderUrl . "/" . $web_config[$key];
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
        // استخدام المصفوفة الديناميكية التي تضم كل أنواع الصور
        $allImages = array_merge(static::$imageKeys, static::$defaultImages);

        $updateData = collect($data)->except($allImages)->toArray();

        foreach ($allImages as $key) {
            $deleteKey = $key . "_delete_image";
            $oldImage = $this->model->where(['type' => $key])->value('value');

            // رفع صورة جديدة
            if (array_key_exists($key, $data) && $data[$key] instanceof \Illuminate\Http\UploadedFile) {
                $fileName = $this->updateAndUploadFile($key, $data[$key], $oldImage);
                $updateData[$key] = $fileName;
            }
            // حذف الصورة الحالية
            else if (array_key_exists($deleteKey, $data) && $data[$deleteKey] == true) {
                if ($oldImage) {
                    $this->deleteFileByFolderAndName($key, $oldImage);
                }
                $updateData[$key] = null;
            }
        }

        // تحديث أو إنشاء الإعدادات
        foreach ($updateData as $key => $value) {
            $this->model->updateOrCreate(['type' => $key], ['value' => $value]);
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


    /** 
     * upload image or delete it.
     * @return string|null image  url or null
     */
    public function handelImage($key, $image, $deleteImage): string|null
    {
        $oldImage =  BusinessSetting::where(['type' => $key])->select('value')->first()?->value;
        $hasOldImage = is_null($oldImage);

        if (isset($image) && $deleteImage == false) {
            // new or update
            $fileName = $this->proceedImage($key, file: $image, oldFileName: $oldImage);
            $image = $fileName;
        } else if ($hasOldImage == true && $deleteImage == true) {
            // delete image.
            $this->proceedImageDelete($key, $oldImage);
            $image = null;
        }

        $this->refreshCache();

        return $image;
    }

    public static function getImageFolder($key)
    {
        $cmsConfig = app(\HMsoft\Cms\Support\CmsConfig::class);

        // 1. التحقق من السجل الديناميكي أولاً
        if (isset(static::$customImageFolders[$key])) {
            return static::$customImageFolders[$key];
        }

        // 2. التحقق من الصور الافتراضية
        if (str_starts_with($key, 'default_')) {
            return $cmsConfig->imageDir('defaults');
        }

        // 3. المجلدات الثابتة للمكتبة
        return match ($key) {
            'company_logo', 'company_fav_icon', 'footer_logo' => $cmsConfig->contentSetting('image_name'),
            'about_us_image' => $cmsConfig->imageDir('about_us'),
            'privacy_policy_image' => $cmsConfig->imageDir('privacy_policy'),
            'terms_of_service_image' => $cmsConfig->imageDir('term_of_service'),
            'term_and_condition_image' => $cmsConfig->imageDir('term_and_condition'),
            default => 'business',
        };
    }

    public function proceedImage($key, $file, string|null $oldFileName = null): bool|string
    {
        $folder = static::getImageFolder($key);
        return $oldFileName
            ? $this->updateFile("$folder/", $oldFileName, $file, disk: 'public')
            : $this->upload("$folder/", $file, disk: 'public');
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
