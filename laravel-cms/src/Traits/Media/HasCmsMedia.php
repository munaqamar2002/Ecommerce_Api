<?php

namespace HMsoft\Cms\Traits\Media;

use HMsoft\Cms\Facades\CMSMedia;
use HMsoft\Cms\Models\Shared\Category;
use HMsoft\Cms\Models\Shared\Medium;
use HMsoft\Cms\Models\Shop\Item;
use HMsoft\Cms\Models\Shared\Categorizable;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Facades\Schema;

trait HasCmsMedia
{
    public function initializeHasCmsMedia()
    {
        // if (property_exists($this, 'cmsMediaFields')) {
        //     foreach ($this->cmsMediaFields as $field) {
        //         $this->appends[] = $field . '_url';
        //     }
        // }
    }

    // داخل ملف HasCmsMedia.php

    // public function getAttribute($key)
    // {
    //     if (preg_match('/^(.+)_url(?:_(.+))?$/', $key, $matches)) {
    //         $field = $matches[1];
    //         $suffix = $matches[2] ?? null;

    //         if (isset($this->cmsMediaFields) && in_array($field, $this->cmsMediaFields)) {

    //             if (empty($this->attributes[$field]) && ($this->cmsNoPlaceholder ?? false)) {
    //                 return null;
    //             }
    //             $url = CMSMedia::getUrl($this, $field);

    //             if (!$url) return null;

    //             if (filter_var($url, FILTER_VALIDATE_URL) && !str_contains($url, config('app.url'))) {
    //                 return $url;
    //             }

    //             if ($suffix) {
    //                 $pathInfo = pathinfo($url);
    //                 $ext = isset($pathInfo['extension']) ? "." . $pathInfo['extension'] : "";
    //                 return $pathInfo['dirname'] . '/' . $pathInfo['filename'] . "_{$suffix}" . $ext;
    //             }

    //             return $url;
    //         }
    //     }
    //     return parent::getAttribute($key);
    // }


    public function getAttribute($key)
    {
        // البحث عن الأنماط مثل icon_url أو icon_url_thumb
        if (preg_match('/^(.+)_url(?:_(.+))?$/', $key, $matches)) {
            $field = $matches[1];
            $suffix = $matches[2] ?? null;

            // التأكد من أن الحقل معرف ضمن حقول الميديا في الموديل
            if (isset($this->cmsMediaFields) && in_array($field, $this->cmsMediaFields)) {

                // إذا كان الحقل فارغاً في قاعدة البيانات
                if (empty($this->attributes[$field])) {

                    // 1. التحقق من وجود خاصية تمنع الـ Placeholder يدوياً في الموديل
                    if ($this->cmsNoPlaceholder ?? false) {
                        return null;
                    }

                    // 2. التحقق من الإعدادات: إذا كان الـ Placeholder مضبوطاً كـ null في config
                    // نقوم بالبحث في الإعدادات تحت حقول الميديا أو الموديل
                    $placeholder = config("cms.media.placeholders.fields.{$field}")
                        ?? config("cms.media.placeholders.models.{$this->getMorphClass()}");

                    if (is_null($placeholder)) {
                        return null;
                    }
                }

                // جلب الرابط عبر الفاساد المخصص للميديا
                $url = CMSMedia::getUrl($this, $field);

                if (!$url) return null;

                // إذا كان الرابط خارجياً (URL كامل) لا يحتاج لمعالجة اللاحقة (Suffix)
                if (filter_var($url, FILTER_VALIDATE_URL) && !str_contains($url, config('app.url'))) {
                    return $url;
                }

                // معالجة الصور المصغرة (Thumbnails) بناءً على اللاحقة (مثل _thumb)
                if ($suffix) {
                    $pathInfo = pathinfo($url);
                    $ext = isset($pathInfo['extension']) ? "." . $pathInfo['extension'] : "";
                    return $pathInfo['dirname'] . '/' . $pathInfo['filename'] . "_{$suffix}" . $ext;
                }

                return $url;
            }
        }

        return parent::getAttribute($key);
    }


    // public function getAttribute($key)
    // {
    //     // دعم نمط: field_url_suffix (مثلاً: image_url_thumb)
    //     if (preg_match('/^(.+)_url(?:_(.+))?$/', $key, $matches)) {
    //         $field = $matches[1];
    //         $suffix = $matches[2] ?? null;

    //         if (isset($this->cmsMediaFields) && in_array($field, $this->cmsMediaFields)) {
    //             $url = CMSMedia::getUrl($this, $field);

