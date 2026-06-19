<?php

namespace HMsoft\Cms\Support;

use HMsoft\Cms\Models\BusinessSetting;

class CmsConfig
{
    public function get(string $key, $default = null)
    {
        return config("cms_constants.{$key}", $default);
    }

    /**
     * جلب إعدادات النظام مع خيار استخدام الكاش
     * * @param string $name اسم الإعداد
     * @param bool $useCache هل تريد جلب البيانات من الكاش؟ (الافتراضي: true)
     */
    public function getWebConfig(string $name, bool $useCache = true)
    {
        // 1. محاولة الجلب من الكاش إذا كان مفعلاً
        if ($useCache) {
            // جلب مصفوفة الإعدادات من الكاش
            $cachedSettings = cache('business_settings');

            // التحقق من وجود الكاش وأن المفتاح المطلوب موجود بداخله
            if (is_array($cachedSettings) && array_key_exists($name, $cachedSettings)) {
                $value = $cachedSettings[$name];

                // إذا كانت القيمة نصية (String)، نحاول فك تشفيرها كـ JSON
                if (is_string($value)) {
                    $decoded = json_decode($value, true);
                    return is_null($decoded) ? $value : $decoded;
                }

                // إذا كانت القيمة مفكوكة التشفير مسبقاً أو مصفوفة (مثل الروابط _url) نعيدها مباشرة
                return $value;
            }
        }

        // 2. الجلب المباشر من قاعدة البيانات (Fall-back) 
        // يعمل في حال كان $useCache = false أو إذا لم يتم العثور على المفتاح في الكاش
        $data = BusinessSetting::where(['type' => $name])->first();
        if (isset($data)) {
            $decoded = json_decode($data['value'], true);
            return is_null($decoded) ? $data['value'] : $decoded;
        }

        return null;
    }

    public function getSettings($object, $type)
    {
        foreach ($object as $setting) {
            if ($setting['type'] == $type) {
                return $setting;
            }
        }
        return null;
    }

    public function imageDir(string $type): string
    {
        return $this->get("image_directories.{$type}", $type);
    }

    public function fileSetting(string $key, $default = null)
    {
        return $this->get("files.{$key}", $default);
    }

    public function contentSetting(string $key, $default = null)
    {
        return $this->get("content.{$key}", $default);
    }
}
