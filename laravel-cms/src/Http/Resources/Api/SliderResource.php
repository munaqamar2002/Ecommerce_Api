<?php

namespace HMsoft\Cms\Http\Resources\Api;

use HMsoft\Cms\Contracts\Sliderable;
use HMsoft\Cms\Http\Resources\BaseJsonResource;
use Illuminate\Http\Request;

class SliderResource extends BaseJsonResource
{
    /**
     * بناء البيانات الأساسية (سيتم معالجتها لاحقاً بواسطة BaseJsonResource)
     */
    public function resolveData(Request $request)
    {

        $slider = $this->resource;

        $media = $slider->getMediaObject('media');
        $relatedModel = null;

        // 1. تحديد ما إذا كان النوع يمثل رابطاً خارجياً
        $isExternalLink = $slider->resource_type && in_array(strtolower($slider->resource_type), ['url', 'link', 'external']);

        // 2. الحماية الجوهرية: نمنع استدعاء العلاقة إذا كان النوع رابطاً خارجياً
        if (!$isExternalLink) {
            $relatedModel = $slider->resource;
        }

        // 💡 3. الذكاء المعماري: جلب الصورة من الـ Resource إذا كان السلايدر بدون صورة (Fallback)
        if (empty($media['url']) && $relatedModel) {
            
            // محاولة 1: استخدام دالة الفولباك المخصصة من واجهة Sliderable (إن وجدت)
            if ($relatedModel instanceof Sliderable && method_exists($relatedModel, 'getSliderFallbackImage')) {
            $fallback = $relatedModel->getSliderFallbackImage();
                if (is_array($fallback) && !empty($fallback['url'])) {
                $media = $fallback;
                } elseif (is_string($fallback) && !empty($fallback)) {
                    $media = ['url' => $fallback, 'media_type' => 'image'];
                }
            }

            // محاولة 2: جلب الصورة الافتراضية للمنتج/القسم مباشرة كخيار أخير
            if (empty($media['url']) && method_exists($relatedModel, 'getMediaObject')) {
                $fallbackMedia = $relatedModel->getMediaObject('media');
                
                // التحقق مما إذا كانت ميديا مفردة
                if (isset($fallbackMedia['url'])) {
                    $media = $fallbackMedia; 
                } 
                // التحقق مما إذا كانت مصفوفة صور (كما هو الحال في الـ Items)، فنأخذ أول صورة
                elseif (is_array($fallbackMedia) && isset($fallbackMedia[0]['url'])) {
                    $media = $fallbackMedia[0]; 
                }
            }

            // محاولة 3: السحب من رابط الصورة المباشر (image_url) إذا وجد
            if (empty($media['url']) && !empty($relatedModel->image_url)) {
                $media = ['url' => $relatedModel->image_url, 'media_type' => 'image'];
            }
        }

        // 4. اللوجيك الخاص بالرابط
        $finalUrl = $slider->url; 
        if (empty($finalUrl) && $isExternalLink) {
            $finalUrl = $slider->resource_id;
        }

        return [
            'id'               => $this->id,
            'type'             => $this->type,
            'is_active'        => $this->is_active,

            'resource_object' => $this->whenLoaded('resource', function () use ($request, $slider, $isExternalLink) {
                if ($isExternalLink || !$slider->resource) return null;

                // 🚀 كابح الدوران اللانهائي (THE LOOP BREAKER):
                // إذا كان المورد الأب (المنتج) قد قام بتحميل السلايدر مسبقاً، فهذا يعني أننا 
                // قادمون من المنتج. لذلك نرجع null لنمنع السلايدر من إرجاع المنتج مرة أخرى!
                if ($slider->resource->relationLoaded('slider_data')) {
                    return null; 
                }

                if ($slider->resource instanceof Sliderable && method_exists($slider->resource, 'sliderResource')) {
                    return $slider->resource->sliderResource()->toArray($request);
                }
                return $slider->resource;
            }),

            'resource_type'    => $this->resource_type,
            'resource_id'      => $this->resource_id,

            'background_color' => $this->background_color,
            'text_color'       => $this->text_color,
            'content_position' => $this->content_position,

            'title'            => $this->title,
            'sub_title'        => $this->sub_title,
            'button_text'      => $this->button_text,
            'content'          => $this->content,
            'url'              => $finalUrl,

            'from_time' => $this->from_time,
            'to_time'   => $this->to_time,

            'sort_number'      => $this->sort_number,

            'media' => $media,
            'media_url'        => $media['url'],
            'media_type'       => $this->media_type,

            'translations'     => $this->whenLoaded('translations', function () {
                return $this->translations;
            }),

            'created_at'       => $this->created_at,
            'updated_at'       => $this->updated_at,
        ];
    }

    protected function restructureBeforeFiltering(array $data): array
    {
        // $cmsStr = app(\HMsoft\Cms\Support\CmsStr::class);

        $toUnsetKeys = [];

        // 1. تجميع النصوص (Texts)
        $textKeys = ['title', 'sub_title', 'button_text', 'content'];
        foreach ($textKeys as $key) {
            if (array_key_exists($key, $data)) {
                $data['texts'][$key] = $data[$key] ??  null;
                $toUnsetKeys[] = $key;
                // unset($data[$key]);
            }
        }

        $textKeys = ['resource_id', 'resource_type', 'url'];
        foreach ($textKeys as $key) {
            if (array_key_exists($key, $data)) {
                $data['resource'][$key] = $data[$key] ??  null;
                $toUnsetKeys[] = $key;
                // unset($data[$key]);
            }
        }

        $styleKeys = ['background_color', 'text_color', 'content_position'];
        foreach ($styleKeys as $key) {
            if (array_key_exists($key, $data)) {
                $data['styles'][$key] = $data[$key];
                unset($data[$key]);
            }
        }

        $scheduleKeys = ['from_time', 'to_time'];
        foreach ($scheduleKeys as $key) {
            if (array_key_exists($key, $data)) {
                $data['schedule'][$key] = $data[$key] ??  null;
                $toUnsetKeys[] = $key;
                // unset($data[$key]);
            }
        }

        if (array_key_exists('media_url', $data) || array_key_exists('media_type', $data)) {
            $data['media'] = [
                'url'        => $data['media_url'] ?? null,
                'media_type' => $data['media_type'] ?? null,
            ];
            unset($data['media_url'], $data['media_type']);
        }

        return $data;
    }
}