    //             // 1. فحص إذا كان الرابط خارجياً: إذا كان كذلك نعيده كما هو لكافة الأحجام
    //             if (filter_var($url, FILTER_VALIDATE_URL) && !str_contains($url, config('app.url'))) {
    //                 return $url;
    //             }

    //             // 2. إذا كان رابطاً محلياً، نطبق منطق اللاحقة (Suffix)
    //             if ($suffix) {
    //                 $pathInfo = pathinfo($url);
    //                 return $pathInfo['dirname'] . '/' . $pathInfo['filename'] . "_{$suffix}." . $pathInfo['extension'];
    //             }

    //             return $url;
    //         }
    //     }
    //     return parent::getAttribute($key);
    // }


    // public function getMediaObject(string $field): array
    // {
    //     // 1. جلب الرابط الأساسي (Original) ووضعه في مفتاح 'url'
    //     $mainUrl = $this->{$field . '_url'};
    //     $data = ['url' => $mainUrl];

    //     // 2. جلب المقاسات الأخرى بناءً على الـ Config
    //     $setName = $this->cmsMediaSet ?? null;
    //     $sets = config('cms.media.image_sets', []);

    //     $srcset = [];
    //     if ($setName && isset($sets[$setName])) {
    //         foreach ($sets[$setName] as $suffix => $dimensions) {
    //             $suffixUrl = $this->{$field . '_url_' . $suffix};

    //             // إضافة الرابط للمصفوفة باسم المقاس (مثل thumb)
    //             $data[$suffix] = $suffixUrl;

    //             // بناء الـ srcset إذا كان الرابط محلياً (لتحسين الأداء)
    //             if (isset($dimensions['width']) && !str_contains($mainUrl, 'http')) {
    //                 $srcset[] = "{$suffixUrl} {$dimensions['width']}w";
    //             }
    //         }
    //     }

    //     // 3. إضافة srcset إذا توفرت مقاسات
    //     if (!empty($srcset)) {
    //         $data['srcset'] = implode(', ', $srcset);
    //     }

    //     return $data;
    // }

    /**
     * تحويل حقل الميديا إلى كائن ذكي ومبسط للـ API
     */
    public function getMediaObject(string $field): array
    {
        $mainUrl = $this->{$field . '_url'};

        if (empty($this->attributes[$field]) && ($this->cmsNoPlaceholder ?? false)) {
            return [
                'url' => null,
                'thumb' => null,
                'medium' => null,
                'srcset' => null,
            ];
        }

        $data = ['url' => $mainUrl];
        $setName = $this->cmsMediaSet ?? null;
        $sets = config('cms.media.image_sets', []);
        $srcset = [];

        if ($setName && isset($sets[$setName])) {
            foreach ($sets[$setName] as $suffix => $dimensions) {
                $suffixUrl = $this->{$field . '_url_' . $suffix};

                $data[$suffix] = $suffixUrl;

                if ($suffixUrl && isset($dimensions['width'])) {
                    $srcset[] = "{$suffixUrl} {$dimensions['width']}w";
                }
            }
        }

        if (!empty($srcset)) {
            $data['srcset'] = implode(', ', $srcset);
        }

        return $data;
    }

    public function getMediaUrls(string $field): array
    {
        $originalUrl = $this->{$field . '_url'};
        $urls = ['original' => $originalUrl];

        $setName = $this->cmsMediaSet ?? null;
        $sets = config('cms.media.image_sets', []);

        if ($setName && isset($sets[$setName])) {
            foreach ($sets[$setName] as $suffix => $dimensions) {
                $urls[$suffix] = $this->{$field . '_url_' . $suffix};
            }
        }

        return $urls;
    }

    public function cmsMedia(): MorphMany
    {
        // فحص إذا كان الجدول موجوداً
        if (Schema::hasTable('media')) {
            return $this->morphMany(Medium::class, 'owner');
        }

        // إذا لم يكن موجوداً، نعيد علاقة "وهمية" لا تعيد نتائج لكنها تمنع الـ Crash
        // أو يمكن ربطها بموديل افتراضي لا يحتوي بيانات
        return $this->morphMany(Categorizable::class, 'owner')->whereRaw('1 = 0');
    }

    public static function bootHasCmsMedia()
    {
        static::deleted(fn($model) => $model->cleanupMediaFiles());
    }

    public function cleanupMediaFiles()
    {
        if (property_exists($this, 'cmsMediaFields')) {
            foreach ($this->cmsMediaFields as $field) {
                if (!empty($this->{$field})) CMSMedia::deleteFile($this->{$field});
            }
        }
        // check  if media table exists
        if (Schema::hasTable('media')) {
            $this->cmsMedia->each->delete();
        }
    }
}
